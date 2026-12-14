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

use \Joomla\CMS\Factory;

class PaymentmethodsModel extends FinancialBaseModel
{
	protected $pageKey = 'paymentmethods';

    /** Decrypt payout destination details for authorized administrators only. */
    public function getItems()
    {
        $items = parent::getItems();
        $secret = (string) Factory::getConfig()->get('secret');
        
		if ($secret === '') return $items;
        
		$key = hash('sha256', $secret, true);
        
		foreach ($items as $item)
		{
            $item->account_details = [];
            $packed = base64_decode((string) ($item->details_encrypted ?? ''), true);
            
			if ($packed === false || strlen($packed) < 29) continue;
            
			$iv = substr($packed, 0, 12);
            $tag = substr($packed, 12, 16);
            $cipher = substr($packed, 28);
            $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            
			if ($plain !== false)
			{
                $details = json_decode($plain, true);
				
                if (is_array($details)) $item->account_details = $details;
            }
        }
		
        return $items;
    }
}
