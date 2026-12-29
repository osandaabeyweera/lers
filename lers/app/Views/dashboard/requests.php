<?php
/** Technician: waiting requests for the equipment they own (FR-45, FR-46). @var array $requests  QualificationRequest::pendingForOwner() */
use App\Core\Csrf;
?>
<div class="card shadow-sm" id="qualification-requests">
  <div class="card-header d-flex align-items-center flex-wrap gap-2">
    <span><i class="bi bi-person-check me-2"></i>Qualification requests</span>
    <?php if ($requests !== []): ?><span class="badge rounded-pill text-bg-warning"><?= count($requests) ?> pending</span><?php endif; ?>
    <span class="ms-auto small fw-normal text-body-secondary">Only equipment you own</span>
  </div>
  <?php if ($requests === []): ?>
    <div class="card-body text-body-secondary">No requests are waiting for you.</div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Requested by</th><th>Equipment</th><th>Reason</th><th>Sent</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($requests as $r): ?>
          <?php
            $item = $r['name'] . ' ' . $r['asset_tag'];
            $open = fn (string $what): array => ['data-bs-toggle' => 'modal', 'data-bs-target' => "#{$what}RequestModal", 'data-who' => $r['full_name'],
                'data-equipment' => $item, 'data-action' => url("/qualification-requests/{$r['request_id']}/$what")];
          ?>
          <tr>
            <td><span class="fw-semibold"><?= e($r['full_name']) ?></span>
              <div class="small text-body-secondary"><?= e(implode(' · ', array_filter([ucfirst(strtolower($r['role_name'])), profile_text($r)]))) ?></div></td>
            <td><?= e($item) ?></td>
            <td class="small"><?= e($r['reason'] ?? '—') ?></td>
            <td class="col-fit"><?= date('j M', strtotime($r['created_at'])) ?></td>
            <td class="text-end">
              <?= action_menu([
                  ['label' => 'Approve', 'icon' => 'bi-patch-check', 'attrs' => $open('approve')],
                  'divider',
                  ['label' => 'Reject', 'icon' => 'bi-x-circle', 'danger' => true, 'attrs' => $open('reject')],
              ], 'Actions for request from ' . $r['full_name']) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="approveRequestModal" tabindex="-1" aria-labelledby="approveRequestTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="approveRequestTitle">Approve this request?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><strong data-field="who"></strong> will be able to book <strong data-field="equipment"></strong>.</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-primary">Approve</button></div>
    </form>
  </div>
</div>
<div class="modal fade" id="rejectRequestModal" tabindex="-1" aria-labelledby="rejectRequestTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="rejectRequestTitle">Reject this request?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p><strong data-field="who"></strong> asked for <strong data-field="equipment"></strong>.</p>
        <label for="rejectRequestReason" class="form-label req">Reason (shown to the user)</label>
        <textarea class="form-control" id="rejectRequestReason" name="rejection_reason" rows="2" minlength="5" maxlength="255" required></textarea>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-danger">Reject request</button></div>
    </form>
  </div>
</div>
<script>
  document.querySelectorAll('#approveRequestModal, #rejectRequestModal').forEach(modal => modal.addEventListener('show.bs.modal', function (event) {
    const data = event.relatedTarget.dataset;
    this.querySelector('form').action = data.action;
    this.querySelector('[data-field="who"]').textContent = data.who;
    this.querySelector('[data-field="equipment"]').textContent = data.equipment;
  }));
</script>
