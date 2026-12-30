<?php
/**
 * Equipment report (FR-56): how often and how long each item was used, grouped by category.
 *
 * @var array $form  @var array $errors  @var array $categories  id => name
 * @var array $items  rows of UsageReport::equipment() with their lab hours in 'time' (TimeUse::PARTS)
 */
use App\Services\ReportService;
use App\Services\TimeUse;

[$path, $heading, $canExport, $select] = ['/admin/reports/equipment', 'Equipment report', $items !== [], ['category', 'Category', [0 => 'All categories'] + $categories]];
require __DIR__ . '/report-form.php';

$hours  = fn (int $seconds): string => number_format($seconds / 3600, 1);
$total  = TimeUse::sum(array_column($items, 'time'));
$share  = fn (int $seconds, int $lab): string => $lab > 0 ? '<div class="small text-body-secondary">' . round(100 * $seconds / $lab) . '%</div>' : '';
$values = fn (array $t): array => [$t['in_use'], $t['idle'], TimeUse::outOfUse($t), ...($total['not_recorded'] > 0 ? [$t['not_recorded']] : [])];
$groups = [];
foreach ($items as $item) {
    $groups[$item['category']][] = $item;
}
?>
<?php if ($errors === [] && $items === []): ?>
  <p class="text-body-secondary">There is no equipment to show for this period.</p>
<?php elseif ($errors === []): ?>
  <div class="row g-3 mb-4">
    <?php foreach (['Times used' => array_sum(array_column($items, 'times_used')), 'Hours in use' => $hours($total['in_use']),
                    'Hours idle' => $hours($total['idle']), 'Hours out of use' => $hours(TimeUse::outOfUse($total))] as $label => $value): ?>
      <div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><?= $label ?></div><div class="stat-value"><?= $value ?></div></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card shadow-sm mb-2">
    <div class="table-responsive">
      <table class="table align-middle mb-0" id="equipmentReport">
        <thead><tr><th>Equipment</th><th>Status now</th><th class="text-end">Times used</th><th class="text-end">In use (h)</th><th class="text-end">Idle (h)</th><th class="text-end">Out of use (h)</th><?= $total['not_recorded'] > 0 ? '<th class="text-end">Not recorded (h)</th>' : '' ?></tr></thead>
        <?php foreach ($groups as $category => $members): ?>
          <?php
            $sum    = TimeUse::sum(array_column($members, 'time'));
            $counts = array_count_values(array_map(fn (array $i): string => ReportService::statusNow($i)[0], $members));
          ?>
          <tbody>
            <tr class="table-light"><th scope="rowgroup" colspan="2"><?= e($category) ?>
                <span class="small fw-normal text-body-secondary ms-2"><?= e(implode(', ', array_map(fn (string $s, int $n): string => "$n " . strtolower($s), array_keys($counts), $counts))) ?></span></th>
              <td class="text-end fw-semibold"><?= array_sum(array_column($members, 'times_used')) ?></td>
              <?php foreach ($values($sum) as $seconds): ?><td class="text-end fw-semibold"><?= $hours($seconds) ?></td><?php endforeach; ?></tr>
            <?php foreach ($members as $item): ?>
              <?php [$status, $class, $icon] = ReportService::statusNow($item); ?>
              <tr>
                <td class="ps-4"><?= e($item['name'] . ' ' . $item['asset_tag']) ?></td>
                <td class="col-fit"><span class="status <?= $class ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i><?= strtolower($status) ?></span></td>
                <td class="text-end"><?= (int) $item['times_used'] ?></td>
                <?php foreach ($values($item['time']) as $seconds): ?><td class="text-end"><?= $hours($seconds) . $share($seconds, $item['time']['lab']) ?></td><?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <p class="small text-body-secondary mb-4">Measured in lab hours (<?= LAB_OPEN ?>–<?= LAB_CLOSE ?>, every day). Idle means available but not in use. Percentages are shares of the item's lab hours in the period.
    <?php if ($total['not_recorded'] > 0): ?>Not recorded: LERS did not keep the history of maintenance yet.<?php endif; ?></p>
<?php endif; ?>
