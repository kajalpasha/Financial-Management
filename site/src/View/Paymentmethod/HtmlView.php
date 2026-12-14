<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Site\View\Paymentmethod;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public array $items = [];
	
    public function display($tpl = null)
    {
        $app = Factory::getApplication();
		$user = Factory::getApplication()->getIdentity();
		
        if (!$user || $user->guest)
		{
			$app->enqueueMessage(Text::_('COM_DEBEL_LOGIN_REQUIRED'), 'warning');
			$app->redirect('index.php');
			
			return;
		}
		
        $db = Factory::getDbo();
        $q = $db->getQuery(true)->select('id, method_type, label, account_holder, account_last4, currency, status, admin_note, created')
            ->from($db->quoteName('#__debel_payment_methods'))->where('user_id = '.(int)$user->id)->order('id DESC');
        $db->setQuery($q, 0, 100);
		$this->items = $db->loadObjectList() ?: [];
        
		parent::display($tpl);
    }
}
