<?php
/**
 * Lab User dashboard: recent decisions (FR-30) and today's bookings.
 *
 * @var array $today    Reservation::todayForUser()
 * @var array $updates  Reservation::updatesForUser()
 */

$updateText = [
    'CONFIRMED' => ['success', 'bi-check-circle-fill',        'was approved'],
    'REJECTED'  => ['danger',  'bi-x-circle-fill',            'was not approved'],
    'CANCELLED' => ['warning', 'bi-exclamation-octagon-fill', 'was cancelled'],
];
?>
<?php foreach ($updates as $u): ?>
  <?php [$colour, $icon, $what] = $updateText[$u['status']]; $why = $u['rejection_reason'] ?? $u['cancel_reason']; ?>
  <div class="alert alert-<?= $colour ?> d-flex gap-2 py-2 mb-2">
    <i class="bi <?= $icon ?>" aria-hidden="true"></i>
    <div>Your booking for <strong><?= e($u['equipment_name'] . ' ' . $u['asset_tag']) ?></strong>,
      <?= e(date('j M H:i', strtotime($u['start_time']))) ?> – <?= e(substr($u['end_time'], 11, 5)) ?>, <?= $what ?>.
      <?php if ($why): ?><span class="d-block small">Reason: <?= e($why) ?></span><?php endif; ?></div>
  </div>
<?php endforeach; ?>

<h2 class="h5 mt-4 mb-3">Today, <?= e(date('D j M')) ?></h2>
<?php if ($today === []): ?>
  <p class="text-body-secondary mb-4">You have no bookings today.</p>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($today as $r): ?>
      <?php
        $name   = $r['equipment_name'] . ' ' . $r['asset_tag'];
        $start  = strtotime($r['start_time']);
        $opens  = $start - COLLECT_EARLY_MINUTES * 60;
      ?>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100 shadow-sm">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <h3 class="h6 mb-0"><?= e($name) ?></h3><?= reservation_badge($r['status']) ?>
            </div>
            <p class="mb-1"><i class="bi bi-clock me-1"></i><?= date('Y-m-d', $start) !== date('Y-m-d') ? e(date('j M', $start)) . ', ' : '' ?><?= e(date('H:i', $start)) ?> – <?= e(substr($r['end_time'], 11, 5)) ?>
              · <i class="bi bi-geo-alt me-1"></i><?= e($r['location']) ?></p>

            <?php if ($r['status'] === 'CONFIRMED'): ?>
              <p class="small text-body-secondary mb-0">Collect it from a Technician between <?= date('H:i', $opens) ?> and <?= e(substr($r['end_time'], 11, 5)) ?>.</p>
            <?php elseif ($r['status'] === 'IN_USE'): ?>
              <p class="small text-body-secondary mb-0">Collected at <?= e(substr($r['check_in_at'], 11, 5)) ?> · <?= duration_text((int) $r['used_minutes']) ?> so far
                <?php if ($r['is_over']): ?><span class="d-block text-danger">Your booked time has ended. Please return it to a Technician.</span><?php endif; ?></p>
            <?php elseif ($r['status'] === 'COMPLETED'): ?>
              <p class="small text-body-secondary mb-0">Used <?= e(substr($r['check_in_at'], 11, 5)) ?> – <?= e(substr($r['check_out_at'], 11, 5)) ?> (<?= duration_text((int) $r['used_minutes']) ?>)</p>
            <?php elseif ($r['status'] === 'NO_SHOW'): ?>
              <p class="small text-body-secondary mb-0">No collection was recorded. If you did use it, ask a Technician to correct the record.</p>
            <?php else: ?>
              <p class="small text-body-secondary mb-0">Waiting for the Administrator. You can collect it once it is approved.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
