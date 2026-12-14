<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
 
namespace Debel\Component\Debel\Site\Service;

\defined('_JEXEC') or die;

use \RuntimeException;

/** LiquidTrust connector boundary. No public API contract is published; do not guess endpoints or signatures. */
class LiquidTrust
{
    public static function assertConfigured(): void
    {
        $partnerId = defined('DEBEL_LIQUIDTRUST_PARTNER_ID') ? (string) constant('DEBEL_LIQUIDTRUST_PARTNER_ID') : '';
        $contractVersion = defined('DEBEL_LIQUIDTRUST_API_CONTRACT_VERSION') ? (string) constant('DEBEL_LIQUIDTRUST_API_CONTRACT_VERSION') : '';
        
		if ($partnerId === '' || $contractVersion === '')
		{
            throw new RuntimeException('LiquidTrust API integration is disabled until partner credentials and the private API contract are configured.');
        }
        
		throw new RuntimeException('LiquidTrust API adapter requires the provider-issued endpoint, authentication, webhook and escrow lifecycle specification before live calls can be enabled.');
    }
}
