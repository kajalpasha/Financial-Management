<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Site\View\Refundrequest;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public array $items = [];
    public array $eligible = [];
    public $balance = null;
    
	public function display($tpl = null)
    {
		$app = Factory::getApplication();
		$user = $app->getIdentity();

        // Frontend views are available to authenticated users only.
		if (!$user || $user->guest)
		{
			$app->enqueueMessage(Text::_('COM_DEBEL_LOGIN_REQUIRED'), 'warning');
			$app->redirect('index.php');
			
			return;
		}
		
        $db = Factory::getDbo();
        $uid = (int)$user->id;
		
        if ('Refundrequest' === 'Addmoney')
		{
            $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_transactions'))
                ->where($db->quoteName('user_id').' = '.$uid)->where($db->quoteName('gateway').' = '.$db->quote('securepay'))
                ->where($db->quoteName('transaction_type').' = '.$db->quote('deposit'))->order($db->quoteName('id').' DESC');
            $db->setQuery($q,0,50);
			$this->items = $db->loadObjectList() ?: [];
            
			$q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_balances'))
                ->where($db->quoteName('user_id').' = '.$uid)->where($db->quoteName('currency').' = '.$db->quote('MYR'));
            $db->setQuery($q);
			$this->balance = $db->loadObject();
        }
		elseif ('Refundrequest' === 'Virtualcardapplication')
		{
            $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_virtual_cards'))
                ->where($db->quoteName('user_id').' = '.$uid)->order($db->quoteName('id').' DESC');
            $db->setQuery($q,0,30);
			$this->items = $db->loadObjectList() ?: [];
        }
		else
		{
            $q = $db->getQuery(true)->select('r.*, t.description AS purchase_description')
                ->from($db->quoteName('#__debel_refund_requests','r'))
                ->join('LEFT',$db->quoteName('#__debel_internal_transactions','t').' ON t.id = r.internal_transaction_id')
                ->where('r.user_id = '.$uid)->order('r.id DESC');
            $db->setQuery($q,0,50);
			$this->items = $db->loadObjectList() ?: [];
			
            $q = $db->getQuery(true)->select('t.id,t.reference,t.provider,t.transaction_type,t.amount,t.currency,t.created,t.description')
                ->from($db->quoteName('#__debel_internal_transactions','t'))
                ->where('t.user_id = '.$uid)->where('t.status IN ('.$db->quote('succeeded').','.$db->quote('success').','.$db->quote('completed').')')
                ->where('t.transaction_type IN ('.$db->quote('charge').','.$db->quote('purchase').')')
                ->where('t.amount > 0')->where('NOT EXISTS (SELECT 1 FROM '.$db->quoteName('#__debel_refund_requests','r').' WHERE r.internal_transaction_id = t.id)')
                ->order('t.id DESC');
            $db->setQuery($q,0,100);
			$this->eligible = $db->loadObjectList() ?: [];
        }
		
        parent::display($tpl);
    }
}
