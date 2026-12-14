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
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Factory;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

$item = $this->item;
if (!$item && (int) Factory::getApplication()->input->getInt('id') === 0)
{
	$item = (object) ['id' => 0, 'event' => '', 'subject' => '', 'body' => '', 'enabled' => 1];
}
if (!$item)
{
	echo '<div class="alert alert-warning">'.Text::_('COM_DEBEL_FINANCIAL_RECORD_NOT_FOUND').'</div>';
	return;
}

$examples = ['payment.pending', 'payment.succeeded', 'payment.failed', 'payment.refunded', 'refund.succeeded', 'withdrawal.requested', 'withdrawal.approved', 'withdrawal.rejected', 'escrow.created', 'escrow.approved', 'escrow.released', 'escrow.disputed', 'identity.verification.started', 'identity.verification.completed', 'identity.verification.approved', 'identity.verification.declined', 'recurring.payment.succeeded', 'recurring.payment.failed', 'card.application.approved', 'card.application.rejected'];
?>

<div class="container-fluid">
	<h1>
		<?php echo Text::sprintf('COM_DEBEL_FINANCIAL_DETAILS', 'Email template'); ?>
	</h1>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.save'); ?>" method="post">
		<input type="hidden" name="page" value="emailcontents" />
		<input type="hidden" name="id" value="<?php echo (int) $item->id; ?>" />
		
		<div class="row g-4">
			<div class="col-xl-8">
				<div class="mb-3">
					<label class="form-label" for="email-event">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_LABEL_EVENT_KEY'); ?>
					</label>
					<input class="form-control" required maxlength="80" pattern="[a-zA-Z0-9._-]+" id="email-event" name="jform[event]" value="<?php echo $this->escape((string) $item->event); ?>" placeholder="payment.succeeded" />
					<div class="form-text">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_NOTE_EVENT_KEY'); ?>
					</div>
				</div>
				<div class="mb-3">
					<label class="form-label" for="email-subject">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_LABEL_SUBJECT'); ?>
					</label>
					<input class="form-control" required maxlength="255" id="email-subject" name="jform[subject]" value="<?php echo $this->escape((string) $item->subject); ?>" placeholder="Payment received: {{order_number}}" />
				</div>
				<div class="mb-3">
					<label class="form-label" for="email-body">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_LABEL_BODY'); ?>
					</label>
					<textarea class="form-control" rows="16" id="email-body" name="jform[body]" required>
						<?php echo $this->escape((string) $item->body); ?>
					</textarea>
					<div class="form-text">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_NOTE_BODY'); ?>
					</div>
				</div>
				<div class="mb-3">
					<label class="form-label" for="email-enabled">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_LABEL_TEMPLATE_STATUS'); ?>
					</label>
					<select class="form-select" id="email-enabled" name="jform[enabled]">
						<option value="1" <?php echo (int) $item->enabled === 1 ? 'selected' : ''; ?>><?php echo Text::_('JENABLED'); ?></option>
						<option value="0" <?php echo (int) $item->enabled === 0 ? 'selected' : ''; ?>><?php echo Text::_('JDISABLED'); ?></option>
					</select>
				</div>
				<button class="btn btn-primary" type="submit">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_SAVE'); ?>
				</button>
				<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_debel&view=emailcontents'); ?>">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_BACK'); ?>
				</a>
			</div>
			
			<div class="col-xl-4">
				<div class="card">
					<div class="card-header fw-semibold">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_SUGGEST_HEADING'); ?>
					</div>
					<div class="card-body">
						<p class="small text-muted">
							<?php echo Text::_('COM_DEBEL_EMAILCONT_SUGGEST_NOTE'); ?>
						</p>
						<div class="d-flex flex-wrap gap-2">
							<?php foreach ($examples as $example) : ?>
								<button class="btn btn-sm btn-outline-secondary" type="button" onclick="document.getElementById('email-event').value='<?php echo $this->escape($example); ?>'">
									<?php echo $this->escape($example); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			
				<div class="card mt-3">
					<div class="card-header fw-semibold">
						<?php echo Text::_('COM_DEBEL_EMAILCONT_DYN_HOLDER'); ?>
					</div>
					<div class="card-body">
						<div class="small" style="max-height:460px;overflow:auto">
							<?php foreach (FinancialHelper::emailPlaceholders() as $name => $description) : ?>
								<div class="mb-2">
									<code>{{<?php echo $this->escape($name); ?>}}</code>
									<div class="text-muted"><?php echo $this->escape($description); ?></div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
