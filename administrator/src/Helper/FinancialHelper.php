<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Helper;

\defined('_JEXEC') or die;

/** Shared metadata for the first Financial administrator scaffold. */
class FinancialHelper
{
    public static function pages(): array
    {
        return [
            'refundrequests' => ['title'=>'Refund Requests','table'=>'#__debel_refund_requests','columns'=>['id'=>'ID','user_id'=>'User ID','purchase_reference'=>'Purchase','amount'=>'Amount','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>[]],
            'financialdashboard' => ['title' => 'Dashboard', 'table' => '#__debel_financial_dashboard_daily', 'columns' => [], 'fields' => []],
            'externaltransactions' => ['title'=>'External Transactions','table'=>'#__debel_financial_transactions','columns'=>['id'=>'ID','gateway'=>'Gateway','transaction_type'=>'Type','reference'=>'Reference','user_id'=>'User ID','amount'=>'Amount','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>['gateway'=>'text','transaction_type'=>'text','reference'=>'text','gateway_reference'=>'text','user_id'=>'number','amount'=>'number','fee'=>'number','currency'=>'text','status'=>'select','description'=>'textarea','metadata'=>'textarea']],
            'internaltransactions' => ['title'=>'Internal Transactions','table'=>'#__debel_internal_transactions','columns'=>['id'=>'ID','provider'=>'Provider','transaction_type'=>'Type','reference'=>'Reference','user_id'=>'User ID','amount'=>'Amount','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>['provider'=>'text','transaction_type'=>'text','reference'=>'text','related_id'=>'number','user_id'=>'number','amount'=>'number','fee'=>'number','currency'=>'text','status'=>'select','description'=>'textarea','metadata'=>'textarea']],
            'virtualcards' => ['title'=>'Virtual cards','table'=>'#__debel_virtual_cards','columns'=>['id'=>'ID','user_id'=>'User ID','provider'=>'Provider','application_reference'=>'Application','card_type'=>'Card type','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>['user_id'=>'number','provider'=>'text','application_reference'=>'text','card_type'=>'text','currency'=>'text','status'=>'select','holder_name'=>'text','masked_number'=>'text','provider_card_id'=>'text','admin_note'=>'textarea','application_data'=>'textarea','provider_data'=>'textarea']],
            'escrows' => ['title'=>'Escrows','table'=>'#__debel_escrows','columns'=>['id'=>'ID','project_id'=>'Project','buyer_id'=>'Buyer','seller_id'=>'Seller','amount'=>'Amount','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>['project_id'=>'number','buyer_id'=>'number','seller_id'=>'number','amount'=>'number','currency'=>'text','status'=>'select','external_reference'=>'text','description'=>'textarea','admin_note'=>'textarea']],
            'recurrings' => ['title'=>'Recurrings','table'=>'#__debel_recurrings','columns'=>['id'=>'ID','user_id'=>'User ID','provider'=>'Provider','external_subscription_id'=>'Subscription','amount'=>'Amount','currency'=>'Currency','interval_unit'=>'Interval','next_due'=>'Next due','status'=>'Status'],'fields'=>['user_id'=>'number','provider'=>'text','external_subscription_id'=>'text','reference'=>'text','amount'=>'number','currency'=>'text','interval_unit'=>'text','interval_count'=>'number','next_due'=>'datetime','status'=>'select','metadata'=>'textarea']],
            'paymentmethods' => ['title'=>'User payment methods','table'=>'#__debel_payment_methods','columns'=>['id'=>'ID','user_id'=>'User ID','method_type'=>'Method','label'=>'Label','account_holder'=>'Account holder','account_last4'=>'Last 4','currency'=>'Currency','status'=>'Status','created'=>'Created'],'fields'=>['user_id'=>'number','method_type'=>'text','label'=>'text','account_holder'=>'text','account_last4'=>'text','provider_token'=>'text','details_encrypted'=>'textarea','currency'=>'text','status'=>'select','admin_note'=>'textarea']],
            'emailcontents' => ['title'=>'Email content','table'=>'#__debel_email_templates','columns'=>['id'=>'ID','event'=>'Event','subject'=>'Subject','enabled'=>'Enabled','modified'=>'Modified'],'fields'=>['event'=>'text','subject'=>'text','body'=>'textarea','enabled'=>'select']],
            'financialsettings' => ['title'=>'Settings','table'=>'#__debel_financial_settings','columns'=>['id'=>'ID','setting_group'=>'Group','setting_key'=>'Setting','setting_value'=>'Value','value_type'=>'Type'],'fields'=>['setting_group'=>'text','setting_key'=>'text','setting_value'=>'textarea','value_type'=>'text']],
        ];
    }

    /** Standard placeholders shared by payment, refund, escrow and identity notification templates. */
    public static function emailPlaceholders(): array
    {
        return [
            'customer_name' => 'Customer display name', 'customer_email' => 'Customer email address', 'customer_phone' => 'Customer phone number',
            'transaction_id' => 'Internal transaction ID', 'payment_id' => 'Provider payment ID', 'order_number' => 'Order or reference number',
            'reference_id' => 'External reference ID', 'gateway_name' => 'SecurePay, Xendit, Airwallex, or other provider',
            'amount' => 'Transaction amount', 'currency' => 'ISO currency code', 'fee_amount' => 'Payment or platform fee', 'net_amount' => 'Net amount after fees',
            'status' => 'Current transaction or review status', 'created_at' => 'Creation timestamp', 'updated_at' => 'Last update timestamp',
            'receipt_url' => 'Receipt URL', 'invoice_url' => 'Invoice URL', 'retry_url' => 'Payment retry URL', 'status_url' => 'Transaction status URL',
            'refund_id' => 'Refund identifier', 'refund_reason' => 'Refund reason', 'refunded_amount' => 'Refunded amount',
            'verification_status' => 'Didit identity verification status', 'verification_session_id' => 'Didit session identifier',
            'escrow_id' => 'Escrow record identifier', 'escrow_release_status' => 'Escrow release status', 'project_title' => 'JoomBri project title',
            'withdrawal_id' => 'Withdrawal request identifier', 'payment_method' => 'User payout method label', 'next_due' => 'Next recurring payment date',
            'site_name' => 'Website name', 'site_url' => 'Website URL', 'support_email' => 'Support email address',
        ];
    }

    /** Replace {{placeholder}} tokens in a stored subject or body using a normalized event payload. */
    public static function renderEmailTemplate(string $template, array $variables): string
    {
        $replace = [];
        foreach ($variables as $key => $value) {
            $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $key);
            if ($name !== '') $replace['{{' . $name . '}}'] = is_scalar($value) ? (string) $value : '';
        }
		
        return strtr($template, $replace);
    }

    public static function statusOptions(): array
    {
        return ['pending'=>'Pending','in_review'=>'In review','approved'=>'Approved','succeeded'=>'Succeeded','success'=>'Success','cancelled'=>'Cancelled','rejected'=>'Rejected','declined'=>'Declined','refunded'=>'Refunded','failed'=>'Failed','active'=>'Active','inactive'=>'Inactive','processing'=>'Processing','completed'=>'Completed','funded'=>'Funded','in_progress'=>'In progress','released'=>'Released','disputed'=>'Disputed','queued'=>'Queued','delivered'=>'Delivered','bounced'=>'Bounced','opened'=>'Opened'];
    }
}
