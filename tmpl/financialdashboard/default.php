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

$d = $this->dashboard;
$money = static function (array $values): string { $parts = [];
foreach ($values as $currency => $amount)
{
	$parts[] = $currency . ' ' . number_format((float) $amount, 2);
	return $parts ? implode(' · ', $parts) : '—'; };
}

$daily = isset($d['daily']) && is_array($d['daily']) ? $d['daily'] : [];
$days = [];
$maxVolume = 1.0;
$maxEmails = 1;

for ($i = 29; $i >= 0; $i--)
{
	$day = date('Y-m-d', strtotime('-' . $i . ' days'));
	$row = isset($daily[$day]) && is_array($daily[$day]) ? $daily[$day] : [];
	$days[$day] = [
		'volume' => isset($row['volume']) && is_numeric($row['volume']) ? (float) $row['volume'] : 0.0,
		'transactions' => isset($row['transactions']) ? (int) $row['transactions'] : 0,
		'emails' => isset($row['emails']) && is_numeric($row['emails']) ? (int) $row['emails'] : 0,
	];
	$maxVolume = max($maxVolume, $days[$day]['volume']);
	$maxEmails = max($maxEmails, $days[$day]['emails']);
}

$width = 760;
$height = 190;
$points = [];
$emailPoints = [];
$idx = 0;
$last = count($days) - 1;

foreach ($days as $day => $row)
{
	$x = $last > 0 ? 20 + ($idx / $last) * ($width - 40) : 20;
	$y = $height - 20 - (($row['volume'] / $maxVolume) * ($height - 40));
	$ey = $height - 20 - (($row['emails'] / $maxEmails) * ($height - 40));
	$points[] = round($x, 1) . ',' . round($y, 1); $emailPoints[] = round($x, 1) . ',' . round($ey, 1); $idx++;
}

$statusColors = ['approved' => '#198754', 'completed' => '#20a36a', 'succeeded' => '#198754', 'pending' => '#d39e00', 'failed' => '#dc3545', 'cancelled' => '#6c757d', 'refunded' => '#0d6efd', 'rejected' => '#b02a37'];
$maxStatus = max(1, ...array_values($d['status_counts'] ?: [1]));
$maxGateway = max(1, ...array_values($d['gateway_counts'] ?: [1]));
?>

<div class="container-fluid debel-financial-dashboard">
	<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
		<div>
			<h1>
				<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_HEADING'); ?>
			</h1>
			<p class="text-muted mb-0">
				<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_DESC'); ?>
			</p>
		</div>
		
		<a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_debel&view=financialsettings'); ?>">
			<?php echo Text::_('COM_DEBEL_FINANCIAL_SETTINGS'); ?>
		</a>
	</div>
	
	<div class="row g-3 mb-4">
		<div class="col-sm-6 col-xl-3">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_SUCCESS_TRAN_VOL'); ?>
					</div>
					<div class="fw-bold fs-5 mt-2">
						<?php echo $this->escape($money(array_map(static fn($v) => $v['volume'], $d['currency_totals']))); ?>
					</div>
					<small class="text-muted">
						<?php echo (int) array_sum(array_map(static fn($v) => $v['count'], $d['currency_totals'])); ?> <?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_SUCCESS_TRAN_NOTE'); ?>
					</small>
				</div>
			</div>
		</div>
		
		<div class="col-sm-6 col-xl-3">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_SUCCESS_RATE_PAYMENT'); ?>
					</div>
					<div class="fw-bold fs-3 mt-2"><?php echo number_format((float) $d['success_rate'], 1); ?>%</div>
					<small class="text-muted">
						<?php echo (int) $d['success_count'] . ' ' . Text::_('COM_DEBEL_FINANCIAL_SUCCESSFUL') . ' ' . (int) $d['failed_count'] . ' ' . Text::_('COM_DEBEL_FINANCIAL_FAILED'); ?>
					</small>
				</div>
			</div>
		</div>
		
		<div class="col-sm-6 col-xl-3">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_REFUNDS'); ?>
					</div>
					<div class="fw-bold fs-5 mt-2"><?php echo $this->escape($money($d['refund_totals'])); ?></div>
					<small class="text-muted">
						<?php echo (int) $d['refund_count'] . ' ' . Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_REFUNDS_RECORD_NOTE'); ?>
					</small>
				</div>
			</div>
		</div>
		
		<div class="col-sm-6 col-xl-3">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_PAYMENT_NOTIF_SENT'); ?>
					</div>
					<div class="fw-bold fs-3 mt-2">
						<?php echo (int) $d['email_total']; ?>
					</div>
					<small class="text-muted">
						<?php echo (int) $d['email_templates'] . ' ' . Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_PAYMENT_NOTIF_NOTE'); ?>
					</small>
				</div>
			</div>
		</div>
	</div>
	
	<div class="row g-3 mb-4">
		<div class="col-md-4">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_ACTIVE_ESCROW'); ?>
					</div>
					<div class="fs-3 fw-bold">
						<?php echo (int) $d['active_escrows']; ?>
					</div>
					<a href="<?php echo Route::_('index.php?option=com_debel&view=escrows'); ?>">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_REVIEW_ESCROW'); ?>
					</a>
				</div>
			</div>
		</div>
		
		<div class="col-md-4">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_DIDIT_IDENTITY'); ?>
					</div>
					<div class="fs-3 fw-bold">
						<?php echo (int) $d['identity']['total']; ?>
					</div>
					<small class="text-muted">
						<?php echo (int) $d['identity']['approved']; ?>
						<?php echo ' ' . Text::_('COM_DEBEL_FINANCIAL_APPROVED') . ' '; ?>
						<?php echo (int) $d['identity']['in_review']; ?>
						<?php echo ' ' . Text::_('COM_DEBEL_FINANCIAL_IN_REVIEW') . ' '; ?>
						<?php echo (int) $d['identity']['declined']; ?>
						<?php echo ' ' . Text::_('COM_DEBEL_FINANCIAL_DECLINED'); ?>
					</small>
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card h-100">
				<div class="card-body">
					<div class="text-muted small">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_PENDING_PAYMENTS'); ?>
					</div>
					<div class="fs-3 fw-bold">
						<?php echo (int) $d['pending_count']; ?>
					</div>
					<small class="text-muted">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_PENDING_PAYMENTS_NOTE'); ?>
					</small>
				</div>
			</div>
		</div>
	</div>
	
	<div class="row g-3 mb-4">
		<div class="col-xl-8">
			<div class="card h-100">
				<div class="card-header fw-semibold">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_30D_TRAN'); ?>
				</div>
				<div class="card-body">
					<svg viewBox="0 0 760 190" role="img" aria-label="30 day transaction volume and email notification trend" style="width:100%;height:auto"><line x1="20" y1="170" x2="740" y2="170" stroke="currentColor" opacity=".2"/><polyline fill="none" stroke="#0d6efd" stroke-width="3" points="<?php echo implode(' ', $points); ?>"/><polyline fill="none" stroke="#198754" stroke-width="3" stroke-dasharray="6 4" points="<?php echo implode(' ', $emailPoints); ?>"/></svg>
					<div class="d-flex gap-4 small">
						<span>
							<span style="display:inline-block;width:18px;height:3px;background:#0d6efd;vertical-align:middle"></span> <?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_30D_STA'); ?> (<?php echo $this->escape($d['default_currency']); ?>)
						</span>
						<span>
							<span style="display:inline-block;width:18px;border-top:3px dashed #198754;vertical-align:middle"></span> <?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_30D_NS'); ?>
						</span>
					</div>
					<small class="text-muted d-block mt-2">
						<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_30D_TRAN_NOTE'); ?>
					</small>
				</div>
			</div>
		</div>
		
		<div class="col-xl-4">
			<div class="card h-100">
				<div class="card-header fw-semibold">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_GATE_DISTR'); ?>
				</div>
				<div class="card-body">
					<?php if (!$d['gateway_counts']) : ?>
						<p class="text-muted">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_GATE_NO_TRAN'); ?>
						</p>
					<?php else : ?>
						<?php foreach ($d['gateway_counts'] as $gateway => $count) : ?>
							<div class="mb-3">
								<div class="d-flex justify-content-between">
									<span><?php echo $this->escape($gateway); ?></span>
									<strong><?php echo (int) $count; ?></strong>
								</div>
								<div class="progress" role="progressbar" aria-valuenow="<?php echo (int) $count; ?>" aria-valuemin="0" aria-valuemax="<?php echo $maxGateway; ?>">
									<div class="progress-bar" style="width:<?php echo round($count / $maxGateway * 100, 1); ?>%"></div>
								</div>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	
	<div class="row g-3">
		<div class="col-lg-6">
			<div class="card h-100">
				<div class="card-header fw-semibold">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_TRAN_STATUS'); ?>
				</div>
				<div class="card-body">
					<?php if (!$d['status_counts']) : ?>
						<p class="text-muted">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_NO_TRANS'); ?>
						</p>
					<?php else : ?>
						<?php foreach ($d['status_counts'] as $status => $count) : ?>
							<?php $color = $statusColors[$status] ?? '#6f42c1'; ?>
							<div class="mb-3">
								<div class="d-flex justify-content-between">
									<span class="text-capitalize">
										<?php echo $this->escape(str_replace('_', ' ', $status)); ?>
									</span>
									<strong><?php echo (int) $count; ?></strong>
								</div>
								<div class="progress">
									<div class="progress-bar" style="background:<?php echo $color; ?>;width:<?php echo round($count / $maxStatus * 100, 1); ?>%"></div>
								</div>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-lg-6">
			<div class="card h-100">
				<div class="card-header fw-semibold">
					<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_SUCCESS_TRANS_VOL'); ?>
				</div>
				<div class="card-body">
					<?php if (!$d['currency_totals']) : ?>
						<p class="text-muted">
							<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_SUCCESS_NO_TRAN'); ?>
						</p>
					<?php else : ?>
						<div class="table-responsive">
							<table class="table table-sm">
								<thead>
									<tr>
										<th><?php echo Text::_('COM_DEBEL_FINANCIAL_CURRENCY'); ?></th>
										<th class="text-end"><?php echo Text::_('COM_DEBEL_FINANCIAL_VOLUME'); ?></th>
										<th class="text-end"><?php echo Text::_('COM_DEBEL_FINANCIAL_COUNT'); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($d['currency_totals'] as $currency => $row) : ?>
										<tr>
											<td><?php echo $this->escape($currency); ?></td>
											<td class="text-end"><?php echo number_format((float) $row['volume'], 2); ?></td>
											<td class="text-end"><?php echo (int) $row['count']; ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	
	<div class="alert alert-info mt-4 mb-0">
		<?php echo Text::_('COM_DEBEL_FINANCIAL_DASHBOARD_FOOT_NOTE'); ?>
	</div>
</div>
