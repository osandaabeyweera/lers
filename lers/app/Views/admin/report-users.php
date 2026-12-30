<?php
/**
 * User report (FR-57): one line per Lab User. The name opens everything that user borrowed.
 *
 * @var array $form  @var array $errors  @var array $users  rows of UsageReport::byUser()
 */
use App\Services\ReportService;

[$path, $heading, $canExport, $select] = ['/admin/reports/users', 'User report', $users !== [], null];
require __DIR__ . '/report-form.php';
$period = http_build_query(['from' => $form['from'], 'to' => $form['to']]);
$flag   = fn (int|string $n): string => (int) $n > 0 ? '<span class="fw-semibold text-danger">' . (int) $n . '</span>' : '0';
?>
<?php if ($errors === [] && $users === []): ?>
  <p class="text-body-secondary">There are no Researchers or Students.</p>
<?php elseif ($errors === []): ?>
  <div class="card shadow-sm mb-2">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="userReport">
        <thead><tr><th>User</th><th>Role</th><th class="text-end">Times borrowed</th><th class="text-end">Per week</th><th class="text-end">Hours used</th><th class="text-end">Overdue</th><th class="text-end">Damages</th><th class="text-end">No-shows</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><a href="<?= e(url("/admin/reports/users/{$u['user_id']}?$period")) ?>"><?= e($u['full_name']) ?></a> <div class="small text-body-secondary"><?= e($u['email']) ?></div></td>
              <td><?= e(ucfirst(strtolower($u['role_name']))) ?></td>
              <td class="text-end"><?= (int) $u['borrowed'] ?></td>
              <td class="text-end"><?= number_format(ReportService::perWeek((int) $u['borrowed'], $form['from'], $form['to']), 1) ?></td>
              <td class="text-end"><?= number_format($u['actual_seconds'] / 3600, 1) ?></td>
              <td class="text-end"><?= $flag($u['overdue']) ?></td>
              <td class="text-end"><?= $flag($u['damages']) ?></td>
              <td class="text-end"><?= $flag($u['no_shows']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <p class="small text-body-secondary">Overdue means back (or still out) more than <?= RETURN_GRACE_MINUTES ?> minutes after the booking ended. A damage is counted when equipment came back damaged or not working, and worse than it was collected.</p>
<?php endif; ?>
