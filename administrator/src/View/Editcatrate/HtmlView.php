<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Agencypanel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Editcatrate;

// No direct access
\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Debel\Component\Debel\Administrator\Helper\DebelHelper;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;

/**
 * View class for Edit caterate form.
 *
 * @since  5.0.0
 */
class HtmlView extends BaseHtmlView
{
	protected $state;
	
	protected $form;
	
	protected $catrates;
	
	protected $canSave;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  Template name
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	public function display($tpl = null)
	{
		$app  = Factory::getApplication();

		$this->state	= $this->get('State');
		$this->form		= $this->get('Form');
		$this->catrates	= $this->get('Catrates');
		$this->canSave	= $this->get('CanSave');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new Exception(implode("\n", $errors));
		}
		
		$this->addToolbar();
		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	protected function addToolbar()
	{
		Factory::getApplication()->input->set('hidemainmenu', true);

		$user  = Factory::getApplication()->getIdentity();
		$canDo = DebelHelper::getActions();

		ToolbarHelper::title(Text::_('COM_DEBEL_TITLE_EDITCATRATE'), "generic");

		// If not checked out, can save the item.
		if ($canDo->get('core.edit') || ($canDo->get('core.create')))
		{
			ToolbarHelper::apply('editcatrate.apply', 'JTOOLBAR_APPLY');
			ToolbarHelper::save('editcatrate.save', 'JTOOLBAR_SAVE');
		}
		
		ToolbarHelper::cancel('editcatrate.cancel', 'JTOOLBAR_CLOSE');
	}
}
