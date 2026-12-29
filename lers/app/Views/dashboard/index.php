<?php
use App\Core\Auth;
$user = Auth::user();
$previewBadge = '<span class="badge rounded-pill bg-info-subtle text-info-emphasis fw-normal ms-2">Preview</span>';
?>
<h1 class="h3 page-title mb-3">Welcome, <?= e($user['name']) ?></h1>

<?php if (Auth::isLabUser()): ?>
  <!-- ============================== Lab User ============================== -->
  <?php require APP_ROOT . '/app/Views/dashboard/today.php'; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/reservations/new') ?>">
        <div class="card-body"><i class="bi bi-calendar-plus fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">Book equipment</h2>
          <p class="small text-body-secondary mb-0">Reserve a time slot on equipment you are qualified for.</p></div>
      </a>
    </div>
    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/reservations') ?>">
        <div class="card-body"><i class="bi bi-list-check fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">My reservations</h2>
          <p class="small text-body-secondary mb-0">View, change or cancel your bookings.</p></div>
      </a>
    </div>

    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/qualifications') ?>">
        <div class="card-body"><i class="bi bi-patch-check fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">My qualifications</h2>
          <p class="small text-body-secondary mb-0">See the equipment you can book, and request more.</p></div>
      </a>
    </div>
  </div>

<?php elseif (Auth::role() === 'ADMIN'): ?>
  <!-- ============================ Administrator ============================ -->
  <div class="row g-3">
    <?php foreach ([
        ['/admin/equipment',      'bi-box-seam',      'Equipment',      'Add, edit and retire laboratory equipment.'],
        ['/admin/approvals',      'bi-inbox',         'Approval Queue', 'Approve or reject bookings for flagged equipment.'],
        ['/admin/users',          'bi-people',        'Users',          'Create users, and set Technician scope and ownership.'],
        ['/admin/default-access', 'bi-diagram-3',     'Default Access', 'Equipment granted automatically by faculty and year.'],
        ['/admin/reports',        'bi-bar-chart',     'Usage Reports',  'Scheduled vs actual use and no-shows.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-4">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?>
              <?php if ($href === '/admin/approvals' && $pendingApprovals > 0): ?><span class="badge rounded-pill text-bg-warning ms-1"><?= $pendingApprovals ?> pending</span><?php endif; ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>
  <!-- ============================== Technician ============================== -->
  <div class="row g-3 mb-4">
    <?php foreach ([
        ['/tech/qualifications',   'bi-patch-check', 'Qualifications',   'Grant or revoke qualifications for equipment in your scope.'],
        ['/tech/equipment-status', 'bi-tools',       'Equipment Status', 'Switch equipment in your scope between Available and Maintenance.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-4">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?>
              <?php if ($href === '/admin/approvals' && $pendingApprovals > 0): ?><span class="badge rounded-pill text-bg-warning ms-1"><?= $pendingApprovals ?> pending</span><?php endif; ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Qualification Requests (CR-02: FR-45, FR-46) -->
  <div class="card shadow-sm lers-preview" id="qualification-requests">
    <div class="card-header d-flex align-items-center flex-wrap gap-2">
      <span><i class="bi bi-person-check me-2"></i>Qualification requests</span>
      <span class="badge rounded-pill text-bg-warning">3 pending</span><?= $previewBadge ?>
      <span class="ms-auto small fw-normal text-body-secondary">Only equipment you own · Your scope: Separation, Spectroscopy</span>
    </div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Requested by</th><th>Profile</th><th>Equipment</th><th>Reason</th><th>Sent</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ([
              ['K. Silva',    'Student',    'Science · Year 3 · Biochemistry',        'High-Speed Centrifuge CF-01',   'Final-year project – protein separation', '12 Nov'],
              ['N. Perera',   'Researcher', 'Science · PhD · Analytical chemistry',   'UV-Vis Spectrophotometer SP-02', 'Absorbance study for chapter 4',          '13 Nov'],
              ['M. Fernando', 'Student',    'Engineering · Year 2 · Chemical eng.',  'High-Speed Centrifuge CF-01',   '—',                                       '14 Nov'],
          ] as [$who, $role, $profile, $equipment, $reason, $sent]): ?>
            <tr>
              <td><span class="fw-semibold"><?= e($who) ?></span><div class="small text-body-secondary"><?= e($role) ?></div></td>
              <td class="small"><?= e($profile) ?></td>
              <td><?= e($equipment) ?></td>
              <td class="small"><?= e($reason) ?></td>
              <td class="col-fit"><?= e($sent) ?></td>
              <td class="text-end">
                <?= action_menu([
                    ['label' => 'Approve and grant', 'icon' => 'bi-patch-check', 'attrs' => ['data-bs-toggle' => 'modal', 'data-bs-target' => '#approveRequestModal', 'data-who' => $who, 'data-equipment' => $equipment]],
                    'divider',
                    ['label' => 'Reject', 'icon' => 'bi-x-circle', 'danger' => true, 'attrs' => ['data-bs-toggle' => 'modal', 'data-bs-target' => '#rejectRequestModal', 'data-who' => $who, 'data-equipment' => $equipment]],
                ], 'Actions for request from ' . $who) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal fade lers-preview" id="approveRequestModal" tabindex="-1" aria-labelledby="approveRequestTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="#">
        <div class="modal-header"><h2 class="modal-title h5" id="approveRequestTitle">Grant qualification?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><p class="mb-0"><strong data-field="who"></strong> will be able to book <strong data-field="equipment"></strong>.</p></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
          <button type="submit" class="btn btn-primary">Approve and grant</button></div>
      </form>
    </div>
  </div>
  <div class="modal fade lers-preview" id="rejectRequestModal" tabindex="-1" aria-labelledby="rejectRequestTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="#">
        <div class="modal-header"><h2 class="modal-title h5" id="rejectRequestTitle">Reject request?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <p><strong data-field="who"></strong> asked for <strong data-field="equipment"></strong>.</p>
          <label for="rejectRequestReason" class="form-label req">Reason (shown to the user)</label>
          <textarea class="form-control" id="rejectRequestReason" name="reason" rows="2" maxlength="255" required></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
          <button type="submit" class="btn btn-danger">Reject request</button></div>
      </form>
    </div>
  </div>
  <script>
    ['approveRequestModal', 'rejectRequestModal'].forEach(function (id) {
      document.getElementById(id).addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        this.querySelector('[data-field="who"]').textContent = btn.dataset.who;
        this.querySelector('[data-field="equipment"]').textContent = btn.dataset.equipment;
      });
    });
  </script>
  <?php require APP_ROOT . '/app/Views/partials/preview-toast.php'; ?>
<?php endif; ?>
