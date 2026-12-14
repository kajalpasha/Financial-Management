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

$groups = [];
foreach ($this->items as $row) $groups[$row->setting_group][] = $row;
if (!$groups) $groups = ['general' => []];
?>

<div class="container-fluid">
	<h1>
		<?php echo Text::_('COM_DEBEL_FINANCIAL_SETTINGS'); ?>
	</h1>
	
	<form action="<?php echo Route::_('index.php?option=com_debel&task=financial.saveSettings'); ?>" method="post">
		<?php $activeGroup = (string) array_key_first($groups); ?>
		<?php echo HTMLHelper::_('uitab.startTabSet', 'financialSettingsTabs', ['active' => $activeGroup]); ?>
			<?php foreach ($groups as $group => $rows) : ?>
				<?php echo HTMLHelper::_('uitab.addTab', 'financialSettingsTabs', (string) $group, $this->escape(ucwords(str_replace('_', ' ', $group)))); ?>
					<?php foreach ($rows as $row) : ?>
						<div class="mb-3 row">
							<label class="col-md-3 col-form-label" for="setting-<?php echo (int) $row->id; ?>">
								<?php echo $this->escape(ucwords(str_replace('_', ' ', $row->setting_key))); ?>
							</label>
							<div class="col-md-7">
								<?php if ($row->value_type === 'boolean') : ?>
									<select class="form-select" id="setting-<?php echo (int) $row->id; ?>" name="settings[<?php echo $this->escape($row->setting_key); ?>]">
										<option value="1" <?php echo $row->setting_value == '1' ? 'selected' : ''; ?>><?php echo Text::_('JYES'); ?></option>
										<option value="0" <?php echo $row->setting_value == '0' ? 'selected' : ''; ?>><?php echo Text::_('JNO'); ?></option>
									</select>
								<?php else : ?>
									<input class="form-control" id="setting-<?php echo (int) $row->id; ?>" name="settings[<?php echo $this->escape($row->setting_key); ?>]" value="<?php echo $this->escape((string) $row->setting_value); ?>" type="<?php echo $row->value_type === 'integer' || $row->value_type === 'decimal' ? 'number' : 'text'; ?>" <?php echo $row->value_type === 'decimal' ? 'step="0.01"' : ''; ?> />
								<?php endif; ?>
								<small class="form-text text-muted">
									<?php echo Text::_('COM_DEBEL_FINANCIAL_FIN_SETTINGS_KEY') . ' ' . $this->escape($row->setting_key); ?>
								</small>
							</div>
						</div>
					<?php endforeach; ?>
					<?php if (!$rows) : ?>
						<p><?php echo Text::_('COM_DEBEL_FINANCIAL_FIN_SETTINGS_NO_ITEM'); ?></p>
					<?php endif; ?>
				<?php echo HTMLHelper::_('uitab.endTab'); ?>
			<?php endforeach; ?>
		<?php echo HTMLHelper::_('uitab.endTabSet'); ?>

		<button class="btn btn-primary mt-3" type="submit">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_FIN_SETTINGS_SAVE'); ?>
		</button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
