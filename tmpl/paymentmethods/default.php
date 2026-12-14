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
?>

<div class="container-fluid">
	<h1>
		<?php echo $this->escape($this->page['title']); ?>
	</h1>

	<?php if ('paymentmethods' === 'financialdashboard') : ?>
		<p>
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_INTRO'); ?>
		</p>

		<div class="alert alert-info">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_PAYMENT_METHODS_LIST_DESC'); ?>
		</div>
	<?php endif; ?>

	<form method="get" action="<?php echo Route::_('index.php'); ?>" class="mb-3">
		<input type="hidden" name="option" value="com_debel"/>
		<input type="hidden" name="view" value="paymentmethods"/>
		
		<div class="input-group" style="max-width:520px">
			<input class="form-control" name="filter_search" value="<?php echo $this->escape(Factory::getApplication()->input->getString('filter_search')); ?>" placeholder="<?php echo Text::_('COM_DEBEL_FINANCIAL_SEARCH'); ?>"/>
			<button class="btn btn-primary" type="submit">
				<?php echo Text::_('JSEARCH_FILTER'); ?>
			</button>
		</div>
	</form>
	<div class="mb-3 d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=paymentmethods&format=csv'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_CSV'); ?>
		</a>
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=paymentmethods&format=pdf'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_PDF'); ?>
		</a>
	</div>

	<p>
		<a class="btn btn-success" href="<?php echo Route::_('index.php?option=com_debel&view=paymentmethods&layout=edit&id=0'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_ADD_NEW'); ?>
		</a>
	</p>
<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<?php foreach ($this->page['columns'] as $label) : ?>
						<th><?php echo $this->escape($label); ?></th>
					<?php endforeach; ?>
					
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_ACCOUNT_DETAILS'); ?></th>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_ACTION'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->items as $row) : ?>
					<tr>
						<?php foreach ($this->page['columns'] as $field => $label) : ?>
							<td><?php echo $this->escape((string) ($row->$field ?? '')); ?></td>
						<?php endforeach; ?>
				
						<td><?php foreach (($row->account_details ?? []) as $detailKey => $detailValue) : ?>
							<div><strong><?php echo $this->escape(ucwords(str_replace('_', ' ', $detailKey))); ?>:</strong> <?php echo $this->escape((string) $detailValue); ?></div>
						<?php endforeach; ?></td>
						<td>
							<a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_debel&view=paymentmethods&layout=edit&id=' . (int) $row->id); ?>">
								<?php echo Text::_('COM_DEBEL_FINANCIAL_OPEN'); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
				
				<?php if (!$this->items) : ?>
					<tr>
						<td colspan="<?php echo count($this->page['columns']) + 2; ?>">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_NO_RECORDS'); ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
