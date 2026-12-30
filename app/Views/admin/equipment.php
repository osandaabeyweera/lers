<?php
use App\Core\Csrf;
/**
 * @var array  $items      equipment rows for the table
 * @var array  $categories id => name
 * @var string $q          search text        @var string $status  status filter
 * @var ?int   $editingId  null = "Add" form, a number = "Edit" form for that id
 * @var array  $form       values shown in the form   @var array $errors  field => message
 */
$isEdit    = $editingId !== null;
$openPanel = $isEdit || $errors !== [];        // re-open the panel after a failed save or on /edit
$invalid   = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message   = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
$badges    = [
    'AVAILABLE'   => ['status-available',   'bi-check-circle-fill'],
    'MAINTENANCE' => ['status-maintenance', 'bi-wrench-adjustable'],
    'RETIRED'     => ['status-retired',     'bi-archive'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">Equipment records</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#equipmentPanel" data-mode="add">
    <i class="bi bi-plus-lg me-1"></i>Add equipment
  </button>
</div>

<!-- ============================ READ: the list ============================ -->
<form class="row g-2 mb-3" method="get" action="<?= url('/admin/equipment') ?>" role="search">
  <div class="col-md-6">
    <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search tag, name or category" aria-label="Search equipment">
  </div>
  <div class="col-8 col-md-4">
    <select class="form-select" name="status" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach (['AVAILABLE' => 'Available', 'MAINTENANCE' => 'Maintenance', 'RETIRED' => 'Retired'] as $value => $label): ?>
        <option value="<?= $value ?>"<?= $status === $value ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-4 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button></div>
</form>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Tag</th><th>Name</th><th>Category</th><th>Location</th><th>Status</th><th>Student approval</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($items === []): ?>
          <tr><td colspan="7" class="text-center text-body-secondary py-4">No equipment matches your search.</td></tr>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
          <?php
            $retired = $item['status'] === 'RETIRED';
            [$badgeClass, $badgeIcon] = $badges[$item['status']];
            $muted = $retired ? ' class="text-body-secondary"' : '';
            // Values the Edit button copies into the slide-in form
            $editData = [
                'action'            => url('/admin/equipment/' . $item['equipment_id']),
                'asset_tag'         => $item['asset_tag'],
                'name'              => $item['name'],
                'category'          => $item['category'],
                'location'          => $item['location'],
                'description'       => (string) $item['description'],
                'requires_approval' => (bool) $item['requires_approval'],
            ];
          ?>
          <tr<?= (int) $item['equipment_id'] === $editingId ? ' class="table-active"' : '' ?>>
            <td class="fw-semibold text-nowrap"><?= e($item['asset_tag']) ?></td>
            <td<?= $muted ?>><?= e($item['name']) ?>
              <?php if ($item['owners'] !== null): ?><div class="small text-body-secondary owners">Owner: <?= e($item['owners']) ?></div>
              <?php elseif (!$retired): ?><div class="small text-danger-emphasis owners"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>No owner<?= $item['pending_requests'] > 0 ? " · waiting requests: {$item['pending_requests']}" : '' ?></div><?php endif; ?></td>
            <td<?= $muted ?>><?= e($item['category']) ?></td>
            <td<?= $muted ?>><?= e($item['location']) ?></td>
            <td class="col-fit"><span class="status <?= $badgeClass ?>"><i class="bi <?= $badgeIcon ?>" aria-hidden="true"></i><?= e(strtolower($item['status'])) ?></span></td>
            <td class="col-fit">
              <?php if ($item['requires_approval']): ?>
                <i class="bi bi-shield-check text-warning-emphasis"></i> Required
              <?php else: ?>
                <span class="text-body-secondary">No</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <?php if ($retired): ?>
                <span class="text-body-secondary">—</span>
              <?php else: ?>
                <?= action_menu([
                    ['label' => 'Edit', 'icon' => 'bi-pencil-square', 'attrs' => [
                        'data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#equipmentPanel',
                        'data-mode' => 'edit', 'data-item' => json_encode($editData),
                    ]],
                    'divider',
                    ['label' => 'Retire', 'icon' => 'bi-archive', 'danger' => true, 'attrs' => [
                        'data-bs-toggle' => 'modal', 'data-bs-target' => '#retireModal',
                        'data-action'   => url('/admin/equipment/' . $item['equipment_id'] . '/retire'),
                        'data-tag'      => $item['asset_tag'],
                        'data-bookings' => (int) $item['future_bookings'],
                    ]],
                ], 'Actions for ' . $item['asset_tag']) ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<p class="small text-body-secondary mt-2">Nobody can decide access requests for equipment without an owner. Set owners on a Technician's account under <a href="<?= url('/admin/users?role=TECHNICIAN') ?>">Users</a>.</p>

<!-- ============== CREATE / UPDATE: form that slides in from the right ============== -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="equipmentPanel" aria-labelledby="equipmentPanelTitle"
      method="post" novalidate data-add-action="<?= url('/admin/equipment') ?>"
      action="<?= url($isEdit ? '/admin/equipment/' . $editingId : '/admin/equipment') ?>">
  <?= Csrf::field() ?>
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="equipmentPanelTitle">
      <?= $isEdit ? '<i class="bi bi-pencil-square me-1"></i>Edit equipment · ' . e($form['asset_tag']) : '<i class="bi bi-plus-square me-1"></i>Add equipment' ?>
    </h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>

  <div class="offcanvas-body">
    <div class="mb-3">
      <label for="tag" class="form-label req">Asset tag</label>
      <input type="text" class="form-control text-uppercase<?= $invalid('asset_tag') ?>" id="tag" name="asset_tag"
             value="<?= e($form['asset_tag']) ?>" maxlength="30" aria-describedby="tagHelp" required>
      <?= $message('asset_tag') ?>
      <div id="tagHelp" class="form-text">Format: 2–4 capital letters, a dash, 2–3 digits (e.g. SP-01).</div>
    </div>
    <div class="mb-3">
      <label for="ename" class="form-label req">Name</label>
      <input type="text" class="form-control<?= $invalid('name') ?>" id="ename" name="name"
             value="<?= e($form['name']) ?>" maxlength="100" required>
      <?= $message('name') ?>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label for="ecat" class="form-label req">Category</label>
        <select class="form-select<?= $invalid('category') ?>" id="ecat" name="category" required>
          <option value="">Select…</option>
          <?php foreach ($categories as $cat): ?>
            <option<?= $form['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $message('category') ?>
      </div>
      <div class="col-sm-6">
        <label for="eloc" class="form-label req">Location</label>
        <input type="text" class="form-control<?= $invalid('location') ?>" id="eloc" name="location"
               value="<?= e($form['location']) ?>" maxlength="100" required>
        <?= $message('location') ?>
      </div>
    </div>
    <div class="mb-3">
      <label for="edesc" class="form-label">Description</label>
      <textarea class="form-control<?= $invalid('description') ?>" id="edesc" name="description" rows="3" maxlength="1000"><?= e($form['description']) ?></textarea>
      <?= $message('description') ?>
    </div>
    <div class="form-check form-switch p-3 ps-5 rounded border bg-warning-subtle">
      <input class="form-check-input" type="checkbox" role="switch" id="needsAppr" name="requires_approval"<?= $form['requires_approval'] ? ' checked' : '' ?>>
      <label class="form-check-label fw-semibold" for="needsAppr">High demand: Students need approval</label>
      <div class="small text-body-secondary">Student bookings go to the approval queue. Researchers have priority and are confirmed straight away.</div>
    </div>
  </div>

  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit" id="equipmentSubmit"><?= $isEdit ? 'Save changes' : 'Add equipment' ?></button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>

<!-- ===================== DELETE (soft): retire confirmation ===================== -->
<div class="modal fade" id="retireModal" tabindex="-1" aria-labelledby="retireTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header">
        <h2 class="modal-title h5" id="retireTitle">Retire <span data-field="tag"></span>?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Retired equipment disappears from the booking calendar but stays in reports. This cannot be undone.</p>
        <p class="mb-0 fw-semibold" data-field="bookings"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep it</button>
        <button type="submit" class="btn btn-danger">Retire equipment</button>
      </div>
    </form>
  </div>
</div>

<script>
  // ---- Add / Edit panel: fill the one shared form for the button that opened it ----
  (function () {
    const panel  = document.getElementById('equipmentPanel');
    const title  = document.getElementById('equipmentPanelTitle');
    const submit = document.getElementById('equipmentSubmit');

    panel.addEventListener('show.bs.offcanvas', function (event) {
      const btn = event.relatedTarget;
      if (!btn) return;                        // opened by the server after an error: keep its values

      // remove old error messages
      panel.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
      panel.querySelectorAll('.invalid-feedback').forEach(el => el.remove());

      const item = btn.dataset.mode === 'edit' ? JSON.parse(btn.dataset.item) : null;
      const f = panel.elements;                // the form's inputs, by name
      panel.setAttribute('action', item ? item.action : panel.dataset.addAction);
      f['asset_tag'].value   = item ? item.asset_tag : '';
      f['name'].value        = item ? item.name : '';
      f['category'].value    = item ? item.category : '';
      f['location'].value    = item ? item.location : '';
      f['description'].value = item ? item.description : '';
      f['requires_approval'].checked = item ? item.requires_approval : false;

      title.innerHTML = item
        ? '<i class="bi bi-pencil-square me-1"></i>Edit equipment · ' + item.asset_tag.replace(/[<>&"]/g, '')
        : '<i class="bi bi-plus-square me-1"></i>Add equipment';
      submit.textContent = item ? 'Save changes' : 'Add equipment';
    });

    panel.addEventListener('shown.bs.offcanvas', () => panel.elements['asset_tag'].focus());

    <?php if ($openPanel): ?>
    window.addEventListener('DOMContentLoaded', () => bootstrap.Offcanvas.getOrCreateInstance(panel).show());
    <?php endif; ?>
  })();

  // ---- Retire: fill the one shared modal with the row that was clicked ----
  document.getElementById('retireModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    const n = Number(btn.dataset.bookings);
    this.querySelector('form').action = btn.dataset.action;
    this.querySelector('[data-field="tag"]').textContent = btn.dataset.tag;
    this.querySelector('[data-field="bookings"]').textContent = n > 0
      ? n + ' future reservation(s) will be cancelled and the users notified.'
      : 'It has no future reservations.';
  });
</script>
