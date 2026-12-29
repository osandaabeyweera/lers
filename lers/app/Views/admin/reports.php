<?php
use App\Services\ReportService;
/**
 * @var array $form    from, to, group  @var array $errors
 * @var array $rows    UsageReport::byEquipment() or byRole()  @var array $totals
 * @var array $notCheckedOut
 */
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
$hours   = fn (int|string $seconds): string => number_format($seconds / 3600, 1);
$percent = fn (?int $value): string => $value === null ? '–' : "$value%";
$hasData = $totals['bookings'] > 0;
$tiles   = [
    'Scheduled hours' => $hours($totals['scheduled_seconds']),
    'Actual hours'    => $hours($totals['actual_seconds']),
    'Utilisation'     => $percent(ReportService::utilisation($totals)),
    'No-shows'        => $totals['no_shows'],
    'Not checked out' => $totals['not_checked_out'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 page-title mb-0">Usage reports</h1>
  <?php if ($hasData): ?><a class="btn btn-outline-primary" href="<?= e(url('/admin/reports/csv?' . http_build_query($form))) ?>"><i class="bi bi-download me-1"></i>Export CSV</a><?php endif; ?>
</div>

<form class="card card-body shadow-sm mb-4" method="get" action="<?= url('/admin/reports') ?>" novalidate>
  <div class="row g-3">
    <div class="col-sm-6 col-md-3"><label for="from" class="form-label small fw-semibold">From</label>
      <input type="date" class="form-control<?= $invalid('from') ?>" id="from" name="from" value="<?= e($form['from']) ?>" max="<?= date('Y-m-d') ?>" required><?= $message('from') ?></div>
    <div class="col-sm-6 col-md-3"><label for="to" class="form-label small fw-semibold">To</label>
      <input type="date" class="form-control<?= $invalid('to') ?>" id="to" name="to" value="<?= e($form['to']) ?>" max="<?= date('Y-m-d') ?>" required><?= $message('to') ?></div>
    <div class="col-sm-6 col-md-3"><label for="group" class="form-label small fw-semibold">Group by</label>
      <select class="form-select" id="group" name="group">
        <option value="equipment">Equipment</option><option value="role"<?= $form['group'] === 'role' ? ' selected' : '' ?>>Role</option>
      </select></div>
    <div class="col-sm-6 col-md-3"><label class="form-label small d-none d-sm-block">&nbsp;</label>
      <button class="btn btn-primary w-100" type="submit">Run report</button></div>
  </div>
</form>

<?php if ($errors === [] && !$hasData): ?>
  <p class="text-body-secondary">No reservations in the selected period.</p>
<?php elseif ($errors === []): ?>
  <div class="row g-3 mb-4">
    <?php foreach ($tiles as $label => $value): ?>
      <div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><?= $label ?></div><div class="stat-value"><?= $value ?></div></div></div></div>
    <?php endforeach; ?>
  </div>

  <div class="card shadow-sm mb-2">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="report">
        <thead><tr><th><?= $form['group'] === 'role' ? 'Role' : 'Equipment' ?></th><th class="text-end">Bookings</th><th class="text-end">Scheduled hours</th><th class="text-end">Actual hours</th><th style="width:22%">Utilisation</th><th class="text-end">No-shows</th><th class="text-end">Not checked out</th></tr></thead>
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
              <td class="text-end"><?= (int) $row['not_checked_out'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <p class="small text-body-secondary mb-4">Utilisation is actual hours ÷ scheduled hours. Actual hours are counted once the user has checked out.</p>

  <?php if ($notCheckedOut !== []): ?>
    <h2 class="h5 page-title">Not checked out</h2>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0" id="notCheckedOut">
          <thead><tr><th>Equipment</th><th>User</th><th>Booked time</th><th>Checked in</th></tr></thead>
          <tbody>
            <?php foreach ($notCheckedOut as $s): ?>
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
