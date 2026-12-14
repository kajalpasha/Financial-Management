<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Controller;

// No direct access
\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\Controller\FormController;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Language\Text;

/**
 * Editcatrate controller class.
 *
 * @since  5.0
 */
class EditcatrateController extends FormController
{
	/**
	 * Method to check out an item for editing and redirect to the edit form.
	 *
	 * @return void
     *
     * @throws Exception
	 */
	public function edit($key = NULL, $urlVar = NULL)
	{
		// Redirect to the edit screen.
		$this->setRedirect('index.php?option=com_debel&view=editcatrate&layout=edit');
	}

	/**
	 * Internal save method
	 *
	 * @return void
	 *
	 * @throws Exception
	 * @since  1.6
	 */
	public function save($key = NULL, $urlVar = NULL)
	{
		// Check for request forgeries.
		$this->checkToken();

		// Initialise variables.
		$app 	= Factory::getApplication();
		$task 	= $app->input->get('task', 'apply', 'string');
		$model	= $this->getModel('Editcatrate', 'Administrator');

		// Get the form data.
		$data = $app->input->get('jform', array(), 'array');

		// Check for errors.
		if ($data === false)
		{
			// Get the validation messages.
			$errors = $model->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof Exception)
				{
					$this->setMessage($errors[$i]->getMessage(), 'warning');
				}
				else
				{
					$this->setMessage($errors[$i], 'warning');
				}
			}

			$jform = $app->input->get('jform', array(), 'ARRAY');

			// Save the data in the session.
			$app->setUserState('com_debel.editcatrate.data', $jform);

			// Redirect back to the edit screen.
			$this->setRedirect('index.php?option=com_debel&task=editcatrate.edit');
			$this->redirect();
		}

		// Attempt to save the data.
		$return = $model->save($data);

		// Check for errors.
		if ($return === false)
		{
			// Save the data in the session.
			$app->setUserState('com_debel.editcatrate.data', $data);

			// Redirect back to the edit screen.
			$this->setMessage(Text::sprintf('COM_DEBEL_CONFIG_SAVE_FAILED', $model->getError()), 'warning');
			$this->setRedirect('index.php?option=com_debel&task=editcatrate.edit');
			$this->redirect();
		}

		// Set success message.
		if (!empty($return))
		{
			$this->setMessage(Text::_('COM_DEBEL_CATRATE_SAVED_SUCCESSFULLY'));
		}
		
		if ($task == 'save')
		{
			// Flush the data from the session.
			$app->setUserState('com_debel.edit.editcatrate.data', null);
			
			$this->setRedirect('index.php?option=com_debel&view=catrates');
		}
		else
		{
			$this->setRedirect('index.php?option=com_debel&task=editcatrate.edit');
		}
		
		$this->redirect();
	}

	/**
	 * Method to abort current operation
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	public function cancel($key = NULL)
	{
		$app = Factory::getApplication();

		// Flush the data from the session.
		$app->setUserState('com_debel.editcatrate.data', null);
		
		$this->setRedirect('index.php?option=com_debel&view=catrates');
	}
}
