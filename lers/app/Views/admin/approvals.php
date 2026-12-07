<?php
use App\Core\Csrf;
/**
 * @var array $requests  pending Student bookings for high-demand equipment
 *                       (each with 'conflict' and 'suggestion' = next free slot of the same length)
 */
$slotText = fn (?array $s): string => $s
    ? date('D j M', strtotime($s[0])) . ', ' . substr($s[0], 11, 5) . '–' . substr($s[1], 11, 5)
    : '';
?>
<div class="d-flex align-items-center gap-2 mb-2">
  <h1 class="h3 page-title mb-0">Approval queue</h1>
  <?php if ($requests !== []): ?>
    <span class="badge rounded-pill text-bg-warning"><?= count($requests) ?> pending</span>
  <?php endif; ?>
</div>
<p class="text-body-secondary small mb-3">
  Student bookings for high-demand equipment, earliest start first. Researchers have priority on this equipment,
  so a Researcher may confirm the same time while a Student's request is waiting. Requests not decided before their start time expire automatically.
</p>

<?php if ($requests === []): ?>
  <div class="card shadow-sm"><div class="card-body text-center text-body-secondary py-5">
    <i class="bi bi-inbox fs-1 d-block mb-2"></i>No reservations are awaiting approval.
  </div></div>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
  <?php
    $when = date('D j M Y', strtotime($r['start_time'])) . ' · ' . substr($r['start_time'], 11, 5) . ' – ' . substr($r['end_time'], 11, 5);
    $c    = $r['conflict'];
    $next = $slotText($r['suggestion']);
    // Conflict: the message is written for the Admin, including a different time the Student can request.
    $message = $c
        ? 'A Researcher has priority on this equipment and has booked this time. Please request a different time'
          . ($next ? ', for example ' . $next . '.' : '.')
        : '';
  ?>
  <div class="card shadow-sm mb-3<?= $c ? ' border-danger-subtle' : '' ?>">
    <div class="card-body">
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <div class="flex-grow-1">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h2 class="h6 mb-0"><?= e($r['equipment_name'] . ' ' . $r['asset_tag']) ?></h2>
            <?= reservation_badge('PENDING_APPROVAL') ?>
            <span class="badge rounded-pill bg-light text-dark border fw-normal"><?= e(ucfirst(strtolower($r['role_name']))) ?></span>
            <?php if ($c): ?>
              <span class="status status-rejected"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>time conflict</span>
            <?php endif; ?>
          </div>
          <div><i class="bi bi-calendar-event me-1"></i><?= e($when) ?> <span class="text-body-secondary small">· <?= e($r['location']) ?></span></div>
          <div class="small text-body-secondary"><i class="bi bi-person me-1"></i><?= e($r['full_name']) ?> · requested <?= e(date('j M H:i', strtotime($r['created_at']))) ?></div>
          <?php if ($r['purpose']): ?>
            <div class="small mt-1"><span class="fw-semibold">Purpose:</span> <?= e($r['purpose']) ?></div>
          <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
          <?php if (!$c): ?>
            <form method="post" action="<?= url('/admin/approvals/' . $r['reservation_id'] . '/approve') ?>" class="m-0">
              <?= Csrf::field() ?>
              <button class="btn btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Approve</button>
            </form>
          <?php endif; ?>
          <button class="btn <?= $c ? 'btn-danger' : 'btn-outline-danger' ?>" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal"
                  data-action="<?= url('/admin/approvals/' . $r['reservation_id'] . '/reject') ?>"
                  data-summary="<?= e('#' . $r['reservation_id'] . ' · ' . $r['full_name'] . ' · ' . $r['equipment_name'] . ' ' . $r['asset_tag'] . ' · ' . $when) ?>"
                  data-message="<?= e($message) ?>"
                  data-next="<?= e($next) ?>">
            <i class="bi bi-x-lg me-1"></i>Reject
          </button>
        </div>
      </div>

      <?php if ($c): ?>
        <div class="alert alert-danger small d-flex gap-2 mt-3 mb-0" role="note">
          <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
          <div>
            <strong><?= e($c['name']) ?> (<?= e(ucfirst(strtolower($c['role']))) ?>)</strong> confirmed <?= e($c['from']) ?> – <?= e($c['to']) ?>
            on this equipment on <?= e($c['booked']) ?>, after this request was made. Researchers have priority, so this request can't be approved.
            Reject it and ask the Student to request a different time<?= $next ? ' (next free slot of the same length: <strong>' . e($next) . '</strong>)' : '' ?>.
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="rejectTitle">Reject reservation</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p class="small text-body-secondary mb-3" data-field="summary"></p>
        <label for="reason" class="form-label req">Message to the Student</label>
        <textarea class="form-control" id="reason" name="rejection_reason" rows="3" minlength="5" maxlength="255" required aria-describedby="reasonHelp"></textarea>
        <div id="reasonHelp" class="form-text">
          Required. Say why, and if they can come at another time, which time to request.
          The Student sees this in My Reservations (5–255 characters).
          <span data-field="next"></span>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Reject request</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('rejectModal').addEventListener('show.bs.modal', function (event) {
    const d = event.relatedTarget.dataset;
    this.querySelector('form').action = d.action;
    this.querySelector('[data-field="summary"]').textContent = d.summary;
    this.querySelector('textarea').value = d.message || '';
    this.querySelector('[data-field="next"]').textContent = d.next ? 'Next free slot of the same length: ' + d.next + '.' : '';
  });
</script>
