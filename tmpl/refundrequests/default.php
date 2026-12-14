<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use \Joomla\CMS\Language\Text;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\HTML\HTMLHelper;
?>

<div class="container-fluid">
	<h1><?php echo Text::_('COM_DEBEL_FINANCIAL_REFUND_REQUEST_HEADING'); ?></h1>
	<p><?php echo Text::_('COM_DEBEL_FINANCIAL_REFUND_REQUEST_DESC'); ?></p>

	<div class="mb-3 d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=refundrequests&format=csv'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_CSV'); ?>
		</a>
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=refundrequests&format=pdf'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_PDF'); ?>
		</a>
	</div>
	
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<th><?php echo Text::_('JGLOBAL_FIELD_ID_LABEL'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_USER'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_PURCHASE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_AMOUNT'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_REASON'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_STATUS'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_NOTE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_ACTION'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach($this->items as $r): ?>
					<tr>
						<td><?php echo (int)$r->id; ?></td>
						<td><?php echo $this->escape($r->user_name.' (#'.$r->user_id.')'); ?></td>
						<td><?php echo $this->escape($r->purchase_reference.' (#'.$r->internal_transaction_id.')'); ?></td>
						<td><?php echo number_format((float)$r->amount,2).' '.$this->escape($r->currency); ?></td>
						<td><?php echo $this->escape($r->reason); ?></td>
						<td><?php echo $this->escape(ucfirst($r->status)); ?></td>
						<td><?php echo $this->escape((string)$r->admin_note); ?></td>
						<td>
							<?php if(in_array($r->status,['pending','in_review'],true)): ?>
								<form method="post" action="<?php echo Route::_('index.php?option=com_debel&task=financial.reviewRefund'); ?>" class="mb-2">
									<input type="hidden" name="id" value="<?php echo (int)$r->id; ?>" />
									<input type="text" name="admin_note" class="form-control form-control-sm mb-1" placeholder="Administrator note" />
									<button class="btn btn-sm btn-success" name="decision" value="approved">
										<?php echo Text::_('COM_DEBEL_FINANCIAL_APPROVE'); ?>
									</button>
									<button class="btn btn-sm btn-danger" name="decision" value="rejected">
										<?php echo Text::_('COM_DEBEL_FINANCIAL_REJECT'); ?>
									</button>
									<?php echo HTMLHelper::_('form.token'); ?>
								</form>
							<?php elseif($r->status==='approved'): ?>
								<form method="post" action="<?php echo Route::_('index.php?option=com_debel&task=financial.processRefund'); ?>" onsubmit="return confirm('Credit this refund to the user wallet?');">
									<input type="hidden" name="id" value="<?php echo (int)$r->id; ?>" />
									<button class="btn btn-sm btn-primary">
										<?php echo Text::_('COM_DEBEL_FINANCIAL_REFUND_REQUEST_PROCESS'); ?>
									</button>
									<?php echo HTMLHelper::_('form.token'); ?>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				
				<?php if(!$this->items): ?>
					<tr>
						<td colspan="8">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_REFUND_REQUEST_NO_RECORD'); ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
