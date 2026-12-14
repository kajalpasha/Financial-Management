<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Model;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;

class FinancialdashboardModel extends FinancialBaseModel
{
    protected $pageKey = 'financialdashboard';

    /** Return dashboard aggregates. Amounts remain grouped by currency; currencies are never added together. */
    public function getDashboardData(): array
    {
        $db = $this->getDatabase();
        $data = [
            'currency_totals' => [], 'status_counts' => [], 'gateway_counts' => [],
            'daily' => [], 'email_total' => 0, 'email_templates' => 0,
            'refund_count' => 0, 'refund_totals' => [], 'active_escrows' => 0,
            'identity' => ['total' => 0, 'approved' => 0, 'in_review' => 0, 'declined' => 0],
            'success_count' => 0, 'failed_count' => 0, 'pending_count' => 0, 'transaction_count' => 0, 'default_currency' => 'USD',
        ];
		
        $q = $db->getQuery(true)->select($db->quoteName('setting_value'))->from($db->quoteName('#__debel_financial_settings'))->where($db->quoteName('setting_key') . ' = ' . $db->quote('default_currency'));
        $db->setQuery($q);
        
		$defaultCurrency = strtoupper((string) ($db->loadResult() ?: 'USD'));
        $data['default_currency'] = $defaultCurrency;
        $tables = ['#__debel_financial_transactions' => 'gateway', '#__debel_internal_transactions' => 'provider'];
        $successStatuses = ['approved', 'completed', 'succeeded', 'success'];
        $failureStatuses = ['failed', 'cancelled', 'rejected', 'declined'];

        foreach ($tables as $table => $providerField)
		{
            $q = $db->getQuery(true)->select($db->quoteName('currency') . ', COUNT(*) AS total, COALESCE(SUM(' . $db->quoteName('amount') . '),0) AS volume')
                ->from($db->quoteName($table))->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], $successStatuses)) . ')')
                ->group($db->quoteName('currency'));
            $db->setQuery($q);
            
			foreach ($db->loadObjectList() ?: [] as $row)
			{
                $currency = strtoupper((string) $row->currency);
				
				if (!isset($data['currency_totals'][$currency])) $data['currency_totals'][$currency] = ['count' => 0, 'volume' => 0.0];
				
				$data['currency_totals'][$currency]['count'] += (int) $row->total;
				$data['currency_totals'][$currency]['volume'] += (float) $row->volume;
            }

            $q = $db->getQuery(true)->select($db->quoteName('status') . ', COUNT(*) AS total')->from($db->quoteName($table))->group($db->quoteName('status'));
            $db->setQuery($q);
			
			foreach ($db->loadObjectList() ?: [] as $row)
			{
                $status = strtolower((string) $row->status);
                $data['status_counts'][$status] = ($data['status_counts'][$status] ?? 0) + (int) $row->total;
                $data['transaction_count'] += (int) $row->total;
                
				if (in_array($status, $successStatuses, true)) $data['success_count'] += (int) $row->total;
                if (in_array($status, $failureStatuses, true)) $data['failed_count'] += (int) $row->total;
                if (in_array($status, ['pending', 'processing'], true)) $data['pending_count'] += (int) $row->total;
            }

            $q = $db->getQuery(true)->select($db->quoteName($providerField) . ' AS provider, COUNT(*) AS total')->from($db->quoteName($table))->group($db->quoteName($providerField));
            $db->setQuery($q);
            
			foreach ($db->loadObjectList() ?: [] as $row)
			{
                $provider = trim((string) $row->provider) ?: 'Other';
                $data['gateway_counts'][$provider] = ($data['gateway_counts'][$provider] ?? 0) + (int) $row->total;
            }

            $q = $db->getQuery(true)->select($db->quoteName('currency') . ', COUNT(*) AS total, COALESCE(SUM(' . $db->quoteName('amount') . '),0) AS volume')
                ->from($db->quoteName($table))->where('(' . $db->quoteName('transaction_type') . ' = ' . $db->quote('refund') . ' OR ' . $db->quoteName('status') . ' = ' . $db->quote('refunded') . ')')
                ->group($db->quoteName('currency'));
            $db->setQuery($q);
            
			foreach ($db->loadObjectList() ?: [] as $row)
			{
                $currency = strtoupper((string) $row->currency);
                
				if (!isset($data['refund_totals'][$currency])) $data['refund_totals'][$currency] = 0.0;
                
				$data['refund_totals'][$currency] += (float) $row->volume;
                $data['refund_count'] += (int) $row->total;
            }

            $q = $db->getQuery(true)->select('DATE(' . $db->quoteName('created') . ') AS day, COUNT(*) AS total, COALESCE(SUM(' . $db->quoteName('amount') . '),0) AS volume')
                ->from($db->quoteName($table))->where($db->quoteName('created') . ' >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)')
                ->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], $successStatuses)) . ')')
                ->where($db->quoteName('currency') . ' = ' . $db->quote($defaultCurrency))->group('DATE(' . $db->quoteName('created') . ')');
            $db->setQuery($q);
            
			foreach ($db->loadObjectList() ?: [] as $row)
			{
                $day = (string) $row->day;
                if (!isset($data['daily'][$day])) $data['daily'][$day] = ['volume' => 0.0, 'transactions' => 0, 'emails' => 0];
                $data['daily'][$day]['volume'] += (float) $row->volume;
                $data['daily'][$day]['transactions'] += (int) $row->total;
            }
        }

        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__debel_escrows'))->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], ['approved', 'active', 'funded', 'in_progress'])) . ')');
        $db->setQuery($q); $data['active_escrows'] = (int) $db->loadResult();

        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__debel_email_templates'));
        $db->setQuery($q); $data['email_templates'] = (int) $db->loadResult();
        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__debel_financial_email_log'))->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], ['sent', 'delivered', 'opened'])) . ')');
        $db->setQuery($q); $data['email_total'] = (int) $db->loadResult();

        $q = $db->getQuery(true)->select('DATE(' . $db->quoteName('sent_at') . ') AS day, COUNT(*) AS total')->from($db->quoteName('#__debel_financial_email_log'))
            ->where($db->quoteName('sent_at') . ' >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)')->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], ['sent', 'delivered', 'opened'])) . ')')->group('DATE(' . $db->quoteName('sent_at') . ')');
        $db->setQuery($q);
        
		foreach ($db->loadObjectList() ?: [] as $row)
		{
            $day = (string) $row->day;
            
			if (!isset($data['daily'][$day])) $data['daily'][$day] = ['volume' => 0.0, 'transactions' => 0, 'emails' => 0];
            
			$data['daily'][$day]['emails'] = (int) $row->total;
        }

        $q = $db->getQuery(true)->select('COUNT(*) AS total, SUM(CASE WHEN ' . $db->quoteName('status') . ' = ' . $db->quote('approved') . ' THEN 1 ELSE 0 END) AS approved, SUM(CASE WHEN ' . $db->quoteName('status') . ' IN (' . $db->quote('pending') . ',' . $db->quote('in_review') . ') THEN 1 ELSE 0 END) AS in_review, SUM(CASE WHEN ' . $db->quoteName('status') . ' IN (' . $db->quote('declined') . ',' . $db->quote('rejected') . ') THEN 1 ELSE 0 END) AS declined')
            ->from($db->quoteName('#__debel_identity_verifications'));
        $db->setQuery($q); $identity = $db->loadObject();
        
		if ($identity) $data['identity'] = ['total' => (int) $identity->total, 'approved' => (int) $identity->approved, 'in_review' => (int) $identity->in_review, 'declined' => (int) $identity->declined];

        $resolvedCount = $data['success_count'] + $data['failed_count'];
        $data['success_rate'] = $resolvedCount > 0 ? round(($data['success_count'] / $resolvedCount) * 100, 1) : 0.0;
        $data['daily'] = array_slice($data['daily'], -30, null, true);
        
		ksort($data['currency_totals']);
		ksort($data['gateway_counts']);
		ksort($data['status_counts']);
		
		return $data;
    }
}
