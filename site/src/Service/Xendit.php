<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
 
namespace Debel\Component\Debel\Site\Service;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\Http\HttpFactory;
use \RuntimeException;

/** Xendit Payments API v3 adapter. API keys and callback tokens are server-side constants. */
class Xendit
{
    private const API_URL = 'https://api.xendit.co/v3';

    private static function credentials(): array
    {
        $key = defined('DEBEL_XENDIT_SECRET_KEY') ? (string) constant('DEBEL_XENDIT_SECRET_KEY') : '';
        $token = defined('DEBEL_XENDIT_WEBHOOK_TOKEN') ? (string) constant('DEBEL_XENDIT_WEBHOOK_TOKEN') : '';
        
		if ($key === '' || $token === '')
		{
            throw new RuntimeException('Xendit server credentials are not configured.');
        }
		
        return ['key' => $key, 'token' => $token];
    }

    /** Create a Payment Request. channel_code and channel_properties are selected for the merchant's enabled country/method. */
    public static function createPayment(int $userId, string $amount, string $currency, string $country, string $channelCode, array $channelProperties, string $description): array
    {
        $credentials = self::credentials();
        $currency = strtoupper($currency);
        $country = strtoupper($country);
        $channelCode = strtoupper($channelCode);
		
		if ($userId < 1 || !is_numeric($amount) || (float) $amount <= 0 || !preg_match('/^[A-Z]{3}$/', $currency)
            || !preg_match('/^[A-Z]{2}$/', $country) || !preg_match('/^[A-Z0-9_]{2,40}$/', $channelCode))
		{
            throw new RuntimeException('Invalid Xendit payment details.');
        }

        $reference = 'DBX' . gmdate('YmdHis') . strtoupper(bin2hex(random_bytes(5)));
        $db = Factory::getDbo();
        $now = Factory::getDate()->toSql();
        $row = (object) [
            'user_id' => $userId, 'gateway' => 'xendit', 'transaction_type' => 'deposit',
            'reference' => $reference, 'gateway_reference' => '', 'amount' => number_format((float) $amount, 6, '.', ''),
            'fee' => 0, 'currency' => $currency, 'status' => 'pending',
            'description' => $description, 'metadata' => json_encode(['country' => $country, 'channel_code' => $channelCode]),
            'created' => $now, 'modified' => $now, 'created_by' => $userId, 'modified_by' => $userId,
        ];
        $db->insertObject('#__debel_financial_transactions', $row);

        $payload = [
            'reference_id' => $reference, 'type' => 'PAY', 'country' => $country,
            'currency' => $currency, 'request_amount' => (float) $amount,
            'capture_method' => 'AUTOMATIC', 'channel_code' => $channelCode,
            'channel_properties' => $channelProperties,
            'description' => mb_substr(trim($description), 0, 1000),
            'metadata' => ['debel_user_id' => (string) $userId, 'debel_reference' => $reference],
        ];
        $http = HttpFactory::getHttp();
        $response = $http->post(self::API_URL . '/payment_requests', json_encode($payload), [
            'Authorization' => 'Basic ' . base64_encode($credentials['key'] . ':'),
            'Content-Type' => 'application/json', 'Accept' => 'application/json', 'api-version' => '2024-11-11',
        ], 30);
        $body = json_decode((string) $response->body, true);
        if ((int) $response->code < 200 || (int) $response->code >= 300 || !is_array($body) || empty($body['payment_request_id']))
		{
            self::setStatus($reference, 'failed', ['api_http_status' => (int) $response->code]);
            throw new RuntimeException('Xendit could not create the payment request.');
        }
		
        self::setMetadata($reference, ['xendit_create_response' => $body]);
        $body['debel_reference'] = $reference;
        
		return $body;
    }

    /** Xendit webhook token verification and idempotent transaction posting. */
    public static function processWebhook(array $payload, array $headers): bool
    {
        $credentials = self::credentials();
        $received = (string) ($headers['x-callback-token'] ?? $headers['X-CALLBACK-TOKEN'] ?? '');
        
		if ($received === '' || !hash_equals($credentials['token'], $received))
		{
            throw new RuntimeException('Xendit webhook authentication failed.');
        }
		
        $data = $payload['data'] ?? $payload['payment'] ?? $payload;
        
		if (isset($data['data']) && is_array($data['data'])) $data = $data['data'];
        
		$reference = trim((string) ($data['reference_id'] ?? $data['metadata']['debel_reference'] ?? ''));
        
		if ($reference === '') throw new RuntimeException('Xendit webhook has no merchant reference.');

        $db = Factory::getDbo();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_transactions'))
            ->where($db->quoteName('reference') . ' = ' . $db->quote($reference))
            ->where($db->quoteName('gateway') . ' = ' . $db->quote('xendit'));
        $db->setQuery($query);
        $transaction = $db->loadObject();
        
		if (!$transaction) throw new RuntimeException('Xendit webhook does not match a local transaction.');

        $amountObject = $data['amount'] ?? null;
        $amount = $data['request_amount'] ?? (is_array($amountObject) ? ($amountObject['value'] ?? null) : $amountObject);
        $currency = strtoupper((string) ($data['currency'] ?? (is_array($amountObject) ? ($amountObject['currency'] ?? '') : '')));
        
		if (!is_numeric($amount) || abs((float) $amount - (float) $transaction->amount) > 0.000001 || $currency !== strtoupper((string) $transaction->currency))
		{
            throw new RuntimeException('Xendit webhook amount or currency mismatch.');
        }
		
        $status = strtoupper((string) ($data['status'] ?? $data['latest_transaction_status'] ?? ''));
        $event = strtolower((string) ($payload['event'] ?? $payload['type'] ?? ''));
        $success = in_array($status, ['SUCCEEDED', 'SUCCESS', 'CAPTURED', 'COMPLETED'], true)
            || in_array($event, ['payment.capture', 'payment.succeeded', 'payment.success'], true);
        $failed = in_array($status, ['FAILED', 'EXPIRED', 'CANCELED', 'CANCELLED'], true)
            || in_array($event, ['payment.failure', 'payment.failed', 'payment.expired'], true);
        if (!$success && !$failed) return true; // keep pending for non-terminal updates

        $db->transactionStart();
        try
		{
            $lock = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_transactions'))
                ->where($db->quoteName('id') . ' = ' . (int) $transaction->id . ' FOR UPDATE');
            $db->setQuery($lock);
            $locked = $db->loadObject();
			
            if (!$locked || in_array($locked->status, ['succeeded', 'failed'], true))
			{
                $db->transactionCommit();
                
				return true;
            }
            
			$meta = json_decode((string) $locked->metadata, true) ?: [];
            $meta['xendit_webhook'] = $payload;
            $update = (object) [
                'id' => (int) $locked->id, 'status' => $success ? 'succeeded' : 'failed',
                'gateway_reference' => (string) ($data['payment_id'] ?? $data['payment_request_id'] ?? ''),
                'metadata' => json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'modified' => Factory::getDate()->toSql(),
            ];
            $db->updateObject('#__debel_financial_transactions', $update, 'id');
            
			if ($success) self::creditBalance($db, (int) $locked->user_id, (string) $locked->currency, (float) $locked->amount, (int) $locked->id, $reference);
            
			$db->transactionCommit();
        }
		catch (\Throwable $e)
		{
            $db->transactionRollback();
            throw $e;
        }
		
        self::notify($transaction, $success, $data);
        
		return true;
    }

    private static function creditBalance($db, int $userId, string $currency, float $amount, int $transactionId, string $reference): void
    {
        $q = $db->getQuery(true)->select('id')->from($db->quoteName('#__debel_balance_ledger'))
            ->where($db->quoteName('transaction_scope') . " = 'external'")
            ->where($db->quoteName('transaction_id') . ' = ' . $transactionId)
            ->where($db->quoteName('entry_type') . " = 'credit'");
        $db->setQuery($q);
		
        if ($db->loadResult()) return;
        
		$now = $db->quote(Factory::getDate()->toSql());
        $sql = 'INSERT IGNORE INTO ' . $db->quoteName('#__debel_financial_balances') . ' (' . implode(',', array_map([$db, 'quoteName'], ['user_id','currency','available_balance','pending_balance','lifetime_credits','lifetime_debits','modified'])) . ") VALUES ($userId," . $db->quote($currency) . ",0,0,0,0,$now)";
        $db->setQuery($sql)->execute();
        
		$q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_balances'))
            ->where($db->quoteName('user_id') . ' = ' . $userId)->where($db->quoteName('currency') . ' = ' . $db->quote($currency) . ' FOR UPDATE');
        $db->setQuery($q);
		$balance = $db->loadObject();
        
		if (!$balance) throw new RuntimeException('Unable to create wallet balance.');
        
		$after = (float) $balance->available_balance + $amount;
        $update = (object) ['id' => (int) $balance->id,
            'available_balance' => number_format($after, 6, '.', ''),
            'lifetime_credits' => number_format((float) $balance->lifetime_credits + $amount, 6, '.', ''), 'modified' => Factory::getDate()->toSql()];
        $db->updateObject('#__debel_financial_balances', $update, 'id');
        $db->insertObject('#__debel_balance_ledger', (object) ['user_id' => $userId, 'currency' => $currency,
            'transaction_scope' => 'external', 'transaction_id' => $transactionId, 'entry_type' => 'credit',
            'amount_delta' => number_format($amount, 6, '.', ''), 'balance_after' => number_format($after, 6, '.', ''),
            'description' => 'Xendit deposit ' . $reference, 'created' => Factory::getDate()->toSql()]);
    }

    private static function setStatus(string $reference, string $status, array $extra = []): void
    {
        $db = Factory::getDbo();
		
		$q = $db->getQuery(true)->select(['id','metadata'])->from($db->quoteName('#__debel_financial_transactions'))->where($db->quoteName('reference') . ' = ' . $db->quote($reference));
        $db->setQuery($q);
		$r = $db->loadObject();
		
		if (!$r) return;
        
		$meta = json_decode((string) $r->metadata, true) ?: []; $meta = array_merge($meta, $extra);
        $update = (object) ['id' => (int) $r->id, 'status' => $status, 'metadata' => json_encode($meta), 'modified' => Factory::getDate()->toSql()];
        $db->updateObject('#__debel_financial_transactions', $update, 'id');
    }
    private static function setMetadata(string $reference, array $extra): void
    {
        $db = Factory::getDbo();
		$q = $db->getQuery(true)->select(['id','metadata'])->from($db->quoteName('#__debel_financial_transactions'))->where($db->quoteName('reference') . ' = ' . $db->quote($reference));
        $db->setQuery($q);
		$r = $db->loadObject();
		
		if (!$r) return;
        
		$meta = json_decode((string) $r->metadata, true) ?: []; $meta = array_merge($meta, $extra);
        $update = (object) ['id' => (int) $r->id, 'metadata' => json_encode($meta)];
        $db->updateObject('#__debel_financial_transactions', $update, 'id');
    }
    private static function notify($transaction, bool $success, array $data): void
    {
        $db = Factory::getDbo();
        $q = $db->getQuery(true)->select(['name','email'])->from($db->quoteName('#__users'))->where($db->quoteName('id') . ' = ' . (int) $transaction->user_id);
        $db->setQuery($q);
		$user = $db->loadObject();
		
		if (!$user || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) return;
        
		$event = $success ? 'payment.succeeded' : 'payment.failed';
        $q = $db->getQuery(true)->select(['subject','body'])->from($db->quoteName('#__debel_email_templates'))->where($db->quoteName('event') . ' = ' . $db->quote($event))->where($db->quoteName('enabled') . ' = 1');
        $db->setQuery($q);
		$tpl = $db->loadObject();
		
		if (!$tpl) return;
        
		$vars = ['customer_name' => $user->name, 'customer_email' => $user->email, 'transaction_id' => $transaction->id,
            'payment_id' => $data['payment_id'] ?? '', 'order_number' => $transaction->reference, 'reference_id' => $transaction->reference,
            'gateway_name' => 'Xendit', 'amount' => $transaction->amount, 'currency' => $transaction->currency,
            'status' => $success ? 'succeeded' : 'failed', 'created_at' => $transaction->created, 'updated_at' => Factory::getDate()->toSql()];
        $replace = [];
		foreach ($vars as $k => $v) $replace['{{' . $k . '}}'] = is_scalar($v) ? (string) $v : '';
        
		$subject = strtr((string) $tpl->subject, $replace);
		$body = strtr((string) $tpl->body, $replace);
        
		try
		{
			$mail = Factory::getMailer();
			$mail->addRecipient($user->email);
			$mail->setSubject($subject);
			$mail->isHtml(true);
			$mail->setBody($body);
			$mail->Send();
		}
		catch (\Throwable $e)
		{
			/* webhook remains acknowledged; provider retries are not email retries */
		}
    }
}
