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
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\HTML\HTMLHelper;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

$item = $this->item;
if (!$item && (int) Factory::getApplication()->input->getInt('id') === 0)
{
	$item = (object) array_fill_keys(array_keys($this->page['fields']), ''); $item->id = 0;
}
if (!$item)
{
	echo '<div class="alert alert-warning">'.Text::_('COM_DEBEL_FINANCIAL_RECORD_NOT_FOUND').'</div>';
	return;
}
?>

<div class="container-fluid">
	<h1>
		<?php echo Text::sprintf('COM_DEBEL_FINANCIAL_DETAILS', $this->escape($this->page['title'])); ?>
	</h1>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.save'); ?>" method="post">
		<input type="hidden" name="page" value="internaltransactions" />
		<input type="hidden" name="id" value="<?php echo (int) $item->id; ?>" />
		
		<div class="row">
			<div class="col-lg-8">
				<?php foreach ($this->page['fields'] as $field => $type) : $value = $item->$field ?? ''; ?>
					<div class="mb-3">
						<label class="form-label" for="field-<?php echo $this->escape($field); ?>">
							<?php echo $this->escape(ucwords(str_replace('_', ' ', $field))); ?>
						</label>
						<?php if ($type === 'textarea') : ?>
							<textarea class="form-control" rows="5" id="field-<?php echo $this->escape($field); ?>" name="jform[<?php echo $this->escape($field); ?>]"><?php echo $this->escape((string) $value); ?>
							</textarea>
						<?php elseif ($type === 'select' && $field === 'enabled') : ?>
							<select class="form-select" id="field-<?php echo $this->escape($field); ?>" name="jform[<?php echo $this->escape($field); ?>]">
								<option value="1" <?php echo (string) $value === '1' ? 'selected' : ''; ?>><?php echo Text::_('JENABLED'); ?></option>
								<option value="0" <?php echo (string) $value === '0' ? 'selected' : ''; ?>><?php echo Text::_('JDISABLED'); ?></option>
							</select>
						<?php elseif ($type === 'select') : ?>
							<select class="form-select" id="field-<?php echo $this->escape($field); ?>" name="jform[<?php echo $this->escape($field); ?>]">
								<?php foreach (FinancialHelper::statusOptions() as $option => $label) : ?>
									<option value="<?php echo $this->escape($option); ?>" <?php echo ((string) $value === $option) ? 'selected' : ''; ?>><?php echo $this->escape($label); ?></option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<input class="form-control" type="<?php echo $type === 'number' ? 'number' : ($type === 'datetime' ? 'datetime-local' : 'text'); ?>" step="<?php echo $type === 'number' ? 'any' : '1'; ?>" id="field-<?php echo $this->escape($field); ?>" name="jform[<?php echo $this->escape($field); ?>]" value="<?php echo $this->escape((string) $value); ?>" />
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
				
				<button class="btn btn-primary" type="submit">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_SAVE'); ?>
				</button>
				<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_debel&view=internaltransactions'); ?>">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_BACK'); ?>
				</a>
				
			</div>
		</div>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
