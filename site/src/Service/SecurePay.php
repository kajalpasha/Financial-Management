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
use \Joomla\CMS\Uri\Uri;
use \Joomla\CMS\Component\ComponentHelper;
use \RuntimeException;

class SecurePay
{
    private const SANDBOX_URL = 'https://sandbox.securepay.my/api/v1';
    private const LIVE_URL = 'https://securepay.my/api/v1';
    
	/**
	 * Read SecurePay configuration from Joomla component parameters.
	 *
	 * Joomla Options take priority over server constants.
	 * Existing server constant configuration remains supported.
	 */
	private static function configArray($value): array
	{
		if (is_object($value) && method_exists($value, 'toArray'))
		{
			$value = $value->toArray();
		}
		elseif (is_object($value))
		{
			$value = get_object_vars($value);
		}

		return is_array($value) ? $value : [];
	}

	/**
	 * Find a scalar configuration value. Flat SecurePay-specific keys are
	 * accepted anywhere; short keys are accepted only inside a SecurePay group.
	 */
	private static function findConfigValue(array $source, array $aliases, bool $securePayScopeOnly = false, string $parentPath = ''): string
	{
		foreach ($source as $key => $value)
		{
			$keyName = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $key));
			$currentPath = $parentPath === '' ? $keyName : $parentPath . '.' . $keyName;

			if (is_scalar($value) && in_array($keyName, $aliases, true)
				&& (!$securePayScopeOnly || strpos($currentPath, 'securepay') !== false))
			{
				$found = trim((string) $value);
				if ($found !== '')
				{
					return $found;
				}
			}

			if (is_array($value) || is_object($value))
			{
				$found = self::findConfigValue(self::configArray($value), $aliases, $securePayScopeOnly, $currentPath);
				if ($found !== '')
				{
					return $found;
				}
			}
		}

		return '';
	}

	/**
	 * Read SecurePay credentials from Joomla component parameters.
	 *
	 * Joomla Options can store values as flat parameter keys or as a nested
	 * "securepay" group depending on how the Options form was saved. Support
	 * both layouts, including legacy short field names, without exposing secrets.
	 */
	private static function configuration(): array
	{
		$params = ComponentHelper::getParams('com_debel');
		$paramsArray = self::configArray($params);
		$stored = [];

		// Read the exact component extension row as a fallback to the registry.
		try
		{
			$db = Factory::getDbo();
			$query = $db->getQuery(true)
				->select($db->quoteName('params'))
				->from($db->quoteName('#__extensions'))
				->where($db->quoteName('type') . ' = ' . $db->quote('component'))
				->where($db->quoteName('element') . ' = ' . $db->quote('com_debel'));
			$db->setQuery($query);
			$raw = $db->loadResult();

			if (is_string($raw) && trim($raw) !== '')
			{
				$decoded = json_decode($raw, true);
				if (is_array($decoded))
				{
					$stored = $decoded;
				}
			}
		}
		catch (\Throwable $e)
		{
			// Continue with ComponentHelper values if the database fallback is unavailable.
		}

		$resolve = static function (array $specificAliases, array $shortAliases = []) use ($params, $paramsArray, $stored): string
		{
			// First support Joomla's normal flat parameter names.
			foreach ($specificAliases as $key)
			{
				$value = trim((string) $params->get($key, ''));
				if ($value !== '')
				{
					return $value;
				}
			}

			// Some grouped Options forms expose dotted Registry paths.
			foreach ($shortAliases as $key)
			{
				$value = trim((string) $params->get('securepay.' . $key, ''));
				if ($value !== '')
				{
					return $value;
				}
			}

			foreach ([$paramsArray, $stored] as $source)
			{
				$value = self::findConfigValue($source, array_map(
					static function ($alias): string {
						return strtolower(preg_replace('/[^a-z0-9]/i', '', $alias));
					},
					$specificAliases
				));

				if ($value === '' && $shortAliases)
				{
					$value = self::findConfigValue($source, array_map(
						static function ($alias): string {
							return strtolower(preg_replace('/[^a-z0-9]/i', '', $alias));
						},
						$shortAliases
					), true);
				}

				if ($value !== '')
				{
					return $value;
				}
			}

			return '';
		};

		$environment = $resolve(['securepay_environment'], ['environment', 'mode']);
		if ($environment === '')
		{
			$environment = defined('DEBEL_SECUREPAY_ENV') ? (string) constant('DEBEL_SECUREPAY_ENV') : 'sandbox';
		}

		return [
			'uid'         => $resolve(['securepay_uid', 'securepay_api_uid'], ['uid', 'api_uid']),
			'token'       => $resolve(['securepay_auth_token', 'securepay_token'], ['auth_token', 'authtoken', 'token']),
			'checksum'    => $resolve(['securepay_checksum_token', 'securepay_checksum'], ['checksum_token', 'checksumtoken', 'checksum']),
			'environment' => strtolower(trim($environment)),
		];
	}

	/**
	 * Get SecurePay credentials.
	 */
	private static function credentials(): array
	{
		$config = self::configuration();

		$uid      = $config['uid'];
		$token    = $config['token'];
		$checksum = $config['checksum'];

		if ($uid === '' || $token === '' || $checksum === '')
		{
			throw new RuntimeException(
				'SecurePay credentials are not configured. Please go to Components → DEBEL → Options → SecurePay and configure your API UID, Auth Token and Checksum Token.'
			);
		}

		return [
			'uid'      => $uid,
			'token'    => $token,
			'checksum' => $checksum,
		];
	}

	/**
	 * Get SecurePay API endpoint.
	 */
	private static function baseUrl(): string
	{
		$config = self::configuration();

		return $config['environment'] === 'production' ? self::LIVE_URL : self::SANDBOX_URL;
	}

    /** Generate the documented payment-creation HMAC. */
    public static function paymentChecksum(array $params, string $uid, string $checksumToken): string
    {
        $keys = ['buyer_email', 'buyer_name', 'buyer_phone', 'callback_url', 'order_number', 'product_description', 'redirect_url', 'transaction_amount'];
        $values = [];
        foreach ($keys as $key) {
            $values[] = isset($params[$key]) ? (string) $params[$key] : '';
        }
        $values[] = $uid;
		
        return hash_hmac('sha256', implode('|', $values), $checksumToken);
    }

    /** Verify SecurePay's callback checksum (sorted keys, checksum omitted). */
    public static function verifyCallback(array $payload): bool
    {
        $credentials = self::credentials();
        if (empty($payload['checksum']) || empty($payload['uid']) || !hash_equals($credentials['uid'], (string) $payload['uid'])) {
            return false;
        }
        $received = strtolower((string) $payload['checksum']);
        unset($payload['checksum']);
        ksort($payload, SORT_STRING);
        $values = array_map(static function ($value): string {
            if (is_array($value) || is_object($value)) {
                return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
            }
            if (is_bool($value)) {
                return $value ? 'true' : 'false';
            }
            return $value === null ? '' : (string) $value;
        }, array_values($payload));
        
		$expected = hash_hmac('sha256', implode('|', $values), $credentials['checksum']);
        
		return hash_equals($expected, $received);
    }

    /**
     * Create a pending external transaction and return SecurePay's API response.
     * The caller should redirect the browser to the URL returned by SecurePay.
     */
    public static function createPayment(int $userId, string $amount, string $buyerName, string $buyerEmail, string $buyerPhone, string $description, string $callbackUrl, string $redirectUrl): array
    {
        $credentials = self::credentials();
        if ($userId < 1 || !is_numeric($amount) || (float) $amount <= 0 || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL) || trim($buyerPhone) === '')
		{
            throw new RuntimeException('Invalid SecurePay payment details. Please provide a valid account email and phone number; SecurePay requires buyer_phone for FPX payments.');
        }
		
        $amount = number_format((float) $amount, 2, '.', '');
        $orderNumber = 'DBL' . gmdate('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
        $params = [
            'order_number' => $orderNumber,
            'buyer_name' => trim($buyerName),
            'buyer_email' => trim($buyerEmail),
            'buyer_phone' => trim($buyerPhone),
            'transaction_amount' => $amount,
            'product_description' => trim($description),
            'callback_url' => $callbackUrl,
            'redirect_url' => $redirectUrl,
            // SecurePay's merchant FPX PHP example posts token + checksum;
            // the API UID is included in the checksum string, not as a POST field.
            'token' => $credentials['token'],
            'redirect_post' => 'true',
        ];
        $params['checksum'] = self::paymentChecksum($params, $credentials['uid'], $credentials['checksum']);

        $db = Factory::getDbo();
        $now = Factory::getDate()->toSql();
        $row = (object) [
            'user_id' => $userId,
            'gateway' => 'securepay',
            'transaction_type' => 'deposit',
            'reference' => $orderNumber,
            'gateway_reference' => '',
            'amount' => $amount,
            'fee' => 0,
            'currency' => 'MYR',
            'status' => 'pending',
            'description' => $description,
            'metadata' => json_encode(['buyer_email' => $buyerEmail, 'environment' => (self::baseUrl() === self::LIVE_URL ? 'production' : 'sandbox')]),
            'created' => $now,
            'modified' => $now,
            'created_by' => $userId,
            'modified_by' => $userId,
        ];
        $db->insertObject('#__debel_financial_transactions', $row);

        $http = HttpFactory::getHttp();
        try
        {
            // Send the request exactly as application/x-www-form-urlencoded.
            // SecurePay's published FPX sample builds a URL-encoded POST body.
            $postBody = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            $response = $http->post(
                self::baseUrl() . '/payments',
                $postBody,
                [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8',
                ],
                30
            );
        }
        catch (\Throwable $e)
        {
            self::markFailed($orderNumber, 'SecurePay transport error: ' . self::safeProviderError($e->getMessage()));
            throw new RuntimeException('SecurePay could not be reached while creating the payment request. Reference: ' . $orderNumber, 0, $e);
        }

        if ((int) $response->code < 200 || (int) $response->code >= 300)
        {
            $providerError = self::safeProviderError((string) $response->body);
            self::markFailed($orderNumber, 'SecurePay API HTTP ' . (int) $response->code . ': ' . $providerError);
            throw new RuntimeException('SecurePay rejected the payment request (HTTP ' . (int) $response->code . '). Reference: ' . $orderNumber . '. Ask the site administrator to check the DEBEL transaction error details.');
        }
		
        $body = json_decode((string) $response->body, true);
        if (!is_array($body)) {
            $body = ['raw_response' => (string) $response->body];
        }
		
        self::updateMetadata($orderNumber, ['create_response' => $body]);
        $body['order_number'] = $orderNumber;
        
		return $body;
    }

    /** Process a verified callback. Credits the wallet at most once. */
    public static function processCallback(array $payload): bool
    {
        if (!self::verifyCallback($payload))
		{
            throw new RuntimeException('SecurePay callback checksum verification failed.');
        }
		
        $order = trim((string) ($payload['order_number'] ?? ''));
        if ($order === '')
		{
            throw new RuntimeException('SecurePay callback is missing the order number.');
        }
		
        $db = Factory::getDbo();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_transactions'))
            ->where($db->quoteName('reference') . ' = ' . $db->quote($order))
            ->where($db->quoteName('gateway') . ' = ' . $db->quote('securepay'));
        $db->setQuery($query);
        $transaction = $db->loadObject();
        
		if (!$transaction) {
            throw new RuntimeException('SecurePay callback does not match a local transaction.');
        }
		
        if (!in_array(strtoupper((string) ($payload['currency'] ?? 'MYR')), ['MYR', 'RM'], true))
		{
            throw new RuntimeException('SecurePay callback currency does not match MYR.');
        }
		
        $grossAmount = (string) ($payload['transaction_amount'] ?? '0');
        $receivedAmount = (string) ($payload['transaction_amount_received'] ?? $grossAmount);
        
		if (!is_numeric($grossAmount) || abs((float) $grossAmount - (float) $transaction->amount) > 0.01 || !is_numeric($receivedAmount) || (filter_var($payload['payment_status'] ?? false, FILTER_VALIDATE_BOOLEAN) && (float) $receivedAmount <= 0))
		{
            throw new RuntimeException('SecurePay callback amount does not match the local transaction.');
        }

        $success = filter_var($payload['payment_status'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $db->transactionStart();
        
		try
		{
            // Lock and re-read to make duplicate callbacks safe under concurrent delivery.
            $lockQuery = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_transactions'))
                ->where($db->quoteName('id') . ' = ' . (int) $transaction->id . ' FOR UPDATE');
            $db->setQuery($lockQuery);
            $locked = $db->loadObject();
			
            if (!$locked || $locked->status === 'succeeded')
			{
                $db->transactionCommit();
                
				return true;
            }
			
            $newStatus = $success ? 'succeeded' : 'failed';
            $metadata = json_decode((string) $locked->metadata, true) ?: [];
            $metadata['securepay_callback'] = $payload;
            $update = (object) [
                'id' => (int) $locked->id,
                'gateway_reference' => (string) ($payload['merchant_reference_number'] ?? $payload['exchange_number'] ?? ''),
                'status' => $newStatus,
                'fee' => (float) ($payload['transaction_fee'] ?? 0),
                'metadata' => json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'modified' => Factory::getDate()->toSql(),
            ];
            $db->updateObject('#__debel_financial_transactions', $update, 'id');
            
			if ($success)
			{
                self::creditBalance($db, (int) $locked->user_id, (string) $locked->currency, (float) $receivedAmount, (int) $locked->id, $order);
            }
            
			$db->transactionCommit();
        }
		catch (\Throwable $e)
		{
            $db->transactionRollback();
            throw $e;
        }
        // Notification dispatch is intentionally after commit; wire to the configured mailer/event service.
        self::dispatchPaymentNotification($transaction, $success, $payload);
        
		return true;
    }

    private static function creditBalance($db, int $userId, string $currency, float $amount, int $transactionId, string $reference): void
    {
        $query = $db->getQuery(true)->select('id')->from($db->quoteName('#__debel_balance_ledger'))
            ->where($db->quoteName('transaction_scope') . ' = ' . $db->quote('external'))
            ->where($db->quoteName('transaction_id') . ' = ' . $transactionId)
            ->where($db->quoteName('entry_type') . ' = ' . $db->quote('credit'));
        $db->setQuery($query);
        
		if ($db->loadResult())
		{
            return;
        }
		
        $insert = 'INSERT IGNORE INTO ' . $db->quoteName('#__debel_financial_balances') . ' (' . implode(',', [$db->quoteName('user_id'), $db->quoteName('currency'), $db->quoteName('available_balance'), $db->quoteName('pending_balance'), $db->quoteName('lifetime_credits'), $db->quoteName('lifetime_debits'), $db->quoteName('modified')]) . ') VALUES (' . $userId . ',' . $db->quote($currency) . ',0,0,0,0,' . $db->quote(Factory::getDate()->toSql()) . ')';
        $db->setQuery($insert)->execute();
        
		$query = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_balances'))
            ->where($db->quoteName('user_id') . ' = ' . $userId)->where($db->quoteName('currency') . ' = ' . $db->quote($currency) . ' FOR UPDATE');
        $db->setQuery($query);
        $balance = $db->loadObject();
        
		$after = (float) $balance->available_balance + $amount;
        $update = (object) ['id' => (int) $balance->id, 'available_balance' => number_format($after, 6, '.', ''), 'lifetime_credits' => number_format((float) $balance->lifetime_credits + $amount, 6, '.', ''), 'modified' => Factory::getDate()->toSql()];
        $db->updateObject('#__debel_financial_balances', $update, 'id');
        
		$ledger = (object) ['user_id' => $userId, 'currency' => $currency, 'transaction_scope' => 'external', 'transaction_id' => $transactionId, 'entry_type' => 'credit', 'amount_delta' => number_format($amount, 6, '.', ''), 'balance_after' => number_format($after, 6, '.', ''), 'description' => 'SecurePay deposit ' . $reference, 'created' => Factory::getDate()->toSql()];
        $db->insertObject('#__debel_balance_ledger', $ledger);
    }

    /** Remove credential-like values before storing provider diagnostics. */
    private static function safeProviderError(string $message): string
    {
        $decoded = json_decode($message, true);
        if (is_array($decoded))
        {
            $redact = static function (&$value, $key = '') use (&$redact): void
            {
                if (preg_match('/token|checksum|password|authorization|\buid\b|secret/i', (string) $key))
                {
                    $value = '[redacted]';
                    return;
                }
                if (is_array($value))
                {
                    foreach ($value as $childKey => &$child)
                    {
                        $redact($child, (string) $childKey);
                    }
                    unset($child);
                }
            };
			
            $redact($decoded);
            $message = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: 'Provider returned an unreadable error.';
        }
        else
        {
            $message = preg_replace('/(token|checksum|password|authorization|uid|secret)(\s*[=:]\s*)[^,;\s&]+/i', '$1$2[redacted]', $message);
        }

        return substr(trim(strip_tags((string) $message)), 0, 1200);
    }

    private static function updateMetadata(string $order, array $extra): void
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)->select(['id', 'metadata'])->from($db->quoteName('#__debel_financial_transactions'))->where($db->quoteName('reference') . ' = ' . $db->quote($order));
        $db->setQuery($query);
        $row = $db->loadObject();
        
		if (!$row) return;
        
		$metadata = json_decode((string) $row->metadata, true) ?: [];
        $metadata = array_merge($metadata, $extra);
        $update = (object) ['id' => (int) $row->id, 'metadata' => json_encode($metadata)];
        $db->updateObject('#__debel_financial_transactions', $update, 'id');
    }

    private static function markFailed(string $order, string $reason): void
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)->select(['id', 'metadata'])->from($db->quoteName('#__debel_financial_transactions'))->where($db->quoteName('reference') . ' = ' . $db->quote($order));
        $db->setQuery($query);
        $row = $db->loadObject();
        
		if (!$row) return;
        
		$metadata = json_decode((string) $row->metadata, true) ?: [];
        $metadata['error'] = $reason;
        $update = (object) ['id' => (int) $row->id, 'status' => 'failed', 'metadata' => json_encode($metadata), 'modified' => Factory::getDate()->toSql()];
        $db->updateObject('#__debel_financial_transactions', $update, 'id');
    }

    private static function dispatchPaymentNotification($transaction, bool $success, array $payload): void
    {
        $db = Factory::getDbo();
        $userQuery = $db->getQuery(true)->select(['name', 'email'])->from($db->quoteName('#__users'))->where($db->quoteName('id') . ' = ' . (int) $transaction->user_id);
        $db->setQuery($userQuery);
        $user = $db->loadObject();
        
		if (!$user || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) return;

        $event = $success ? 'payment.succeeded' : 'payment.failed';
        $templateQuery = $db->getQuery(true)->select(['subject', 'body'])->from($db->quoteName('#__debel_email_templates'))
            ->where($db->quoteName('event') . ' = ' . $db->quote($event))->where($db->quoteName('enabled') . ' = 1');
        $db->setQuery($templateQuery);
        $template = $db->loadObject();
        
		if (!$template) return;

        $vars = [
            'customer_name' => $user->name, 'customer_email' => $user->email,
            'transaction_id' => (int) $transaction->id, 'payment_id' => $payload['payment_id'] ?? '',
            'order_number' => $transaction->reference, 'reference_id' => $payload['merchant_reference_number'] ?? '',
            'gateway_name' => 'SecurePay', 'amount' => $transaction->amount, 'currency' => $transaction->currency,
            'fee_amount' => $payload['transaction_fee'] ?? $transaction->fee,
            'net_amount' => $payload['transaction_amount_received'] ?? $transaction->amount,
            'status' => $success ? 'succeeded' : 'failed', 'receipt_url' => $payload['receipt_url'] ?? '',
            'retry_url' => $payload['retry_url'] ?? '', 'status_url' => $payload['status_url'] ?? '',
            'site_name' => Factory::getApplication()->get('sitename'), 'site_url' => Uri::root(),
            'created_at' => $transaction->created, 'updated_at' => Factory::getDate()->toSql(),
        ];
		
        $render = static function (string $value) use ($vars): string {
            $replace = [];
            foreach ($vars as $key => $item) $replace['{{' . $key . '}}'] = is_scalar($item) ? (string) $item : '';
            return strtr($value, $replace);
        };
		
        $subject = $render((string) $template->subject);
        $body = $render((string) $template->body);
        $log = (object) ['event' => $event, 'provider' => 'joomla-mail', 'transaction_id' => (int) $transaction->id,
            'user_id' => (int) $transaction->user_id, 'recipient' => $user->email, 'subject' => $subject,
            'status' => 'queued', 'metadata' => json_encode(['gateway' => 'securepay']), 'created' => Factory::getDate()->toSql()];
        $db->insertObject('#__debel_financial_email_log', $log);
        
		try
		{
            $mailer = Factory::getMailer();
            $mailer->addRecipient($user->email);
            $mailer->setSubject($subject);
            $mailer->isHtml(true);
            $mailer->setBody($body);
            $result = $mailer->Send();
            $update = (object) ['id' => (int) $log->id, 'status' => $result === true ? 'sent' : 'failed', 'sent_at' => $result === true ? Factory::getDate()->toSql() : null];
            $db->updateObject('#__debel_financial_email_log', $update, 'id');
        }
		catch (\Throwable $e)
		{
            $update = (object) ['id' => (int) $log->id, 'status' => 'failed', 'metadata' => json_encode(['error' => 'Mailer exception'])];
            $db->updateObject('#__debel_financial_email_log', $update, 'id');
        }
    }
}
