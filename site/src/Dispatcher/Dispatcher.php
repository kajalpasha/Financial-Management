<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Site\Dispatcher;

\defined('JPATH_PLATFORM') or die;

use \Joomla\CMS\Dispatcher\ComponentDispatcher;
use \Joomla\CMS\Language\Text;

/**
 * ComponentDispatcher class for Com_Debel
 *
 * @since  5.0.0
 */
class Dispatcher extends ComponentDispatcher
{
	/**
	 * Dispatch a controller task. Redirecting the user if appropriate.
	 *
	 * @return  void
	 *
	 * @since   5.0.0
	 */
	public function dispatch()
	{
		parent::dispatch();
	}
}
