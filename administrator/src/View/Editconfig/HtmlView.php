<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Agencypanel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Editconfig;

// No direct access
\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Debel\Component\Debel\Administrator\Helper\DebelHelper;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;

/**
 * View class for Edit user form.
 *
 * @since  5.0.0
 */
class HtmlView extends BaseHtmlView
{
	protected $state;
	
	protected $item;
	
	protected $form;
	
	protected $configs;
	
	protected $sources;
	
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
		$this->item		= $this->get('Item');
		$this->form		= $this->get('Form');
		$this->configs	= $this->get('Configs');
		$this->canSave	= $this->get('CanSave');
		$this->sources	= DebelHelper::getSourceNames();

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

		ToolbarHelper::title(Text::_('COM_DEBEL_TITLE_EDITCONFIG'), "generic");

		// If not checked out, can save the item.
		if ($canDo->get('core.edit') || ($canDo->get('core.create')))
		{
			ToolbarHelper::apply('editconfig.apply', 'JTOOLBAR_APPLY');
			ToolbarHelper::save('editconfig.save', 'JTOOLBAR_SAVE');
		}
		
		ToolbarHelper::cancel('editconfig.cancel', 'JTOOLBAR_CLOSE');
	}
}
