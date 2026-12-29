<?php
use App\Core\Csrf;
/**
 * @var array  $hold           Reservation::liveHold()
 * @var bool   $needsApproval  a Student on high-demand equipment (CR-03)
 * @var string $purpose  @var array $errors
 */
$id    = (int) $hold['reservation_id'];
$left  = max(0, (int) $hold['seconds_left']);
$start = strtotime($hold['start_time']);
?>
<h1 class="h3 page-title mb-3">Confirm your booking</h1>
<div class="row">
  <div class="col-lg-8 col-xl-7">
    <!-- The countdown is a CSS animation; the server says how long a hold is and how much of it is already used. -->
    <div class="hold" style="--hold-seconds:<?= HOLD_MINUTES * 60 ?>;--hold-elapsed:-<?= HOLD_MINUTES * 60 - $left ?>s">
      <div class="alert alert-info" id="holdLive">
        <div class="mb-2">Slot held for <strong class="hold-timer" role="timer" aria-live="off"></strong>. Confirm before the time runs out.</div>
        <div class="progress" style="height:6px" role="presentation"><div class="progress-bar hold-bar"></div></div>
      </div>
    </div>
    <div class="alert alert-danger" id="holdExpired" hidden>
      <strong>Your hold has ended.</strong> The slot was released. <a href="<?= url('/calendar?date=' . date('Y-m-d', $start)) ?>" class="alert-link">Back to the calendar</a>
    </div>

    <form class="card shadow-sm" method="post" novalidate action="<?= url("/reservations/$id/confirm") ?>" id="confirmForm">
      <?= Csrf::field() ?>
      <div class="card-body">
        <dl class="row mb-2">
          <dt class="col-sm-3">Equipment</dt><dd class="col-sm-9"><?= e($hold['equipment_name'] . ' ' . $hold['asset_tag']) ?> <span class="text-body-secondary">(<?= e($hold['location']) ?>)</span></dd>
          <dt class="col-sm-3">Date</dt><dd class="col-sm-9"><?= e(date('l j F Y', $start)) ?></dd>
          <dt class="col-sm-3">Time</dt><dd class="col-sm-9"><?= e(date('H:i', $start)) ?> – <?= e(substr($hold['end_time'], 11, 5)) ?></dd>
          <dt class="col-sm-3">Approval</dt><dd class="col-sm-9"><?= $needsApproval
              ? 'The Administrator must approve this booking. While you wait, other Students can\'t book this time, but a Researcher still can.'
              : 'Not needed. Your booking is confirmed straight away.' ?></dd>
        </dl>
        <label for="purpose" class="form-label">Purpose of use <span class="text-body-secondary">(optional, shown to the Administrator)</span></label>
        <textarea class="form-control<?= isset($errors['purpose']) ? ' is-invalid' : '' ?>" id="purpose" name="purpose" rows="3" maxlength="255"><?= e($purpose) ?></textarea>
        <?php if (isset($errors['purpose'])): ?><div class="invalid-feedback"><?= e($errors['purpose']) ?></div><?php endif; ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <button class="btn btn-primary" type="submit"><?= $needsApproval ? 'Send for approval' : 'Confirm booking' ?></button>
          <button class="btn btn-outline-secondary" type="submit" formaction="<?= url("/reservations/$id/release") ?>">Release slot</button>
        </div>
      </div>
    </form>
  </div>
</div>
<script>
  // When the time is up, replace the form with a link back. The server refuses a late confirmation anyway.
  setTimeout(function () {
    document.getElementById('holdLive').hidden = true;
    document.getElementById('confirmForm').hidden = true;
    document.getElementById('holdExpired').hidden = false;
  }, <?= $left * 1000 ?>);
</script>
