<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Agencypanel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2023 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
\defined('_JEXEC') or die;

use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Uri\Uri;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Language\Text;
use \Joomla\CMS\Layout\LayoutHelper;

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');

$sources = $this->sources;
?>

<h1>
	<?php echo Text::_('COM_DEBEL_EDITCONFIG_HEADING'); ?>
</h1>
<form action="<?php echo Route::_('index.php?option=com_debel&layout=edit'); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="editconfig-form" class="form-validate form-horizontal" >
	<div class="main-card mt-5">
	
		<?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', array('active' => 'general')); ?>
			<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'general', Text::_('COM_DEBEL_TAB_GENERAL', true)); ?>
				<div class="row">
					<div class="col-lg-10">
						<fieldset class="adminform">
							<?php echo $this->form->renderFieldset('general'); ?>							
						</fieldset>
					</div>
				</div>
			<?php echo HTMLHelper::_('uitab.endTab'); ?>
			
			<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'defaults', Text::_('COM_DEBEL_TAB_PROFITS', true)); ?>
				<div class="row">
					<div class="col-lg-10">
						<fieldset class="partform">
						
							<?php foreach ($this->configs as $row): ?>
								<div class="control-group">
									<div class="control-label">
										<label id="jform_source_<?php echo $row->id; ?>-lbl" for="jform_source_<?php echo $row->id; ?>">
											<?php echo $sources[$row->source]; ?>
										</label>
									</div>
									<div class="controls has-success">
										<select id="jform_source_<?php echo $row->id; ?>" name="jform[source_<?php echo $row->id; ?>]" class="form-select valid form-control-success" aria-invalid="false">
											<?php for ($i = 5; $i <= 50; $i+=5): ?>
												<?php $selected = $row->profit == $i ? 'selected="selected"' : ''; ?>
												<option value="<?php echo $i; ?>" <?php echo $selected; ?>><?php echo $i; ?></option>
											<?php endfor; ?>
										</select>
									</div>
								</div>
							<?php endforeach; ?>
							
						</fieldset>
					</div>
				</div>
			<?php echo HTMLHelper::_('uitab.endTab'); ?>
		<?php echo HTMLHelper::_('uitab.endTabSet'); ?>
		
		<input type="hidden" name="task" value=""/>
		<?php echo HTMLHelper::_('form.token'); ?>
		
	</div>
</form>

<script>
	js = jQuery.noConflict();

	Joomla.submitbutton = function (task) {
		if (task == 'editconfig.cancel') {
			Joomla.submitform(task, document.getElementById('editconfig-form'));
		}
		else {			
			if (task != 'editconfig.cancel' && document.formvalidator.isValid(document.getElementById('editconfig-form'))) {
				
				Joomla.submitform(task, document.getElementById('editconfig-form'));
			}
			else {
				alert('<?php echo $this->escape(Text::_('JGLOBAL_VALIDATION_FORM_FAILED')); ?>');
			}
		}
	}
</script>
