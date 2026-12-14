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

use \Debel\Component\Debel\Site\Service\Xendit;
use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;

class XenditController extends BaseController
{
    public function webhook(): void
    {
        $app = Factory::getApplication();
        
		try 
		{
            if (strtoupper($app->input->getMethod()) !== 'POST') throw new \RuntimeException('POST required');
            
			$raw = file_get_contents('php://input');
            $payload = json_decode((string) $raw, true);
            
			if (!is_array($payload)) throw new \RuntimeException('Invalid JSON');
            
			$headers = function_exists('getallheaders') ? array_change_key_case((array) getallheaders(), CASE_LOWER) : [];
            
			if (empty($headers['x-callback-token']) && isset($_SERVER['HTTP_X_CALLBACK_TOKEN'])) $headers['x-callback-token'] = (string) $_SERVER['HTTP_X_CALLBACK_TOKEN'];
            
			Xendit::processWebhook($payload, $headers);
            
			$app->setHeader('status', '200', true); echo 'OK';
        }
		catch (\Throwable $e)
		{
            $app->setHeader('status', '400', true); echo 'Invalid webhook';
        }
		
        $app->close();
    }
}
