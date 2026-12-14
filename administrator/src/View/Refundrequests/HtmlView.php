<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Refundrequests;

\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
	public array $items=[];
    
	public function display($tpl=null)
    {
		$this->items=$this->getModel()->getItems();
		
		parent::display($tpl);
    }
}
