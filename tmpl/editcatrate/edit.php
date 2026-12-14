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
?>

<h1>
	<?php echo Text::_('COM_DEBEL_EDITCATRATE_HEADING'); ?>
</h1>
<form action="<?php echo Route::_('index.php?option=com_debel&layout=edit'); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="editcatrate-form" class="form-validate form-horizontal" >
	<div class="main-card mt-5">
	
		<?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', array('active' => 'default')); ?>
			<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'default', Text::_('COM_DEBEL_TAB_EBCATS', true)); ?>
				<div class="row">
					<div class="col-lg-10">
						<fieldset class="catrates">
						
							<?php foreach ($this->catrates as $row): ?>
								<div class="control-group">
									<div class="control-label">
										<label id="jform_catrates_<?php echo $row->id; ?>-lbl" for="jform_catrates_<?php echo $row->id; ?>">
											<?php echo $row->name; ?>
										</label>
									</div>
									<div class="controls has-success">
										<select id="jform_catrates_<?php echo $row->id; ?>" name="jform[catrates][<?php echo $row->id; ?>]" class="form-select valid form-control-success" aria-invalid="false">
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
		if (task == 'editcatrate.cancel') {
			Joomla.submitform(task, document.getElementById('editcatrate-form'));
		}
		else {			
			if (task != 'editcatrate.cancel' && document.formvalidator.isValid(document.getElementById('editcatrate-form'))) {
				
				Joomla.submitform(task, document.getElementById('editcatrate-form'));
			}
			else {
				alert('<?php echo $this->escape(Text::_('JGLOBAL_VALIDATION_FORM_FAILED')); ?>');
			}
		}
	}
</script>
