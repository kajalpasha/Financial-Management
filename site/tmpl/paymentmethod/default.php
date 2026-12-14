<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Router\Route;

$user = Factory::getApplication()->getIdentity();
?>

<div class="container com-debel-payment-methods">
	<h1><?php echo Text::_('COM_DEBEL_PAYMTHDS_HEADING'); ?></h1>
	<p><?php echo Text::_('COM_DEBEL_PAYMTHDS_DESC'); ?></p>

	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.addPaymentMethod'); ?>" method="post" class="card card-body mb-4" style="max-width:760px">
		<div class="mb-3">
			<label class="form-label" for="pm-type">
				<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_TYPE'); ?>
			</label>
			<select class="form-select" id="pm-type" name="method_type" required onchange="document.querySelectorAll('[data-method]').forEach(e=>e.hidden=e.dataset.method!==this.value)">
				<option value=""><?php echo Text::_('COM_DEBEL_FORM_OPTION_SELECT'); ?></option>
				<option value="bank"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_TYPE_BANK'); ?></option>
				<option value="mobile_money"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_TYPE_MFS'); ?></option>
				<option value="paypal"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_TYPE_PAYPAL'); ?></option>
			</select>
		</div>
		<div class="mb-3">
			<label class="form-label" for="pm-label">
				<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_LABEL'); ?>
			</label>
			<input class="form-control" id="pm-label" name="label" maxlength="150" placeholder="e.g. My primary account" required />
		</div>
		<div class="mb-3">
			<label class="form-label" for="pm-holder">
				<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_NAME'); ?>
			</label>
			<input class="form-control" id="pm-holder" name="account_holder" maxlength="190" required />
		</div>
		<div data-method="bank" hidden>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_BANK'); ?>
				</label>
				<input class="form-control" name="bank_name" maxlength="120" />
			</div>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_ACN'); ?>
				</label>
				<input class="form-control" name="account_number" maxlength="40" autocomplete="off" />
			</div>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_BRANCH'); ?>
				</label>
				<input class="form-control" name="branch" maxlength="120" />
			</div>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_ROUTING'); ?>
				</label>
				<input class="form-control" name="routing_number" maxlength="40" />
			</div>
		</div>
		<div data-method="mobile_money" hidden>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_PROVIDER'); ?>
				</label>
				<select class="form-select" name="mobile_provider">
					<option value=""><?php echo Text::_('COM_DEBEL_FORM_OPTION_SELECT'); ?></option>
					<option value="tge"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_TGE'); ?></option>
					<option value="grb"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_GRB'); ?></option>
					<option value="bst"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_BST'); ?></option>
					<option value="shp"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_SHP'); ?></option>
					<option value="mae"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_MAE'); ?></option>
					<option value="stl"><?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_PROVIDER_STL'); ?></option>
				</select>
			</div>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_MFS'); ?>
				</label>
				<input class="form-control" name="mobile_number" maxlength="25" autocomplete="off" />
			</div>
		</div>
		<div data-method="paypal" hidden>
			<div class="mb-3">
				<label class="form-label">
					<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_PAYPAL'); ?>
				</label>
				<input class="form-control" type="email" name="paypal_email" maxlength="190" />
			</div>
		</div>
		<div class="mb-3">
			<label class="form-label">
				<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_LABEL_CURRENCY'); ?>
			</label>
			<input class="form-control" name="currency" value="MYR" maxlength="3" pattern="[A-Za-z]{3}" required />
		</div>
		
		<button class="btn btn-primary" type="submit">
			<?php echo Text::_('COM_DEBEL_PAYMTHDS_FORM_SUBMIT'); ?>
		</button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	
	<h2><?php echo Text::_('COM_DEBEL_PAYMTHDS_YOUR_METHODS'); ?></h2>
	
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<th><?php echo Text::_('COM_DEBEL_ADDED'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_METHOD'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_LABEL'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_ACCOUNT_HOLDER'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_ACCOUNT_ENDING'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_CURRENCY'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_STATUS'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_NOTE'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->items as $item): ?>
					<tr>
						<td><?php echo $this->escape((string)$item->created); ?></td>
						<td><?php echo $this->escape(['bank'=>'Local bank','mobile_money'=>'Mobile financial','paypal'=>'PayPal'][$item->method_type] ?? $item->method_type); ?></td>
						<td><?php echo $this->escape((string)$item->label); ?></td>
						<td><?php echo $this->escape((string)$item->account_holder); ?></td>
						<td><?php echo $this->escape('•••• '.(string)$item->account_last4); ?></td>
						<td><?php echo $this->escape((string)$item->currency); ?></td>
						<td><?php echo $this->escape(ucfirst((string)$item->status)); ?></td>
						<td><?php echo $this->escape((string)$item->admin_note); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if (!$this->items): ?>
					<tr>
						<td colspan="8"><?php echo Text::_('COM_DEBEL_PAYMTHDS_NO_METHODS'); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
