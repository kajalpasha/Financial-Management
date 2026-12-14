<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Internaltransactions;

\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Joomla\CMS\Factory;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

class HtmlView extends BaseHtmlView
{
    public $items = [];
	public $item = null;
	public $page = [];
	
    public function display($tpl = null)
    {
        $this->page = FinancialHelper::pages()['internaltransactions'];
        $model = $this->getModel();
        $id = Factory::getApplication()->input->getInt('id');
        
		if ($this->getLayout() === 'edit')
			$this->item = $model->getItem($id);
        else
			$this->items = $model->getItems();
        
		parent::display($tpl);
    }
}
