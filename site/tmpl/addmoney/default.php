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
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Language\Text;

$user = Factory::getApplication()->getIdentity();
?>
<style>
.form-control{max-width:100%;}
</style>
<div class="com-debel-addmoney container">
	
	<h1><?php echo Text::_('COM_DEBEL_ADDMONEY_HEADING'); ?></h1>
	<p><?php echo Text::_('COM_DEBEL_ADDMONEY_DESC'); ?></p>
	
	<div class="card p-3 mb-4">
		<h3><?php echo Text::_('COM_DEBEL_ADDMONEY_AVAILABLE_BALANCE_MYR'); ?></h3>
		<strong><?php echo number_format((float)($this->balance->available_balance ?? 0),2); ?> MYR</strong>
	</div>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.deposit'); ?>" method="post" class="card card-body mb-4" style="max-width:560px">
		<div class="mb-3">
			<label class="form-label" for="debel-amount">
				<?php echo Text::_('COM_DEBEL_ADDMONEY_FORM_LABEL_AMOUNT'); ?>
			</label>
			<input class="form-control" id="debel-amount" name="amount" type="number" min="1" max="100000" step="0.01" required />
		</div>
		<div class="mb-3">
			<label class="form-label" for="debel-phone">
				<?php echo Text::_('COM_DEBEL_ADDMONEY_FORM_LABEL_PHONE'); ?>
			</label>
			<input class="form-control" id="debel-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" placeholder="e.g. +60123456789" required />
		</div>
		<button class="btn btn-primary" type="submit">
			<?php echo Text::_('COM_DEBEL_ADDMONEY_FORM_SUBMIT'); ?>
		</button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	
	<h2><?php echo Text::_('COM_DEBEL_ADDMONEY_DEPOSIT_HISTORY'); ?></h2>
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<th><?php echo Text::_('COM_DEBEL_DATE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_REFERENCE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_AMOUNT'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_STATUS'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->items as $item): ?>
					<tr>
						<td><?php echo $this->escape((string)$item->created); ?></td>
						<td><?php echo $this->escape((string)$item->reference); ?></td>
						<td><?php echo number_format((float)$item->amount,2).' '.$this->escape($item->currency); ?></td>
						<td><?php echo $this->escape(ucfirst($item->status)); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if (!$this->items): ?>
					<tr>
						<td colspan="4"><?php echo Text::_('COM_DEBEL_ADDMONEY_NO_DEPOSIT'); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
