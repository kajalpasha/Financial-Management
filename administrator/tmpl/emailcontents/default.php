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
use \Joomla\CMS\Factory;
use \Joomla\CMS\HTML\HTMLHelper;
?>

<div class="container-fluid">
	<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
		<div>
			<h1>
				<?php echo $this->escape($this->page['title']); ?>
			</h1>
			<p class="text-muted">
				<?php echo Text::_('COM_DEBEL_EMAILCONT_LIST_DESC'); ?>
			</p>
		</div>
		
		<a class="btn btn-success" href="<?php echo Route::_('index.php?option=com_debel&view=emailcontents&layout=edit&id=0'); ?>">
			<?php echo Text::_('COM_DEBEL_EMAILCONT_ADD_TEMPLATE'); ?>
		</a>
	</div>
	
	<form method="get" action="<?php echo Route::_('index.php'); ?>" class="mb-3">
		<input type="hidden" name="option" value="com_debel" />
		<input type="hidden" name="view" value="emailcontents" />
		
		<div class="input-group" style="max-width:520px">
			<input class="form-control" name="filter_search" value="<?php echo $this->escape(Factory::getApplication()->input->getString('filter_search')); ?>" placeholder="<?php echo Text::_('COM_DEBEL_EMAILCONT_SEARCH'); ?>" />
			<button class="btn btn-primary" type="submit">
				<?php echo Text::_('JSEARCH_FILTER'); ?>
			</button>
		</div>
	</form>
	<div class="mb-3 d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=emailcontents&format=csv'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_CSV'); ?>
		</a>
		<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_debel&task=financial.export&page=emailcontents&format=pdf'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_DOWNLOAD_PDF'); ?>
		</a>
	</div>

	
	<div class="table-responsive">
		<table class="table table-striped">
			<thead>
				<tr>
					<?php foreach ($this->page['columns'] as $label) : ?>
						<th><?php echo $this->escape($label); ?></th>
					<?php endforeach; ?>
					<th><?php echo Text::_('COM_DEBEL_FINANCIAL_ACTION'); ?></th>
				</tr>
			</thead>
			
			<tbody>
				<?php foreach ($this->items as $row) : ?>
					<tr>
						<?php foreach ($this->page['columns'] as $field => $label) : ?>
							<td>
								<?php if ($field === 'enabled') : ?>
									<span class="badge <?php echo (int) $row->enabled ? 'bg-success' : 'bg-secondary'; ?>"><?php echo (int) $row->enabled ? 'Enabled' : 'Disabled'; ?></span>
								<?php else : ?>
									<?php echo $this->escape((string) ($row->$field ?? '')); ?>
								<?php endif; ?>
							</td>
						<?php endforeach; ?>
						<td class="d-flex gap-2">
							<a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_debel&view=emailcontents&layout=edit&id=' . (int) $row->id); ?>">
								<?php echo Text::_('JACTION_EDIT'); ?>
							</a>
							
							<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.deleteEmailTemplate'); ?>" method="post" onsubmit="return confirm('Delete this email template?');">
								<input type="hidden" name="id" value="<?php echo (int) $row->id; ?>" />
								<button class="btn btn-sm btn-outline-danger" type="submit">
									<?php echo Text::_('JACTION_DELETE'); ?>
								</button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>

				<?php if (!$this->items) : ?>
					<tr>
						<td colspan="<?php echo count($this->page['columns']) + 1; ?>">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_NO_RECORDS'); ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
