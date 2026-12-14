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

class RefundrequestsModel extends ListModel
{
    public function getItems()
    {
        $db = $this->getDatabase();
		
        $q = $db->getQuery(true)->select('r.*, u.name AS user_name')
            ->from($db->quoteName('#__debel_refund_requests','r'))
            ->join('LEFT',$db->quoteName('#__users','u').' ON u.id = r.user_id')
            ->order('r.id DESC');
        $db->setQuery($q,0,250);
        
		return $db->loadObjectList() ?: [];
    }
}
