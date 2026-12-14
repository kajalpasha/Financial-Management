<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use \Joomla\CMS\Router\Route;
use \Joomla\CMS\HTML\HTMLHelper;
?>

<div class="container com-debel-refund-request">
	
	<h1><?php echo Text::_('COM_DEBEL_REFUNDS_HEADING'); ?></h1>
	<p><?php echo Text::_('COM_DEBEL_REFUNDS_DESC'); ?></p>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.requestRefund'); ?>" method="post" class="card card-body mb-4" style="max-width:720px">
		<div class="mb-3">
			<label class="form-label" for="refund-transaction">
				<?php echo Text::_('COM_DEBEL_REFUNDS_FORM_LABEL_ELIGIBLE_PURCHASE'); ?>
			</label>
			<select class="form-select" id="refund-transaction" name="transaction_id" required>
				<option value=""><?php echo Text::_('COM_DEBEL_REFUNDS_FORM_SELECT_PURCHASE'); ?></option>
				<?php foreach (($this->eligible ?? []) as $purchase): ?>
					<option value="<?php echo (int)$purchase->id; ?>"><?php echo $this->escape('#'.$purchase->id.' · '.$purchase->reference.' · '.number_format((float)$purchase->amount,2).' '.$purchase->currency.' · '.$purchase->description); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if (empty($this->eligible)): ?>
				<small class="form-text">
					<?php echo Text::_('COM_DEBEL_REFUNDS_FORM_SELECT_NO_EP'); ?>
				</small>
			<?php endif; ?>
		</div>
		<div class="mb-3">
			<label class="form-label" for="refund-reason">
				<?php echo Text::_('COM_DEBEL_REFUNDS_FORM_LABEL_REASON'); ?>
			</label>
			<textarea class="form-control" id="refund-reason" name="reason" rows="5" minlength="10" maxlength="4000" required></textarea>
		</div>
		<button class="btn btn-primary" type="submit" <?php echo empty($this->eligible) ? 'disabled' : ''; ?>>
			<?php echo Text::_('COM_DEBEL_REFUNDS_FORM_SUBMIT'); ?>
		</button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	
	<h2><?php echo Text::_('COM_DEBEL_REFUNDS_YOUR_REFUNDS'); ?></h2>
	
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<th><?php echo Text::_('COM_DEBEL_DATE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_PURCHASE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_AMOUNT'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_REASON'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_STATUS'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_NOTE'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->items as $item): ?>
					<tr>
						<td><?php echo $this->escape((string)$item->created); ?></td>
						<td><?php echo $this->escape((string)$item->purchase_reference); ?></td>
						<td><?php echo number_format((float)$item->amount,2).' '.$this->escape($item->currency); ?></td>
						<td><?php echo $this->escape((string)$item->reason); ?></td>
						<td><?php echo $this->escape(ucfirst($item->status)); ?></td>
						<td><?php echo $this->escape((string)$item->admin_note); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if (!$this->items): ?>
					<tr>
						<td colspan="6"><?php echo Text::_('COM_DEBEL_REFUNDS_NO_REFUNDS'); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
