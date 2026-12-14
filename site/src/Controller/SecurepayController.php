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

use \Debel\Component\Debel\Site\Service\SecurePay;
use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;
use \RuntimeException;

/** Public server-to-server SecurePay callback. HMAC verification replaces CSRF for this endpoint. */
class SecurepayController extends BaseController
{
    public function callback(): void
    {
        $app = Factory::getApplication();
        
		try
		{
            if (strtoupper($app->input->getMethod()) !== 'POST')
			{
                throw new RuntimeException('POST required.');
            }
            
			$payload = $app->input->post->getArray();
            SecurePay::processCallback($payload);
            $app->setHeader('status', '200', true);
            $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
            
			echo 'OK';
        }
		catch (\Throwable $e)
		{
            // Do not disclose credentials, callback payloads or internal exception details.
            $app->setHeader('status', '400', true);
            $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
            
			echo 'Invalid callback';
        }
		
        $app->close();
    }
}
