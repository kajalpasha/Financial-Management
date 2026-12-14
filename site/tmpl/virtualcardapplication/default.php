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
?>

<style>
.form-control{max-width:100%;}
</style>

<div class="container com-debel-card-application">
	
	<h1><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_HEADING'); ?></h1>
	<p><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_DESC'); ?></p>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.applyCard'); ?>" method="post" class="card card-body mb-4" style="max-width:680px">
		<div class="mb-3">
			<label class="form-label" for="card-holder">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_FULLNAME'); ?>
			</label>
			<input class="form-control" id="card-holder" name="holder_name" maxlength="190" required />
		</div>
		<div class="mb-3">
			<label class="form-label" for="card-email">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_EMAIL'); ?>
			</label>
			<input class="form-control" id="card-email" name="email" type="email" maxlength="190" value="<?php echo $this->escape(Factory::getApplication()->getIdentity()->email); ?>" required />
		</div>
		<div class="mb-3">
			<label class="form-label" for="card-phone">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_PHONE'); ?>
			</label>
			<input class="form-control" id="card-phone" name="phone" type="tel" maxlength="50" />
		</div>
		<div class="mb-3">
			<label class="form-label" for="card-country">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_COUNTRY'); ?>
			</label>
			<input class="form-control" id="card-country" name="country" maxlength="100" required />
		</div>
		<div class="mb-3">
			<label class="form-label" for="card-currency">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_CURRENCY'); ?>
			</label>
			<select class="form-select" id="card-currency" name="currency">
				<option><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_CURRENCY_MYR'); ?></option>
				<option><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_CURRENCY_USD'); ?></option>
				<option><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_CURRENCY_EUR'); ?></option>
				<option><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_CURRENCY_GBP'); ?></option>
			</select>
		</div>
		<div class="mb-3">
			<label class="form-label" for="card-purpose">
				<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_LABEL_PURPOSE'); ?>
			</label>
			<textarea class="form-control" id="card-purpose" name="purpose" rows="4" maxlength="2000" required></textarea>
		</div>
		<button class="btn btn-primary" type="submit">
			<?php echo Text::_('COM_DEBEL_VIRTUALVARDS_FORM_SUBMIT'); ?>
		</button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	
	<h2><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_YOUR_APPLICATIONS'); ?></h2>
	
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<th><?php echo Text::_('COM_DEBEL_DATE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_REFERENCE'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_CARDHOLDER'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_STATUS'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_NOTE'); ?></th>
				</tr>
			</thead>
			
			<tbody>
				<?php foreach ($this->items as $item): ?>
					<tr>
						<td><?php echo $this->escape((string)$item->created); ?></td>
						<td><?php echo $this->escape((string)$item->application_reference); ?></td>
						<td><?php echo $this->escape((string)$item->holder_name); ?></td>
						<td><?php echo $this->escape(ucfirst($item->status)); ?></td>
						<td><?php echo $this->escape((string)$item->admin_note); ?></td>
					</tr>
				<?php endforeach; ?>
				
				<?php if (!$this->items): ?>
					<tr>
						<td colspan="5"><?php echo Text::_('COM_DEBEL_VIRTUALVARDS_NO_APPLICATIONS'); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

</div>
