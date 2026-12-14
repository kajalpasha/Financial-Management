<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Model;

\defined('_JEXEC') or die;

use \Joomla\CMS\MVC\Model\ListModel;
use \Joomla\CMS\Factory;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

class FinancialBaseModel extends ListModel
{
    protected $pageKey = '';
	
    public function __construct($config = [])
	{
		parent::__construct($config);
	}
    
	public function getItems()
    {
        $page = FinancialHelper::pages()[$this->pageKey] ?? null;
        
		if (!$page) return [];
        
		$db = $this->getDatabase();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName($page['table']))->order($db->quoteName('id') . ' DESC');
        
		$search = trim((string) $this->getState('filter.search'));
        if ($search !== '')
		{
            $searchFields = [];
            
			foreach (array_keys($page['columns']) as $field)
			{
                if (in_array($field, ['reference', 'gateway', 'provider', 'transaction_type', 'status', 'event', 'subject', 'label', 'application_reference'], true))
				{
                    $searchFields[] = $db->quoteName($field) . ' LIKE ' . $db->quote('%' . $db->escape($search, true) . '%');
                }
            }
			
            if ($searchFields) $query->where('(' . implode(' OR ', $searchFields) . ')');
        }
		
        $db->setQuery($query, 0, 100);
        
		return $db->loadObjectList() ?: [];
    }
	
    public function getItem($id)
    {
        $page = FinancialHelper::pages()[$this->pageKey] ?? null;
        
		if (!$page) return null;
        
		if (!(int) $id)
		{
			$item = new \stdClass();
			$item->id = 0;
			
			foreach (array_keys($page['fields']) as $field) $item->$field = ''; return $item;
		}
		
        $db = $this->getDatabase();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName($page['table']))->where($db->quoteName('id') . ' = ' . (int) $id);
        $db->setQuery($query);
        
		return $db->loadObject();
    }
	
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState('a.id', 'DESC');
        
		$this->setState('filter.search', $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string'));
    }
}
