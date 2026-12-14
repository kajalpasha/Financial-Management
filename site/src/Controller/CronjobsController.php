<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Site\Controller;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;
use \Joomla\Registry\Registry;
use \Debel\Component\Debel\Site\Service\OSMembershipWallet;
use \Throwable;

/**
 * Token-protected recurring wallet billing endpoint.
 * Invoke: index.php?option=com_debel&task=cronjobs.cron&token=YOUR_SECRET
 */
class CronjobsController extends BaseController
{
    public function cron(): void
    {
        $app = Factory::getApplication();
        $db = Factory::getDbo();

        try
		{
            // Dedicated token for DEBEL integrations; preserve the old OSM token as fallback.
            $tokenQuery = $db->getQuery(true)->select('setting_value')
                ->from($db->quoteName('#__debel_financial_settings'))
                ->where($db->quoteName('setting_key') . ' = ' . $db->quote('jblance_wallet_cron_token'));
            $db->setQuery($tokenQuery);
            $secret = trim((string) $db->loadResult());

            if ($secret === '')
			{
                try
				{
                    $q = $db->getQuery(true)->select('params')->from($db->quoteName('#__osmembership_plugins'))
                        ->where($db->quoteName('name') . ' = ' . $db->quote('os_debel'))
                        ->where($db->quoteName('published') . ' = 1');
                    $db->setQuery($q);
                    $rawParams = $db->loadResult();
                    
					if ($rawParams)
					{
                        $params = new Registry($rawParams);
                        $secret = trim((string) $params->get('cron_token', ''));
                    }
                }
				catch (Throwable $ignored)
				{
                    // JoomBri-only installations need not have Membership Pro installed.
                }
            }
			
            $provided = (string) $app->input->get('token', '', 'raw');

            if ($secret === '' || !hash_equals($secret, $provided))
			{
                throw new \RuntimeException('Unauthorized cron request.', 403);
            }

            $enabledQuery = $db->getQuery(true)->select('setting_value')
                ->from($db->quoteName('#__debel_financial_settings'))
                ->where($db->quoteName('setting_key') . ' = ' . $db->quote('enable_osmembership_wallet'));
            $db->setQuery($enabledQuery);
            $osmEnabled = $db->loadResult() !== '0';

            $jblanceEnabledQuery = $db->getQuery(true)->select('setting_value')
                ->from($db->quoteName('#__debel_financial_settings'))
                ->where($db->quoteName('setting_key') . ' = ' . $db->quote('enable_joombri_wallet'));
            $db->setQuery($jblanceEnabledQuery);
            $jblanceEnabled = $db->loadResult() !== '0';

            if (!$osmEnabled && !$jblanceEnabled)
			{
                throw new \RuntimeException('DEBEL wallet integrations are disabled.');
            }

            $limit = max(1, min(100, $app->input->getInt('limit', 25)));
            $model = $this->getModel('Cronjobs');
            $rows = $osmEnabled ? $model->getDueRecurrings($limit) : [];

            $result = ['processed' => 0, 'succeeded' => 0, 'failed' => 0, 'items' => []];

            foreach ($rows as $recurring)
			{
                $result['processed']++;
                $lockName = 'debel_osm_' . (int) $recurring->id;
                $db->setQuery('SELECT GET_LOCK(' . $db->quote($lockName) . ', 0)');
                
				if ((int) $db->loadResult() !== 1)
				{
                    $result['items'][] = ['id' => (int) $recurring->id, 'status' => 'skipped', 'message' => 'Another cron process is handling this recurring payment.'];
                    continue;
                }
				
                try
				{
                    $db->transactionStart();
                    $lock = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_recurrings'))
                        ->where($db->quoteName('id') . ' = ' . (int) $recurring->id . ' FOR UPDATE');
                    $db->setQuery($lock);
                    $current = $db->loadObject();
					
                    if (!$current || $current->status !== 'active' || $current->next_due > Factory::getDate()->toSql())
					{
                        $db->transactionCommit();
                        continue;
                    }
					
                    $meta = json_decode((string) $current->metadata, true) ?: [];
                    $subscriberId = (int) ($meta['subscriber_id'] ?? 0);
                    $planLength = max(1, (int) ($meta['interval_count'] ?? $current->interval_count ?? 1));
                    $unit = (string) ($meta['interval_unit'] ?? $current->interval_unit ?? 'month');
                    $db->transactionCommit();

                    if ($subscriberId < 1)
					{
                        throw new \RuntimeException('Recurring record has no Membership Pro subscriber ID.');
                    }

                    $reference = 'OSM-R' . (int) $current->id . '-' . gmdate('YmdHis', strtotime($current->next_due));
                    $transactionId = OSMembershipWallet::debit(
                        (int) $current->user_id,
                        (float) $current->amount,
                        strtoupper((string) $current->currency),
                        $reference,
                        'Membership Pro recurring payment #' . $subscriberId
                    );

                    // Renew through Membership Pro's own API so its payment history and expiry logic run.
                    if (!class_exists('MPFModel'))
					{
                        require_once JPATH_ADMINISTRATOR . '/components/com_osmembership/libraries/mpf/model/model.php';
                    }
                    if (!class_exists('OSMembershipModelApi'))
					{
                        require_once JPATH_ROOT . '/components/com_osmembership/model/api.php';
                    }
					
                    $model = \MPFModel::getTempInstance('Api', 'OSMembershipModel');
                    $renewed = $model->renewRecurringSubscription($subscriberId, (string) $current->external_subscription_id, (string) $transactionId);

                    if ($renewed === false)
					{
                        throw new \RuntimeException('Membership Pro did not extend the recurring subscription.');
                    }

                    $next = new \DateTimeImmutable((string) $current->next_due);
                    $modifier = '+' . $planLength . ' ' . $unit;
                    $next = $next->modify($modifier);
                    $update = (object) ['id' => (int) $current->id, 'next_due' => $next->format('Y-m-d H:i:s'), 'modified' => Factory::getDate()->toSql()];
                    $db->updateObject('#__debel_recurrings', $update, 'id');

                    $subscriberQuery = $db->getQuery(true)->select(['s.payment_made', 'p.number_payments'])
                        ->from($db->quoteName('#__osmembership_subscribers', 's'))
                        ->join('INNER', $db->quoteName('#__osmembership_plans', 'p') . ' ON p.id = s.plan_id')
                        ->where('s.id = ' . $subscriberId);
                    $db->setQuery($subscriberQuery);
                    $subscriberState = $db->loadObject();
                    
					if ($subscriberState && (int) $subscriberState->number_payments > 0 && (int) $subscriberState->payment_made >= (int) $subscriberState->number_payments)
					{
                        $db->setQuery($db->getQuery(true)->update($db->quoteName('#__debel_recurrings'))
                            ->set($db->quoteName('status') . ' = ' . $db->quote('completed'))
                            ->where($db->quoteName('id') . ' = ' . (int) $current->id))->execute();
                    }

                    $result['succeeded']++;
                    $result['items'][] = ['id' => (int) $current->id, 'status' => 'succeeded', 'transaction_id' => $transactionId];
                
				} catch (Throwable $e)
				{
                    // Insufficient funds does not remove the recurring agreement; the next run retries it.
                    $result['failed']++;
                    $result['items'][] = ['id' => (int) $recurring->id, 'status' => 'failed', 'message' => $e->getMessage()];
                }
				finally
				{
                    $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote($lockName) . ')');
                    $db->execute();
                }
            }

            // JoomBri Freelancer Marketplace recurring wallet renewals.
            if ($jblanceEnabled)
			{
                $dueQuery = $db->getQuery(true)->select('*')
                    ->from($db->quoteName('#__debel_recurrings'))
                    ->where($db->quoteName('provider') . ' = ' . $db->quote('jblance'))
                    ->where($db->quoteName('status') . ' = ' . $db->quote('active'))
                    ->where($db->quoteName('next_due') . ' <= ' . $db->quote(Factory::getDate()->toSql()))
                    ->order($db->quoteName('next_due') . ' ASC');
                $db->setQuery($dueQuery, 0, $limit);
                $jblanceRows = $db->loadObjectList() ?: [];

                foreach ($jblanceRows as $due)
				{
                    $result['processed']++;
                    $lockName = 'debel_jblance_' . (int) $due->id;
                    $db->setQuery('SELECT GET_LOCK(' . $db->quote($lockName) . ', 0)');
                    
					if ((int) $db->loadResult() !== 1)
					{
                        $result['items'][] = [
                            'id' => (int) $due->id,
                            'provider' => 'jblance',
                            'status' => 'skipped',
                            'message' => 'Another cron process is handling this recurring payment.'
                        ];
                        continue;
                    }

                    try
					{
                        $db->transactionStart();

                        $lockQuery = $db->getQuery(true)->select('*')
                            ->from($db->quoteName('#__debel_recurrings'))
                            ->where($db->quoteName('id') . ' = ' . (int) $due->id . ' FOR UPDATE');
                        $db->setQuery($lockQuery);
                        $current = $db->loadObject();

                        if (!$current || $current->status !== 'active' || $current->next_due > Factory::getDate()->toSql())
						{
                            $db->transactionCommit();
                            continue;
                        }

                        $meta = json_decode((string) $current->metadata, true) ?: [];
                        $oldSubscriptionId = (int) ($meta['subscription_id'] ?? $current->external_subscription_id);
                        $planId = (int) ($meta['plan_id'] ?? 0);

                        if ((int) $current->user_id < 1 || $oldSubscriptionId < 1 || $planId < 1)
						{
                            throw new \RuntimeException('JoomBri recurring record is missing its user, subscription, or plan ID.');
                        }

                        $subQuery = $db->getQuery(true)->select('*')
                            ->from($db->quoteName('#__jblance_plan_subscr'))
                            ->where($db->quoteName('id') . ' = ' . $oldSubscriptionId)
                            ->where($db->quoteName('user_id') . ' = ' . (int) $current->user_id);
                        $db->setQuery($subQuery);
                        $oldSubscription = $db->loadObject();

                        $planQuery = $db->getQuery(true)->select('*')
                            ->from($db->quoteName('#__jblance_plan'))
                            ->where($db->quoteName('id') . ' = ' . $planId);
                        $db->setQuery($planQuery);
                        $plan = $db->loadObject();

                        if (!$oldSubscription || !$plan || (int) $oldSubscription->plan_id !== $planId)
						{
                            throw new \RuntimeException('The original JoomBri subscription or plan no longer exists.');
                        }

                        // JoomBri uses approved=2 for cancelled subscriptions.
                        if ((int) $oldSubscription->approved === 2)
						{
                            $cancelUpdate = (object) [
                                'id' => (int) $current->id,
                                'status' => 'cancelled',
                                'modified' => Factory::getDate()->toSql()
                            ];
                            $db->updateObject('#__debel_recurrings', $cancelUpdate, 'id');
                            $db->transactionCommit();
                            $result['items'][] = [
                                'id' => (int) $current->id,
                                'provider' => 'jblance',
                                'status' => 'cancelled',
                                'message' => 'The JoomBri subscription was cancelled.'
                            ];
                            continue;
                        }

                        if ((int) $plan->published !== 1 || (int) $plan->lifetime === 1 || (int) $plan->days < 1 || !in_array((string) $plan->days_type, ['days', 'weeks', 'months', 'years'], true))
						{
                            $pauseUpdate = (object) [
                                'id' => (int) $current->id,
                                'status' => 'paused',
                                'modified' => Factory::getDate()->toSql()
                            ];
							
                            $db->updateObject('#__debel_recurrings', $pauseUpdate, 'id');
                            $db->transactionCommit();
							
                            $result['items'][] = [
                                'id' => (int) $current->id,
                                'provider' => 'jblance',
                                'status' => 'paused',
                                'message' => 'The plan is unpublished, lifetime, or has an invalid renewal period.'
                            ];
							
                            continue;
                        }

                        $amount = round((float) $current->amount, 2);
                        $currency = strtoupper((string) $current->currency);
                        
						if ($amount <= 0 || !preg_match('/^[A-Z]{3}$/', $currency))
						{
                            throw new \RuntimeException('Invalid recurring amount or currency.');
                        }

                        // Stable for this due date: a retry cannot charge twice.
                        $reference = 'JBL-R' . (int) $current->id . '-' . date('YmdHis', strtotime((string) $current->next_due));

                        $existingQuery = $db->getQuery(true)->select('internal_transaction_id')
                            ->from($db->quoteName('#__debel_jblance_charges'))
                            ->where($db->quoteName('reference') . ' = ' . $db->quote($reference));
                        $db->setQuery($existingQuery);
                        $existingTransactionId = (int) $db->loadResult();

                        if ($existingTransactionId > 0)
						{
                            throw new \RuntimeException('This renewal reference was already charged; investigate before retrying.');
                        }

                        $balanceQuery = $db->getQuery(true)->select('*')
                            ->from($db->quoteName('#__debel_financial_balances'))
                            ->where($db->quoteName('user_id') . ' = ' . (int) $current->user_id)
                            ->where($db->quoteName('currency') . ' = ' . $db->quote($currency) . ' FOR UPDATE');
                        $db->setQuery($balanceQuery);
                        $balance = $db->loadObject();

                        if (!$balance || (float) $balance->available_balance + 0.0000001 < $amount)
						{
                            throw new \RuntimeException('Insufficient DEBEL wallet balance for this JoomBri renewal.');
                        }

                        $now = Factory::getDate()->toSql();
                        $after = (float) $balance->available_balance - $amount;
                        $description = 'JoomBri membership recurring renewal #' . $oldSubscriptionId;

                        $transaction = (object) [
                            'user_id' => (int) $current->user_id,
                            'provider' => 'jblance',
                            'transaction_type' => 'charge',
                            'reference' => $reference,
                            'related_id' => $oldSubscriptionId,
                            'amount' => number_format($amount, 6, '.', ''),
                            'fee' => '0.000000',
                            'currency' => $currency,
                            'status' => 'succeeded',
                            'description' => $description,
                            'metadata' => json_encode([
                                'source' => 'com_jblance',
                                'recurring_id' => (int) $current->id,
                                'subscription_id' => $oldSubscriptionId,
                                'plan_id' => $planId
                            ], JSON_UNESCAPED_SLASHES),
                            'created' => $now,
                            'modified' => $now,
                            'created_by' => (int) $current->user_id,
                            'modified_by' => (int) $current->user_id
                        ];
                        
						$db->insertObject('#__debel_internal_transactions', $transaction);
                        $transactionId = (int) $db->insertid();

                        $balanceUpdate = (object) [
                            'id' => (int) $balance->id,
                            'available_balance' => number_format($after, 6, '.', ''),
                            'lifetime_debits' => number_format((float) $balance->lifetime_debits + $amount, 6, '.', ''),
                            'modified' => $now
                        ];
                        $db->updateObject('#__debel_financial_balances', $balanceUpdate, 'id');

                        $ledgerEntry = (object) [
                            'user_id' => (int) $current->user_id,
                            'currency' => $currency,
                            'transaction_scope' => 'internal',
                            'transaction_id' => $transactionId,
                            'entry_type' => 'debit',
                            'amount_delta' => number_format(-$amount, 6, '.', ''),
                            'balance_after' => number_format($after, 6, '.', ''),
                            'description' => mb_substr($description, 0, 255),
                            'created' => $now
                        ];
                        $db->insertObject('#__debel_balance_ledger', $ledgerEntry);

                        $chargeRecord = (object) [
                            'reference' => $reference,
                            'user_id' => (int) $current->user_id,
                            'internal_transaction_id' => $transactionId,
                            'amount' => number_format($amount, 6, '.', ''),
                            'currency' => $currency,
                            'created' => $now
                        ];
                        $db->insertObject('#__debel_jblance_charges', $chargeRecord);

                        // Recreate the JoomBri subscription using the plan's original entitlement limits.
                        Factory::getApplication()->bootComponent('com_jblance');
                        $factoryHelperFile = JPATH_ADMINISTRATOR . '/components/com_jblance/src/Helper/FactoryHelper.php';
                        
						if (!class_exists('\\JoomBri\\Component\\Jblance\\Administrator\\Helper\\FactoryHelper'))
						{
                            if (!is_file($factoryHelperFile))
							{
                                throw new \RuntimeException('JoomBri FactoryHelper.php was not found.');
                            }
							
                            require_once $factoryHelperFile;
                        }

                        $newSubscription = clone $oldSubscription;
                        
						unset($newSubscription->id);
                        $newSubscription->approved = 0;
                        $newSubscription->access_count = 0;
                        $newSubscription->gateway = 'debelwallet';
                        $newSubscription->gateway_id = $reference;
                        $newSubscription->trans_id = 0;
                        $newSubscription->date_buy = $now;
                        $newSubscription->date_approval = null;
                        $newSubscription->date_expire = null;
                        $newSubscription->invoiceNo = $reference;
                        $newSubscription->date_refund = null;
                        $newSubscription->refund_trans_id = 0;

                        $planParams = new Registry();
                        $planParams->loadString((string) $plan->params);
                        $bidCount = (int) $planParams->get('flBidCount', 0);
                        $projectCount = (int) $planParams->get('buyProjectCount', 0);
                        $newSubscription->bids_allowed = $bidCount;
                        $newSubscription->bids_left = $bidCount;
                        $newSubscription->projects_allowed = $projectCount;
                        $newSubscription->projects_left = $projectCount;

                        $db->insertObject('#__jblance_plan_subscr', $newSubscription);
                        $newSubscriptionId = (int) $db->insertid();
                        
						if ($newSubscriptionId < 1)
						{
                            throw new \RuntimeException('Could not create the renewed JoomBri subscription.');
                        }

                        \JoomBri\Component\Jblance\Administrator\Helper\FactoryHelper::approveSubscription($newSubscriptionId);

                        $newSubQuery = $db->getQuery(true)->select('date_expire')
                            ->from($db->quoteName('#__jblance_plan_subscr'))
                            ->where($db->quoteName('id') . ' = ' . $newSubscriptionId);
                        $db->setQuery($newSubQuery);
                        $nextDue = (string) $db->loadResult();
                        
						if ($nextDue === '')
						{
                            throw new \RuntimeException('JoomBri did not set the renewed subscription expiry date.');
                        }

                        $meta['subscription_id'] = $newSubscriptionId;
                        $meta['plan_id'] = $planId;
                        $meta['last_transaction_id'] = $transactionId;
                        $meta['last_renewed_at'] = $now;

                        $recurringUpdate = (object) [
                            'id' => (int) $current->id,
                            'external_subscription_id' => (string) $newSubscriptionId,
                            'next_due' => $nextDue,
                            'metadata' => json_encode($meta, JSON_UNESCAPED_SLASHES),
                            'modified' => $now
                        ];
                        $db->updateObject('#__debel_recurrings', $recurringUpdate, 'id');

                        $db->transactionCommit();
                        $result['succeeded']++;
                        $result['items'][] = [
                            'id' => (int) $current->id,
                            'provider' => 'jblance',
                            'status' => 'succeeded',
                            'transaction_id' => $transactionId,
                            'new_subscription_id' => $newSubscriptionId,
                            'next_due' => $nextDue
                        ];
                    }
					catch (Throwable $e)
					{
                        $db->transactionRollback();
                        $result['failed']++;
                        $result['items'][] = [
                            'id' => (int) $due->id,
                            'provider' => 'jblance',
                            'status' => 'failed',
                            'message' => $e->getMessage()
                        ];
                    }
					finally
					{
                        $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote($lockName) . ')');
                        $db->execute();
                    }
                }
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            $app->close();
        }
		catch (Throwable $e)
		{
            http_response_code((int) ($e->getCode() >= 400 ? $e->getCode() : 500));
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            $app->close();
        }
    }
}
