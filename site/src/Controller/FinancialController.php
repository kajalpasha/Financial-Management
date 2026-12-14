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
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\MVC\Controller\BaseController;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Uri\Uri;
use \Debel\Component\Debel\Site\Service\SecurePay;

class FinancialController extends BaseController
{
    private function requireUser(): object
    {
        $user = Factory::getApplication()->getIdentity();
        
		if (!$user || $user->guest) throw new \RuntimeException(Text::_('COM_DEBEL_LOGIN_COMTINUE'), 403);
        
		return $user;
    }

    /** Submit a user's payout destination for administrator approval. */
    public function addPaymentMethod(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
        
		try
		{
            $user = $this->requireUser();
            $input = $app->input;
            $type = $input->post->getCmd('method_type');
            $label = trim($input->post->getString('label'));
            $holder = trim($input->post->getString('account_holder'));
            $currency = strtoupper(trim($input->post->getString('currency', 'MYR')));
            
			if (!in_array($type, ['bank', 'mobile_money', 'paypal'], true)) throw new \RuntimeException(Text::_('COM_DEBEL_CHOOSE_METHOD_TYPE'));
            
			if ($label === '' || $holder === '' || !preg_match('/^[A-Z]{3}$/', $currency)) throw new \RuntimeException(Text::_('COM_DEBEL_VALID_CC_CODE'));
            
			$details = [];            
			if ($type === 'bank')
			{
                $details = ['bank_name'=>trim($input->post->getString('bank_name')), 'account_number'=>preg_replace('/\s+/', '', $input->post->getString('account_number')), 'branch'=>trim($input->post->getString('branch')), 'routing_number'=>trim($input->post->getString('routing_number'))];
                
				if ($details['bank_name'] === '' || !preg_match('/^[A-Za-z0-9-]{5,40}$/', $details['account_number'])) throw new \RuntimeException(Text::_('COM_DEBEL_BANK_AC_NUMBER'));
                
				$last4 = substr($details['account_number'], -4);
            }
			elseif ($type === 'mobile_money')
			{
                $details = ['provider'=>trim($input->post->getString('mobile_provider')), 'account_number'=>preg_replace('/\s+/', '', $input->post->getString('mobile_number'))];
                
				if ($details['provider'] === '' || !preg_match('/^[0-9+.-]{7,25}$/', $details['account_number'])) throw new \RuntimeException(Text::_('COM_DEBEL_MFS_AC_NUMBER'));
                
				$last4 = substr(preg_replace('/\D/', '', $details['account_number']), -4);
            }
			else
			{
                $details = ['paypal_email'=>trim($input->post->getString('paypal_email'))];
                
				if (!filter_var($details['paypal_email'], FILTER_VALIDATE_EMAIL)) throw new \RuntimeException(Text::_('COM_DEBEL_PAYPAL_EMAIL'));
                
				$last4 = substr($details['paypal_email'], -4);
            }
			
            $secret = (string) Factory::getConfig()->get('secret');
            if ($secret === '') throw new \RuntimeException(Text::_('COM_DEBEL_SITE_SECRET_CONFIG'));
            
			$key = hash('sha256', $secret, true);
            $iv = random_bytes(12); $tag = '';
            $plain = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            
			if ($cipher === false) throw new \RuntimeException(Text::_('COM_DEBEL_PAYMENT_ITEM_NOT_STORED'));
            
			$encrypted = base64_encode($iv . $tag . $cipher);
            $db = Factory::getDbo();
            // Prevent duplicate pending destinations of the same type for this account.
            $q = $db->getQuery(true)->select('id')->from($db->quoteName('#__debel_payment_methods'))
                ->where($db->quoteName('user_id').' = '.(int)$user->id)
                ->where($db->quoteName('method_type').' = '.$db->quote($type))
                ->where($db->quoteName('status').' IN ('.$db->quote('pending').','.$db->quote('approved').')');
            $db->setQuery($q, 0, 1);
           
			if ($db->loadResult()) throw new \RuntimeException(Text::_('COM_DEBEL_PAYMENT_ITEM_EXISTS'));
            
			$row = (object)['user_id'=>(int)$user->id, 'method_type'=>$type, 'label'=>$label, 'account_holder'=>$holder,
                'account_last4'=>$last4, 'provider_token'=>'', 'details_encrypted'=>$encrypted, 'currency'=>$currency,
                'status'=>'pending', 'created'=>Factory::getDate()->toSql(), 'modified'=>Factory::getDate()->toSql()];
            $db->insertObject('#__debel_payment_methods', $row);
            
			$app->enqueueMessage(Text::_('COM_DEBEL_PAYMENT_ITEM_SUBMITTED'), 'message');
        }
		catch (\Throwable $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');
		}
        
		$app->redirect(Route::_('index.php?option=com_debel&view=paymentmethod', false));
    }

    public function deposit(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
        
		try
		{
            $user = $this->requireUser();
            $amount = trim($app->input->post->getString('amount'));
            $phone = trim($app->input->post->getString('phone'));
            if ($phone === '') throw new \RuntimeException(Text::_('COM_DEBEL_SECUREPAY_PHONE_REQUIRED'));
            
			if (!is_numeric($amount) || (float) $amount < 1 || (float) $amount > 100000)
			{
                throw new \RuntimeException(Text::_('COM_DEBEL_SECUREPAY_VALID_AMOUND'));
            }
            
			$db = Factory::getDbo();
            $q = $db->getQuery(true)->select('setting_value')->from($db->quoteName('#__debel_financial_settings'))
                ->where($db->quoteName('setting_key') . ' = ' . $db->quote('enable_gateway_securepay'));
            $db->setQuery($q);
            
			if ($db->loadResult() === '0') throw new \RuntimeException(Text::_('COM_DEBEL_SECUREPAY_DEPOSIT_DISABLED'));
            
			$callback = Uri::root() . 'index.php?option=com_debel&task=securepay.callback';
            $return = Uri::root() . 'index.php?option=com_debel&view=addmoney';
            $response = SecurePay::createPayment((int) $user->id, number_format((float)$amount, 2, '.', ''),
                (string)$user->name, (string)$user->email, $phone, 'DEBEL wallet deposit', $callback, $return);
            $url = '';
            
			foreach (['payment_url','redirect_url','checkout_url','url','payment_page_url'] as $key)
			{
                if (!empty($response[$key]) && is_string($response[$key]))
				{
					$url = $response[$key];
					break;
				}
            }
            
			if (!$url && isset($response['data']) && is_array($response['data']))
			{
                foreach (['payment_url','redirect_url','checkout_url','url'] as $key)
				{
                    if (!empty($response['data'][$key]) && is_string($response['data'][$key]))
					{
						$url = $response['data'][$key];
						break;
					}
                }
            }
            
			if (!$url || !filter_var($url, FILTER_VALIDATE_URL) || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https')
			{
                throw new \RuntimeException(Text::sprintf('COM_DEBEL_SECUREPAY_DEPOSIT_TOKEN_ERROR', ($response['order_number'] ?? 'unknown')));
            }
            
			$app->redirect($url);
            return;
        }
		catch (\Throwable $e)
		{
            $app->enqueueMessage($e->getMessage(), 'error');
            $app->redirect(Route::_('index.php?option=com_debel&view=addmoney', false));
        }
    }

    public function applyCard(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
        
		try
		{
            $user = $this->requireUser();
            $input = $app->input;
            $holder = trim($input->post->getString('holder_name'));
            $email = trim($input->post->getString('email'));
            $phone = trim($input->post->getString('phone'));
            $country = trim($input->post->getString('country'));
            $purpose = trim($input->post->getString('purpose'));
            $currency = strtoupper(trim($input->post->getString('currency', 'USD')));
            
			if ($holder === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $country === '' || $purpose === '')
			{
                throw new \RuntimeException(Text::_('COM_DEBEL_VCARD_FIELDS_REQUIRED'));
            }
            
			if (!preg_match('/^[A-Z]{3}$/', $currency)) throw new \RuntimeException(Text::_('COM_DEBEL_VCARD_INVALID_CURRENCY'));
           
		   $db = Factory::getDbo();
            $q = $db->getQuery(true)->select('id')->from($db->quoteName('#__debel_virtual_cards'))
                ->where($db->quoteName('user_id') . ' = ' . (int)$user->id)
                ->where($db->quoteName('status') . ' IN (' . $db->quote('pending') . ',' . $db->quote('in_review') . ')');
            $db->setQuery($q);
            
			if ($db->loadResult()) throw new \RuntimeException(Text::_(('COM_DEBEL_VCARD_APPLICATION_EXISTS'));
            
			$ref = 'CARD' . gmdate('YmdHis') . strtoupper(bin2hex(random_bytes(3)));
            $row = (object)[
                'user_id'=>(int)$user->id, 'provider'=>'manual_review', 'application_reference'=>$ref,
                'card_type'=>'virtual', 'currency'=>$currency, 'status'=>'pending', 'holder_name'=>$holder,
                'application_data'=>json_encode(['email'=>$email,'phone'=>$phone,'country'=>$country,'purpose'=>$purpose], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
                'created'=>Factory::getDate()->toSql(), 'modified'=>Factory::getDate()->toSql()
            ];
            
			$db->insertObject('#__debel_virtual_cards', $row);
            $templateQuery = $db->getQuery(true)->select(['subject','body'])->from($db->quoteName('#__debel_email_templates'))
                ->where($db->quoteName('event') . ' = ' . $db->quote('card.application.received'))
                ->where($db->quoteName('enabled') . ' = 1');
            $db->setQuery($templateQuery); $template = $db->loadObject();
            
			if ($template)
			{
                $vars = ['customer_name'=>$user->name,'customer_email'=>$email,'status'=>'pending','application_reference'=>$ref,
                    'site_name'=>$app->get('sitename'),'site_url'=>Uri::root()];
                $replace=[]; foreach($vars as $key=>$value) $replace['{{'.$key.'}}']=(string)$value;
                
				try
				{
                    $mailer=Factory::getMailer(); $mailer->addRecipient($email);
                    $mailer->setSubject(strtr((string)$template->subject,$replace));
                    $mailer->isHtml(true); $mailer->setBody(strtr((string)$template->body,$replace)); $mailer->Send();
                }
				catch (\Throwable $mailError)
				{
					/* Submission remains saved if email delivery fails. */
				}
            }
			
            $app->enqueueMessage(Text::sprintf('COM_DEBEL_VCARD_APPLICATION_SUBMITTED', $ref), 'message');
        }
		catch (\Throwable $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');
		}
        
		$app->redirect(Route::_('index.php?option=com_debel&view=virtualcardapplication', false));
    }

    public function requestRefund(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
        
		try
		{
            $user = $this->requireUser();
            $transactionId = $app->input->post->getInt('transaction_id');
            $reason = trim($app->input->post->getString('reason'));
            
			if ($transactionId < 1 || mb_strlen($reason) < 10) throw new \RuntimeException(Text::_('COM_DEBEL_RR_SELECT_FIELDS'));
            
			$db = Factory::getDbo();
            $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_internal_transactions'))
                ->where($db->quoteName('id') . ' = ' . $transactionId)
                ->where($db->quoteName('user_id') . ' = ' . (int)$user->id)
                ->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db,'quote'], ['succeeded','success','completed'])) . ')')
                ->where($db->quoteName('transaction_type') . ' IN (' . implode(',', array_map([$db,'quote'], ['charge','purchase'])) . ')')
                ->where($db->quoteName('amount') . ' > 0');
            $db->setQuery($q); $purchase = $db->loadObject();
            
			if (!$purchase) throw new \RuntimeException(Text::_('COM_DEBEL_RR_PURCHASE_INELIGIBLE'));
            
			$q = $db->getQuery(true)->select('id')->from($db->quoteName('#__debel_refund_requests'))
                ->where($db->quoteName('internal_transaction_id') . ' = ' . $transactionId);
            $db->setQuery($q);
            
			if ($db->loadResult()) throw new \RuntimeException(Text::_('COM_DEBEL_RR_EXISTS'));
            
			$row = (object)[
                'user_id'=>(int)$user->id, 'internal_transaction_id'=>(int)$purchase->id,
                'purchase_reference'=>(string)$purchase->reference, 'amount'=>$purchase->amount,
                'currency'=>$purchase->currency, 'reason'=>$reason, 'status'=>'pending',
                'created'=>Factory::getDate()->toSql(), 'modified'=>Factory::getDate()->toSql()
            ];
			
            $db->insertObject('#__debel_refund_requests', $row);
            
			$app->enqueueMessage(Text::_('COM_DEBEL_RR_SUBMITTED'), 'message');
        }
		catch (\Throwable $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');
		}
        
		$app->redirect(Route::_('index.php?option=com_debel&view=refundrequest', false));
    }
}
