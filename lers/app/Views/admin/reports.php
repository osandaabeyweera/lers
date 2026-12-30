<?php
use App\Services\ReportService;
use App\Services\TimeUse;
/**
 * @var array $form    from, to, group  @var array $errors
 * @var array $rows     bookings, scheduled and actual seconds, no-shows and overdue per line  @var array $totals
 * @var array $timeUse  the same lines with TimeUse::PARTS, empty by role
 * @var array $overdueNow
 */
$hours   = fn (int|string $seconds): string => number_format($seconds / 3600, 1);
$percent = fn (?int $value): string => $value === null ? '–' : "$value%";
$hasData = $totals['bookings'] > 0;
$tiles   = [
    'Scheduled hours' => $hours($totals['scheduled_seconds']),
    'Actual hours'    => $hours($totals['actual_seconds']),
    'Utilisation'     => $percent(ReportService::utilisation($totals)),
    'No-shows'        => $totals['no_shows'],
    'Overdue'         => $totals['overdue'],
];
$labels  = ['equipment' => 'Equipment', 'role' => 'Role', 'week' => 'Week', 'month' => 'Month'];
$inLab   = array_filter($timeUse, fn (array $t): bool => $t['lab'] > 0) !== [];
[$path, $heading, $canExport, $select] = ['/admin/reports', 'Comparison report', $hasData || $inLab, ['group', 'Compare by', $labels]];
require __DIR__ . '/report-form.php';
?>
<?php if ($errors === [] && !$hasData): ?>
  <p class="text-body-secondary">No reservations in the selected period.</p>
<?php elseif ($errors === []): ?>
  <div class="row g-3 mb-4">
    <?php foreach ($tiles as $label => $value): ?>
      <div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><?= $label ?></div><div class="stat-value"><?= $value ?></div></div></div></div>
    <?php endforeach; ?>
  </div>

  <h2 class="h5 page-title">Booked against actual hours</h2>
  <div class="card shadow-sm mb-2">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="report">
        <thead><tr><th><?= $labels[$form['group']] ?></th><th class="text-end">Bookings</th><th class="text-end">Scheduled hours</th><th class="text-end">Actual hours</th><th style="width:22%">Utilisation</th><th class="text-end">No-shows</th><th class="text-end">Overdue</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php $used = ReportService::utilisation($row); ?>
            <tr>
              <td><?= e($row['label']) ?></td>
              <td class="text-end"><?= (int) $row['bookings'] ?></td>
              <td class="text-end"><?= $hours($row['scheduled_seconds']) ?></td>
              <td class="text-end"><?= $hours($row['actual_seconds']) ?></td>
              <td><div class="d-flex align-items-center gap-2">
                <?php if ($used !== null): ?><div class="progress flex-grow-1" style="height:8px" aria-hidden="true"><div class="progress-bar" style="width:<?= min(100, $used) ?>%;background:var(--lers-teal)"></div></div><?php endif; ?>
                <span class="small fw-semibold"><?= $percent($used) ?></span></div></td>
              <td class="text-end"><?= (int) $row['no_shows'] ?></td>
              <td class="text-end"><?= (int) $row['overdue'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <p class="small text-body-secondary mb-4">Utilisation is actual hours ÷ scheduled hours. Actual hours are counted once the return is recorded, also outside lab hours. Overdue means back (or still out) more than <?= RETURN_GRACE_MINUTES ?> minutes after the booking ended.</p>

  <?php if ($overdueNow !== []): ?>
    <h2 class="h5 page-title">Overdue now</h2>
    <div class="card shadow-sm mb-4">
      <div class="table-responsive">
        <table class="table align-middle mb-0" id="overdueNow">
          <thead><tr><th>Equipment</th><th>User</th><th>Booked time</th><th>Collected</th></tr></thead>
          <tbody>
            <?php foreach ($overdueNow as $s): ?>
              <tr>
                <td><?= e($s['equipment_name'] . ' ' . $s['asset_tag']) ?></td>
                <td><?= e($s['full_name']) ?> <div class="small text-body-secondary"><?= e($s['email']) ?></div></td>
                <td><?= e(date('D j M Y H:i', strtotime($s['start_time']))) ?> – <?= e(substr($s['end_time'], 11, 5)) ?></td>
                <td><?= e(substr($s['check_in_at'], 11, 5)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($inLab): ?>
  <?php $total = TimeUse::sum($timeUse); ?>
  <h2 class="h5 page-title">In use against out of use</h2>
  <div class="card shadow-sm mb-2">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="timeUse">
        <thead><tr><th><?= $labels[$form['group']] ?></th><th class="text-end">In use (h)</th><th class="text-end">Out of use (h)</th><th class="text-end">Planned maintenance (h)</th><th class="text-end">Broken (h)</th><th class="text-end">Idle (h)</th><?= $total['not_recorded'] > 0 ? '<th class="text-end">Not recorded (h)</th>' : '' ?></tr></thead>
        <?php foreach (['tbody' => $timeUse, 'tfoot' => [['label' => 'Total'] + $total]] as $part => $lines): ?>
          <<?= $part ?>>
            <?php foreach ($lines as $t): ?>
              <tr<?= $part === 'tfoot' ? ' class="fw-semibold"' : '' ?>>
                <td><?= e($t['label']) ?></td>
                <?php foreach ([$t['in_use'], TimeUse::outOfUse($t), $t['planned'], $t['broken'], $t['idle'], ...($total['not_recorded'] > 0 ? [$t['not_recorded']] : [])] as $seconds): ?><td class="text-end"><?= $hours($seconds) ?></td><?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </<?= $part ?>>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <p class="small text-body-secondary mb-4">Measured in lab hours (<?= LAB_OPEN ?>–<?= LAB_CLOSE ?>, every day). Idle means available but not in use.
    <?php if ($total['no_reason'] > 0): ?>Out of use includes maintenance without a recorded reason.<?php endif; ?>
    <?php if ($total['not_recorded'] > 0): ?>Not recorded: LERS did not keep the history of maintenance yet.<?php endif; ?></p>
<?php endif; ?>
