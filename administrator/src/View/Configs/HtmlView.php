<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\View\Configs;

// No direct access
\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Debel\Component\Debel\Administrator\Helper\DebelHelper;
use \Joomla\CMS\Toolbar\Toolbar;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\Form\Form;
use \Joomla\CMS\HTML\Helpers\Sidebar;

/**
 * View class for a list of Configs.
 *
 * @since  5.0.0
 */
class HtmlView extends BaseHtmlView
{
	protected $items;
	
	protected $sources;

	protected $pagination;

	protected $state;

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
		$this->state			= $this->get('State');
		$this->items			= $this->get('Items');
		$this->pagination		= $this->get('Pagination');
		$this->filterForm		= $this->get('FilterForm');
		$this->activeFilters	= $this->get('ActiveFilters');
		$this->sources			= DebelHelper::getSourceNames();

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new \Exception(implode("\n", $errors));
		}

		$this->addToolbar();

		$this->sidebar = Sidebar::render();
		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   5.0.0
	 */
	protected function addToolbar()
	{
		$state = $this->get('State');
		$canDo = DebelHelper::getActions();

		ToolbarHelper::title(Text::_('COM_DEBEL_TITLE_CONFIGS'), "jcc fa-percent");

		$toolbar = Toolbar::getInstance('toolbar');

		// Check if the form exists before showing the edit buttons
		$formPath = JPATH_COMPONENT_ADMINISTRATOR . '/src/View/Editconfig';

		if (file_exists($formPath))
		{
			if ($canDo->get('core.create'))
			{
				$toolbar->edit('editconfig.edit');
			}
		}

		if ($canDo->get('core.admin'))
		{
			$toolbar->preferences('com_debel');
		}

		// Set sidebar action
		Sidebar::setAction('index.php?option=com_debel&view=configs');
	}
	
	/**
	 * Method to order fields 
	 *
	 * @return void 
	 */
	protected function getSortFields()
	{
		return array(
			'a.`id`' => Text::_('JGRID_HEADING_ID'),
			'a.`source`' => Text::_('COM_DEBEL_CONFIGS_SOURCE'),
			'a.`profit`' => Text::_('COM_DEBEL_CONFIGS_PROFIT'),
		);
	}

	/**
	 * Check if state is set
	 *
	 * @param   mixed  $state  State
	 *
	 * @return bool
	 */
	public function getState($state)
	{
		return isset($this->state->{$state}) ? $this->state->{$state} : false;
	}
}
