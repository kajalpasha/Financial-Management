<?php
/**
 * DEBEL wallet charge service for Membership Pro.
 */
namespace Debel\Component\Debel\Site\Service;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \RuntimeException;
use \Throwable;

final class OSMembershipWallet
{
    /**
     * Debit a member wallet exactly once for a reference.
     * Returns the DEBEL internal transaction id.
     */
    public static function debit(int $userId, float $amount, string $currency, string $reference, string $description): int
    {
        if ($userId < 1 || $amount <= 0 || !preg_match('/^[A-Z]{3}$/', $currency))
		{
            throw new RuntimeException('Invalid wallet charge details.');
        }

        $db = Factory::getDbo();
        $now = Factory::getDate()->toSql();
        $amountSql = number_format($amount, 6, '.', '');

        $db->transactionStart();

        try
		{
            // The unique reference table is the idempotency guard for both web requests and cron retries.
            $q = $db->getQuery(true)->select('internal_transaction_id')
                ->from($db->quoteName('#__debel_osm_charges'))
                ->where($db->quoteName('reference') . ' = ' . $db->quote($reference));
            $db->setQuery($q);
            $existingId = (int) $db->loadResult();

            if ($existingId > 0)
			{
                $db->transactionCommit();
                return $existingId;
            }

            $q = $db->getQuery(true)->select('*')
                ->from($db->quoteName('#__debel_financial_balances'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('currency') . ' = ' . $db->quote($currency) . ' FOR UPDATE');
            $db->setQuery($q);
            $balance = $db->loadObject();

            if (!$balance || (float) $balance->available_balance + 0.0000001 < $amount)
			{
                throw new RuntimeException('Your DEBEL wallet does not have enough ' . $currency . ' balance for this membership payment.');
            }

            $after = (float) $balance->available_balance - $amount;
            $transaction = (object) [
                'user_id' => $userId,
                'provider' => 'osmembership',
                'transaction_type' => 'charge',
                'reference' => $reference,
                'related_id' => 0,
                'amount' => $amountSql,
                'fee' => '0.000000',
                'currency' => $currency,
                'status' => 'succeeded',
                'description' => $description,
                'metadata' => json_encode(['source' => 'com_osmembership', 'reference' => $reference]),
                'created' => $now,
                'modified' => $now,
                'created_by' => $userId,
                'modified_by' => $userId,
            ];
            $db->insertObject('#__debel_internal_transactions', $transaction);
            $transactionId = (int) $db->insertid();

            $update = (object) [
                'id' => (int) $balance->id,
                'available_balance' => number_format($after, 6, '.', ''),
                'lifetime_debits' => number_format((float) $balance->lifetime_debits + $amount, 6, '.', ''),
                'modified' => $now,
            ];
            $db->updateObject('#__debel_financial_balances', $update, 'id');

            $ledger = (object) [
                'user_id' => $userId,
                'currency' => $currency,
                'transaction_scope' => 'internal',
                'transaction_id' => $transactionId,
                'entry_type' => 'debit',
                'amount_delta' => number_format(-$amount, 6, '.', ''),
                'balance_after' => number_format($after, 6, '.', ''),
                'description' => mb_substr($description, 0, 255),
                'created' => $now,
            ];
            $db->insertObject('#__debel_balance_ledger', $ledger);

            $charge = (object) [
                'reference' => $reference,
                'user_id' => $userId,
                'internal_transaction_id' => $transactionId,
                'amount' => $amountSql,
                'currency' => $currency,
                'created' => $now,
            ];
            $db->insertObject('#__debel_osm_charges', $charge);

            $db->transactionCommit();
            return $transactionId;
        }
		catch (Throwable $e)
		{
            $db->transactionRollback();

            // A concurrent retry may have inserted this reference first.
            $q = $db->getQuery(true)->select('internal_transaction_id')
                ->from($db->quoteName('#__debel_osm_charges'))
                ->where($db->quoteName('reference') . ' = ' . $db->quote($reference));
            $db->setQuery($q);
            $existingId = (int) $db->loadResult();
            
			if ($existingId > 0)
			{
                return $existingId;
            }

            throw $e;
        }
    }
}
