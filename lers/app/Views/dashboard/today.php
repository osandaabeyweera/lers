<?php
/**
 * Lab User dashboard: recent decisions (FR-30) and today's bookings with Check in / Check out (UC-05).
 *
 * @var array $today    Reservation::todayForUser()
 * @var array $updates  Reservation::updatesForUser()
 */
use App\Core\Csrf;
use App\Services\ReservationService;

$updateText = [
    'CONFIRMED' => ['success', 'bi-check-circle-fill',        'was approved'],
    'REJECTED'  => ['danger',  'bi-x-circle-fill',            'was not approved'],
    'CANCELLED' => ['warning', 'bi-exclamation-octagon-fill', 'was cancelled'],
];
$opensIn = [];   // seconds until each check-in window opens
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
        $opens  = $start - CHECKIN_EARLY_MINUTES * 60;
        $closes = $start + CHECKIN_GRACE_MINUTES * 60;
        $action = url('/reservations/' . $r['reservation_id']);
        $early  = $r['status'] === 'CONFIRMED' && ReservationService::checkInWindow($r['start_time'], time()) === 'EARLY';
        if ($early) {
            $opensIn[] = $opens - time();
        }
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
              <p class="small text-body-secondary mb-3">Check in between <?= date('H:i', $opens) ?> and <?= date('H:i', $closes) ?></p>
              <?php if ($early): ?>
                <button class="btn btn-secondary btn-sm" type="button" disabled><i class="bi bi-lock me-1"></i>Check-in opens at <?= date('H:i', $opens) ?></button>
              <?php else: ?>
                <form method="post" action="<?= $action ?>/check-in"><?= Csrf::field() ?>
                  <button class="btn btn-primary btn-sm" type="submit" aria-label="Check in to <?= e($name) ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Check in</button></form>
              <?php endif; ?>

            <?php elseif ($r['status'] === 'IN_USE'): ?>
              <p class="small text-body-secondary mb-3">Checked in at <?= e(substr($r['check_in_at'], 11, 5)) ?> · <?= duration_text((int) $r['used_minutes']) ?> so far
                <?php if ($r['is_over']): ?><span class="d-block text-danger">Your booked time has ended. Please check out.</span><?php endif; ?></p>
              <form method="post" action="<?= $action ?>/check-out"><?= Csrf::field() ?>
                <button class="btn btn-primary btn-sm" type="submit" aria-label="Check out of <?= e($name) ?>"><i class="bi bi-box-arrow-right me-1"></i>Check out</button></form>

            <?php elseif ($r['status'] === 'COMPLETED'): ?>
              <p class="small text-body-secondary mb-0">Used <?= e(substr($r['check_in_at'], 11, 5)) ?> – <?= e(substr($r['check_out_at'], 11, 5)) ?> (<?= duration_text((int) $r['used_minutes']) ?>)</p>
            <?php elseif ($r['status'] === 'NO_SHOW'): ?>
              <p class="small text-body-secondary mb-0">You did not check in by <?= date('H:i', $closes) ?>, so the time was released.</p>
            <?php else: ?>
              <p class="small text-body-secondary mb-0">Waiting for the Administrator. You can check in once it is approved.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if ($opensIn !== []): ?>
  <script>
    // Reload when the next check-in window opens, so the button becomes active by itself.
    setTimeout(function () { location.reload(); }, <?= (min($opensIn) + 1) * 1000 ?>);
  </script>
<?php endif; ?>
