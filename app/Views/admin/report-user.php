<?php
/**
 * What one user borrowed (FR-57).
 *
 * @var array $user  @var array $form  @var array $errors  @var array $rows  UsageReport::ofUser()
 */
[$path, $heading, $canExport, $select] = ["/admin/reports/users/{$user['user_id']}", "User report: {$user['full_name']}", $rows !== [], null];
require __DIR__ . '/report-form.php';
$time = fn (string $t, array $r): string => e(substr($t, 0, 10) === substr($r['start_time'], 0, 10) ? substr($t, 11, 5) : date('j M H:i', strtotime($t)));
$note = fn (?string $text): string => $text ? '<div class="small text-body-secondary">' . e($text) . '</div>' : '';
?>
<p><a href="<?= e(url('/admin/reports/users?' . http_build_query(['from' => $form['from'], 'to' => $form['to']]))) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All users</a></p>
<?php if ($errors === [] && $rows === []): ?>
  <p class="text-body-secondary">This user borrowed nothing in the selected period.</p>
<?php elseif ($errors === []): ?>
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="borrowed">
        <thead><tr><th>Equipment</th><th>Booked time</th><th>Status</th><th>Collected</th><th>Returned</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['equipment_name'] . ' ' . $r['asset_tag']) ?></td>
              <td><?= e(date('D j M Y', strtotime($r['start_time']))) ?>, <?= e(substr($r['start_time'], 11, 5)) ?> – <?= e(substr($r['end_time'], 11, 5)) ?></td>
              <td><?= reservation_badge($r['status']) ?>
                <?= $r['overdue'] ? '<span class="status status-no-show">overdue</span>' : '' ?>
                <?= $r['damaged'] ? '<span class="status status-no-show">damage</span>' : '' ?></td>
              <td><?= $r['check_in_at'] === null ? '–' : $time($r['check_in_at'], $r) . ' · ' . condition_text($r['condition_out']) . $note($r['note_out']) ?></td>
              <td><?= $r['check_out_at'] === null ? '–' : $time($r['check_out_at'], $r) . ' · ' . condition_text($r['condition_in']) . $note($r['note_in']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
