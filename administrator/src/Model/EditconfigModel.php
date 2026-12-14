<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Model;

// No direct access.
\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\Model\FormModel;
use \Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\Table\Table;
use \Joomla\Utilities\ArrayHelper;
use \Debel\Component\Debel\Administrator\Helper\DebelHelper;

/**
 * Methods supporting a list of Configs records.
 *
 * @since  5.0.0
 */
class EditconfigModel extends FormModel
{
	private $item = null;
	
	/**
	 * Get an array of data configs
	 *
	 * @return mixed Array of data configs on success, false on failure.
	 */
	public function getConfigs()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select(
			$this->getState(
				'list.select', 'DISTINCT a.*'
			)
		);
		$query->from('`#__debel_config` AS a');
		
		$db->setQuery($query);		
		$items = $db->loadObjectList();

		return $items;
	}
	
	/**
     * Method to get an ojbect.
     *
     * @param   integer $id The id of the object to get.
     *
     * @return Object|boolean Object on success, false on failure.
     *
     * @throws Exception
     */
    public function getItem($id = null)
    {
        if ($this->item === null)
        {
            $this->item = false;

            if (empty($id))
            {
                $id = 1;
            }

            // Get a level row instance.
            $table = $this->getTable('Debel', 'Table');

            if ($table !== false && $table->load($id) && !empty($table->id))
            {
                $id   = $table->id;

                // Convert the Table to a clean JObject.
                $properties = $table->getProperties(1);
                $this->item = ArrayHelper::toObject($properties, 'JObject');  
            }
        }

        return $this->item;
    }
	
	/**
     * Method to get the profile form.
     *
     * The base form is loaded from XML
     *
     * @param   array   $data     An optional array of data for the form to interogate.
     * @param   boolean $loadData True if the form is to load its own data (default case), false if not.
     *
     * @return    JForm    A JForm object on success, false on failure
     */
    public function getForm($data = array(), $loadData = true)
    {
        // Get the form.
        $form = $this->loadForm('com_debel.editconfig', 'editconfig', array(
                        'control'   => 'jform',
                        'load_data' => $loadData
                )
        );

        if (empty($form))
        {
            return false;
        }

        return $form;
    }
	
	/**
     * Method to get the data that should be injected in the form.
     *
     * @return    array  The default data is an empty array.
     * @since    1.6
     */
    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_debel.editconfig.data', array());

        if (empty($data))
        {
            $data = $this->getItem();
        }

        if ($data)
        {			
            return $data;
        }

        return array();
    }
	
	/**
     * Method to save the form data.
     *
     * @param   array $data The form data
     *
     * @return bool
     *
     * @throws Exception
     */
	public function save($data)
	{
		$table	= $this->getTable('Debel', 'Table');
		$user	= Factory::getUser();
		
		// Common data
		$data['modified_by'] = $user->get('id');
		$data['modified_on'] = date('Y-m-d H:i:s');
		
		// Save
		for ($i = 1; $i <= 3; $i++)
		{
			$res = $this->saveSorceRates($data, $i);
			
			if ($res == false)
			{
				return false;
			}
		}
		
		// Unset irregular
		unset($data['source_1']);
		unset($data['source_2']);
		unset($data['source_3']);
		
		// Save general
		$table->load($data['id']);
		$table->bind($data);
		
		if (!$table->store())
		{
			return false;
		}
		
		return true;
	}
	
	/**
     * Method to save default source rates.
     *
     * @param   array $data The row data
     *
     * @return bool
     *
     * @throws Exception
     */
	private function saveSorceRates($row, $n)
	{
		$db = $this->getDbo();
		
		$config				 = new \stdClass();
		$config->id			 = $n;
		$config->source		 = $n;
		$config->profit		 = $row['source_' . $n];
		$config->modified_by = $row['modified_by'];
		$config->modified_on = $row['modified_on'];
		$res = $db->updateObject('#__debel_config', $config, 'id', true);
		
		return $res;
	}
}
