<?php
/**
 * My Qualifications: what the user can book, and their open equipment requests, in one table.
 * Granted rows are real data. Request rows are CR-02 sample data (preview).
 *
 * @var array $qualifications  real, active qualifications
 * @var array $requestable     equipment the user can still request
 */

// Status labels (see docs/requirements-changes.md → "Status names shown to users")
$statusPill = [
    'DEFAULT_RULE' => ['status-in-use',     'bi-diagram-3',       'default access'],
    'REQUEST'      => ['status-qualified',  'bi-person-check',    'approved request'],
    'PENDING'      => ['status-pending',    'bi-hourglass-split', 'awaiting approval'],
    'REJECTED'     => ['status-rejected',   'bi-x-circle-fill',   'not approved'],
];
$pill = fn (string $s): string => sprintf(
    '<span class="status %s"><i class="bi %s" aria-hidden="true"></i>%s</span>', ...$statusPill[$s]);

// One list of rows: granted first, then awaiting approval, then not approved.
$rows = [];
foreach ($qualifications as $q) {
    // Until the `source` column exists (Chapter 06), existing qualifications count as default access.
    $rows[] = [
        'status' => 'DEFAULT_RULE', 'sample' => false,
        'equipment' => $q['name'] . ' ' . $q['asset_tag'], 'location' => $q['location'],
        'details' => 'Granted ' . date('j M Y', strtotime($q['granted_at']))
                   . ($q['status'] === 'MAINTENANCE' ? ' · currently under maintenance' : ''),
        'actions' => [['label' => 'Book this equipment', 'icon' => 'bi-calendar-plus',
                       'href' => url('/reservations/new?equipment=' . $q['equipment_id'])]],
    ];
}
$rows[] = ['status' => 'REQUEST', 'sample' => true, 'equipment' => 'PCR Thermocycler PC-03', 'location' => 'Lab B – Room 110',
           'details' => 'Approved by R. Fernando · 4 Nov 2026', 'actions' => []];
$rows[] = ['status' => 'PENDING', 'sample' => true, 'equipment' => 'High-Speed Centrifuge CF-01', 'location' => 'Lab B – Room 201',
           'details' => 'Sent 12 Nov 2026 · with the owning Technician',
           'actions' => [['label' => 'Cancel request', 'icon' => 'bi-x-circle', 'danger' => true,
                          'attrs' => ['data-bs-toggle' => 'modal', 'data-bs-target' => '#cancelRequestModal']]]];
$rows[] = ['status' => 'REJECTED', 'sample' => true, 'equipment' => 'Rotary Evaporator RE-02', 'location' => 'Lab C – Room 012',
           'details' => 'Reason: “Training session required first”',
           'actions' => [['label' => 'Request again', 'icon' => 'bi-arrow-repeat',
                          'attrs' => ['data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#requestPanel']]]];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">My qualifications</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#requestPanel">
    <i class="bi bi-send-plus me-1"></i>Request equipment
  </button>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th>Location</th><th>Status</th><th>Details</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['equipment']) ?></td>
            <td class="text-nowrap"><?= e($r['location']) ?></td>
            <td class="col-fit"><?= $pill($r['status']) ?></td>
            <td class="small text-body-secondary"><?= e($r['details']) ?></td>
            <td class="text-end">
              <?= $r['actions'] ? action_menu($r['actions'], 'Actions for ' . $r['equipment']) : '<span class="text-body-secondary">—</span>' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Request equipment: slide-in form (CR-02 preview: FR-44) -->
<div class="lers-preview">
  <form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="requestPanel" aria-labelledby="requestPanelTitle" method="post" action="#">
    <div class="offcanvas-header">
      <h2 class="offcanvas-title h5 mb-0" id="requestPanelTitle"><i class="bi bi-send-plus me-1"></i>Request equipment</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
      <p class="small text-body-secondary">
        Need equipment you aren't qualified for yet? Your request goes to the Technician who owns it.
      </p>
      <div class="mb-3">
        <label for="reqEquipment" class="form-label req">Equipment</label>
        <select class="form-select" id="reqEquipment" name="equipment_id" required>
          <option value="">Choose equipment…</option>
          <?php foreach ($requestable as $eq): ?>
            <option value="<?= (int) $eq['equipment_id'] ?>"><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($requestable === []): ?><div class="form-text">You are already qualified for all available equipment.</div><?php endif; ?>
      </div>
      <div>
        <label for="reqReason" class="form-label">Reason <span class="text-body-secondary">(optional)</span></label>
        <textarea class="form-control" id="reqReason" name="reason" rows="3" maxlength="255" placeholder="MSc project – protein separation runs"></textarea>
        <div class="form-text">Shown to the Technician. Up to 255 characters.</div>
      </div>
      <div class="alert alert-info small mt-4 mb-0"><i class="bi bi-eye me-1"></i>Preview: sending requests is planned for Chapter 06.</div>
    </div>
    <div class="offcanvas-footer d-flex gap-2">
      <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>Send request</button>
      <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
    </div>
  </form>
</div>

<div class="modal fade lers-preview" id="cancelRequestModal" tabindex="-1" aria-labelledby="cancelRequestTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#">
      <div class="modal-header"><h2 class="modal-title h5" id="cancelRequestTitle">Cancel this request?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">The Technician will no longer see it. You can send a new request later.</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep request</button>
        <button type="submit" class="btn btn-danger">Cancel request</button></div>
    </form>
  </div>
</div>
<?php require APP_ROOT . '/app/Views/partials/preview-toast.php'; ?>
