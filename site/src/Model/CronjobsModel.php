<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Site\Model;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Model\BaseDatabaseModel;

class CronjobsModel extends BaseDatabaseModel
{
    public function getDueRecurrings(int $limit = 25): array
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_recurrings'))
            ->where($db->quoteName('provider') . ' = ' . $db->quote('osmembership'))
            ->where($db->quoteName('status') . ' = ' . $db->quote('active'))
            ->where($db->quoteName('next_due') . ' <= ' . $db->quote(Factory::getDate()->toSql()))
            ->order($db->quoteName('next_due') . ' ASC');
        $db->setQuery($query, 0, max(1, min(100, $limit)));
		
        return $db->loadObjectList() ?: [];
    }
}
