<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
 
namespace Debel\Component\Debel\Site\Controller;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;

class LiquidtrustController extends BaseController
{
    /** Fail closed: never accept unauthenticated escrow state changes. */
    public function webhook(): void
    {
        $app = Factory::getApplication();
        $app->setHeader('status', '503', true);
        $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        
		echo 'LiquidTrust webhook is not enabled: provider webhook contract is not configured.';
        
		$app->close();
    }
}
