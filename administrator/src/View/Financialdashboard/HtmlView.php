<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Financialdashboard;

\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

class HtmlView extends BaseHtmlView
{
    public $page = [];
    public $dashboard = [];

    public function display($tpl = null)
    {
        $this->page = FinancialHelper::pages()['financialdashboard'];
        $this->dashboard = $this->getModel()->getDashboardData();
		
        parent::display($tpl);
    }
}
