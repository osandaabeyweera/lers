<?php
use App\Core\Csrf;
use App\Models\Qualification;
/**
 * My Qualifications (FR-44): what the user can book, then their requests, in one table.
 * @var array $user            User::findWithRole()
 * @var array $qualifications  Qualification::activeForUser()
 * @var array $requests        QualificationRequest::openForUser(): waiting ones first, then not approved
 * @var array $requestable     equipment the user can still request
 * @var array $form  @var array $errors   the Request equipment form
 */
$day      = fn (string $dateTime): string => date('j M Y', strtotime($dateTime));
$pill     = fn (string $class, string $icon, string $label): string =>
    "<span class=\"status $class\"><i class=\"bi $icon\" aria-hidden=\"true\"></i>" . e($label) . '</span>';
$invalid  = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message  = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
?>
<div class="d-flex justify-content-between align-items-center mb-1">
  <h1 class="h3 page-title mb-0">My qualifications</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#requestPanel">
    <i class="bi bi-send-plus me-1"></i>Request equipment
  </button>
</div>
<p class="small text-body-secondary mb-3">Your profile: <?= e(profile_text($user) ?: 'not filled in yet') ?>. The Administrator can change it.</p>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th>Location</th><th>Status</th><th>Details</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($qualifications === [] && $requests === []): ?>
          <tr><td colspan="5" class="text-center text-body-secondary py-4">You are not qualified for any equipment yet. Select “Request equipment” to ask for it.</td></tr>
        <?php endif; ?>
        <?php foreach ($qualifications as $q): ?>
          <tr>
            <td class="fw-semibold"><?= e($q['name'] . ' ' . $q['asset_tag']) ?></td>
            <td class="text-nowrap"><?= e($q['location']) ?></td>
            <td class="col-fit"><?= $pill('status-qualified', $q['source'] === 'REQUEST' ? 'bi-person-check' : 'bi-patch-check-fill', Qualification::SOURCES[$q['source']]) ?></td>
            <td class="small text-body-secondary">Granted <?= $day($q['granted_at']) ?><?= $q['status'] === 'MAINTENANCE' ? ' · currently under maintenance' : '' ?></td>
            <td class="text-end"><?= action_menu([['label' => 'Book this equipment', 'icon' => 'bi-calendar-plus',
                'href' => url('/calendar?q=' . rawurlencode($q['asset_tag']))]], 'Actions for ' . $q['asset_tag']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php foreach ($requests as $r): ?>
          <?php $waiting = $r['status'] === 'PENDING'; ?>
          <tr>
            <td class="fw-semibold"><?= e($r['name'] . ' ' . $r['asset_tag']) ?></td>
            <td class="text-nowrap"><?= e($r['location']) ?></td>
            <td class="col-fit"><?= $waiting ? $pill('status-pending', 'bi-hourglass-split', 'awaiting approval') : $pill('status-rejected', 'bi-x-circle-fill', 'not approved') ?></td>
            <td class="small text-body-secondary"><?= $waiting ? 'Sent ' . $day($r['created_at']) : 'Reason: “' . e($r['rejection_reason']) . '”' ?></td>
            <td class="text-end">
              <?= action_menu([$waiting
                  ? ['label' => 'Cancel request', 'icon' => 'bi-x-circle', 'danger' => true, 'attrs' => [
                      'data-bs-toggle' => 'modal', 'data-bs-target' => '#cancelRequestModal',
                      'data-action' => url("/qualification-requests/{$r['request_id']}/cancel"), 'data-name' => $r['name'] . ' ' . $r['asset_tag']]]
                  : ['label' => 'Request again', 'icon' => 'bi-arrow-repeat', 'attrs' => [
                      'data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#requestPanel', 'data-equipment' => $r['equipment_id']]],
              ], 'Actions for ' . $r['asset_tag']) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Request equipment: slide-in form -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="requestPanel" aria-labelledby="requestPanelTitle" method="post" novalidate action="<?= url('/qualification-requests') ?>">
  <?= Csrf::field() ?>
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="requestPanelTitle">Request equipment</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <p class="small text-body-secondary">Your request goes to the Technician who looks after the equipment.</p>
    <div class="mb-3">
      <label for="reqEquipment" class="form-label req">Equipment</label>
      <select class="form-select<?= $invalid('equipment_id') ?>" id="reqEquipment" name="equipment_id" required>
        <option value="">Choose equipment…</option>
        <?php foreach ($requestable as $eq): ?>
          <option value="<?= $eq['equipment_id'] ?>"<?= $form['equipment_id'] === $eq['equipment_id'] ? ' selected' : '' ?>><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $message('equipment_id') ?>
      <?php if ($requestable === []): ?><div class="form-text">There is nothing left to request.</div><?php endif; ?>
    </div>
    <div>
      <label for="reqReason" class="form-label">Reason <span class="text-body-secondary">(optional)</span></label>
      <textarea class="form-control<?= $invalid('reason') ?>" id="reqReason" name="reason" rows="3" maxlength="255" placeholder="MSc project: protein separation"><?= e($form['reason']) ?></textarea>
      <?= $message('reason') ?>
      <div class="form-text">Shown to the Technician. Up to 255 characters.</div>
    </div>
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>Send request</button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>

<div class="modal fade" id="cancelRequestModal" tabindex="-1" aria-labelledby="cancelRequestTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="cancelRequestTitle">Cancel this request?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">Your request for <strong data-field="name"></strong> will be cancelled. You can send a new one later.</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep request</button>
        <button type="submit" class="btn btn-danger">Cancel request</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('requestPanel').addEventListener('show.bs.offcanvas', function (event) {
    if (event.relatedTarget && event.relatedTarget.dataset.equipment) this.elements['equipment_id'].value = event.relatedTarget.dataset.equipment;
  });
  document.getElementById('cancelRequestModal').addEventListener('show.bs.modal', function (event) {
    this.querySelector('form').action = event.relatedTarget.dataset.action;
    this.querySelector('[data-field="name"]').textContent = event.relatedTarget.dataset.name;
  });
  <?php if ($errors !== []): ?>
  window.addEventListener('load', () => bootstrap.Offcanvas.getOrCreateInstance('#requestPanel').show());
  <?php endif; ?>
</script>
