<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\User;
/**
 * @var array  $users         User::search()
 * @var string $q  @var string $role  @var string $status   the filters
 * @var ?array $tempPassword  name + password to show once, after creating a user or a reset
 * @var array  $faculties  @var array $categories  id => name      @var array $equipment  Equipment::active()
 * @var ?int   $editingId     null = "New user" form   @var array $form  @var array $errors  field => message
 */
$isEdit  = $editingId !== null;
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
$pills   = [
    'ACTIVE'      => ['status-active',      'bi-check-circle-fill', 'active'],
    'MUST_RESET'  => ['status-must-reset',  'bi-key-fill',          'must reset'],
    'DEACTIVATED' => ['status-deactivated', 'bi-slash-circle',      'deactivated'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">User accounts</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#userPanel">
    <i class="bi bi-person-plus me-1"></i>New user
  </button>
</div>

<?php if ($tempPassword): ?>
  <div class="alert alert-warning" id="tempPassword">
    Temporary password for <strong><?= e($tempPassword['name']) ?></strong>:
    <code class="fs-5 user-select-all ms-1"><?= e($tempPassword['password']) ?></code>
    <div class="small mt-1">Copy it now, because it is shown only once. The user must change it when they sign in.</div>
  </div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get" action="<?= url('/admin/users') ?>" role="search">
  <div class="col-md-4"><input type="search" class="form-control" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Search name or email" aria-label="Search users"></div>
  <div class="col-6 col-md-3">
    <select class="form-select" name="role" aria-label="Filter by role">
      <option value="">All roles</option>
      <?php foreach (User::ROLES as $value => $label): ?><option value="<?= $value ?>"<?= $role === $value ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-3">
    <select class="form-select" name="status" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach ($pills as $value => [, , $label]): ?><option value="<?= $value ?>"<?= $status === $value ? ' selected' : '' ?>><?= ucfirst($label) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button></div>
</form>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($users === []): ?>
          <tr><td colspan="5" class="text-center text-body-secondary py-4">No users match your search.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
          <?php
            $id    = (int) $u['user_id'];
            $self  = $id === Auth::id();
            $muted = $u['is_active'] ? '' : ' class="text-body-secondary"';
            [$class, $icon, $label] = $pills[$u['state']];

            $confirm = fn (string $what): array => [
                'data-bs-toggle' => 'modal', 'data-bs-target' => "#{$what}Modal", 'data-name' => $u['full_name'],
                'data-action' => url("/admin/users/$id/$what"), 'data-bookings' => $u['upcoming_bookings'], 'data-has-equipment' => (int) $u['has_equipment'],
            ];
            $edit = ['label' => 'Edit', 'icon' => 'bi-pencil-square', 'attrs' => [
                'data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#userPanel', 'data-item' => json_encode([
                    'action' => url("/admin/users/$id"), 'full_name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role_name'], 'self' => $self,
                    'faculty_id' => $u['faculty_id'], 'year_of_study' => $u['year_of_study'], 'specialization' => $u['specialization'],
                    'scope' => explode(',', (string) $u['scope_ids']), 'owns' => explode(',', (string) $u['owned_ids']),
                ]),
            ]];
            $labUser = in_array($u['role_name'], Auth::LAB_USER_ROLES, true);
            $viewLink = $labUser ? [['label' => 'View qualifications', 'icon' => 'bi-patch-check', 'href' => url("/admin/users/$id/qualifications")]] : [];
            $owned   = $u['owned_ids'] === null ? 0 : substr_count($u['owned_ids'], ',') + 1;
            $details = match (true) {
                $labUser                         => profile_text($u) ?: 'No academic profile yet',
                $u['role_name'] === 'TECHNICIAN' => ($u['scope_names'] ?? 'No scope yet') . ($owned ? " · owns $owned" : ''),
                default                          => '',
            };
            $actions = match (true) {
                $self                 => [$edit],
                (bool) $u['is_active'] => [
                    $edit, ...$viewLink,
                    ['label' => 'Reset password', 'icon' => 'bi-key', 'attrs' => $confirm('reset')],
                    'divider',
                    ['label' => 'Deactivate', 'icon' => 'bi-person-dash', 'danger' => true, 'attrs' => $confirm('deactivate')],
                ],
                default => [...$viewLink, ['label' => 'Reactivate', 'icon' => 'bi-person-check', 'form' => "reactivate-$id"]],
            };
          ?>
          <tr>
            <td<?= $muted ?>><?= e($u['full_name']) ?><?= $self ? ' <span class="text-body-secondary small">(you)</span>' : '' ?></td>
            <td<?= $muted ?>><?= e($u['email']) ?></td>
            <td<?= $muted ?>><?= e(User::ROLES[$u['role_name']]) ?><?php if ($details !== ''): ?><div class="small text-body-secondary"><?= e($details) ?></div><?php endif; ?></td>
            <td class="col-fit"><span class="status <?= $class ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i><?= $label ?></span></td>
            <td class="text-end text-nowrap">
              <?php if (!$u['is_active']): ?><form id="reactivate-<?= $id ?>" method="post" action="<?= url("/admin/users/$id/reactivate") ?>"><?= Csrf::field() ?></form><?php endif; ?>
              <?= action_menu($actions, 'Actions for ' . $u['full_name']) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New / Edit user: form that slides in from the right -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="userPanel" aria-labelledby="userPanelTitle" method="post" novalidate
      data-add-action="<?= url('/admin/users') ?>" action="<?= url('/admin/users' . ($isEdit ? "/$editingId" : '')) ?>">
  <?= Csrf::field() ?>
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="userPanelTitle"><?= $isEdit ? 'Edit user' : 'New user' ?></h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <div class="mb-3"><label for="fullName" class="form-label req">Full name</label>
      <input type="text" class="form-control<?= $invalid('full_name') ?>" id="fullName" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required>
      <?= $message('full_name') ?></div>
    <div class="mb-3"><label for="userEmail" class="form-label req">Email</label>
      <input type="email" class="form-control<?= $invalid('email') ?>" id="userEmail" name="email" value="<?= e($form['email']) ?>" maxlength="150" required>
      <?= $message('email') ?></div>
    <div class="mb-3"><label for="userRole" class="form-label req">Role</label>
      <select class="form-select<?= $invalid('role') ?>" id="userRole" name="role" required<?= $editingId === Auth::id() ? ' disabled' : '' ?>>
        <option value="">Select role…</option>
        <?php foreach (User::ROLES as $value => $label): ?><option value="<?= $value ?>"<?= $form['role'] === $value ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select>
      <?= $message('role') ?>
      <div class="form-text" data-for="self"<?= $editingId === Auth::id() ? '' : ' hidden' ?>>You can't change your own role.</div>
      <div class="form-text" data-for="edit"<?= $isEdit && $editingId !== Auth::id() ? '' : ' hidden' ?>>Changing a Researcher or Student to a staff role cancels their upcoming bookings.</div></div>

    <?php require APP_ROOT . '/app/Views/partials/profile-fields.php'; ?>

    <!-- Technician scope (FR-47) and ownership (FR-48) -->
    <div class="mb-3" data-for-roles="TECHNICIAN"<?= $form['role'] === 'TECHNICIAN' ? '' : ' hidden' ?>>
      <fieldset class="mb-3">
        <legend class="form-label req fs-6">Equipment categories</legend>
        <p class="small text-body-secondary mb-2">The Technician sets the status of this equipment and grants qualifications for it.</p>
        <div class="row row-cols-2 g-1">
          <?php foreach ($categories as $id => $name): ?>
            <div class="col"><div class="form-check">
              <input class="form-check-input" type="checkbox" name="scope[]" value="<?= $id ?>" id="scope-<?= $id ?>"<?= in_array($id, $form['scope'], true) ? ' checked' : '' ?>>
              <label class="form-check-label" for="scope-<?= $id ?>"><?= e($name) ?></label></div></div>
          <?php endforeach; ?>
        </div>
        <?php if (isset($errors['scope'])): ?><div class="invalid-feedback d-block"><?= e($errors['scope']) ?></div><?php endif; ?>
      </fieldset>
      <fieldset>
        <legend class="form-label fs-6">Owned equipment <span class="text-body-secondary">(optional)</span></legend>
        <p class="small text-body-secondary mb-2">Only owners decide users' requests for an item.</p>
        <?php foreach ($equipment as $eq): $eqId = $eq['equipment_id']; ?>
          <div class="form-check" data-category="<?= $eq['category_id'] ?>">
            <input class="form-check-input" type="checkbox" name="owns[]" value="<?= $eqId ?>" id="own-<?= $eqId ?>"<?= in_array($eqId, $form['owns'], true) ? ' checked' : '' ?>>
            <label class="form-check-label" for="own-<?= $eqId ?>"><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?></label></div>
        <?php endforeach; ?>
        <p class="small text-body-secondary mb-0" id="noOwnable">There is no equipment in the chosen categories.</p>
      </fieldset>
    </div>
    <p class="small text-body-secondary mb-0" data-for="new"<?= $isEdit ? ' hidden' : '' ?>>The system creates a temporary password and shows it to you after you save.</p>
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>

<?php foreach ([
    ['reset', 'Reset password?', 'gets a new temporary password. The current password stops working straight away.', 'btn-primary', 'Reset password'],
    ['deactivate', 'Deactivate this account?', 'will be signed out and can no longer sign in. You can reactivate the account later.', 'btn-danger', 'Deactivate'],
] as [$key, $heading, $text, $button, $label]): ?>
  <div class="modal fade" id="<?= $key ?>Modal" tabindex="-1" aria-labelledby="<?= $key ?>Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="">
        <?= Csrf::field() ?>
        <div class="modal-header"><h2 class="modal-title h5" id="<?= $key ?>Title"><?= $heading ?></h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <p class="mb-0"><strong data-field="name"></strong> <?= $text ?></p>
          <?php if ($key === 'deactivate'): ?><div class="alert alert-warning mt-3 mb-0" data-field="warning"></div><?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
          <button type="submit" class="btn <?= $button ?>"><?= $label ?></button></div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<script>
  document.querySelectorAll('#resetModal, #deactivateModal').forEach(function (modal) {
    modal.addEventListener('show.bs.modal', function (event) {
      const data = event.relatedTarget.dataset, n = Number(data.bookings);
      this.querySelector('form').action = data.action;
      this.querySelector('[data-field="name"]').textContent = data.name;
      const warning = this.querySelector('[data-field="warning"]');
      if (warning) {
        const text = [];
        if (n > 0) text.push(n + (n === 1 ? ' upcoming booking' : ' upcoming bookings') + ' will be cancelled.');
        if (data.hasEquipment === '1') text.push('They still have equipment. A Technician can record its return later.');
        warning.hidden = text.length === 0;
        warning.textContent = text.join(' ');
      }
    });
  });

  // Only equipment in the chosen categories can be owned (BR-13)
  function showOwnable() {
    const scope = [...document.querySelectorAll('[name="scope[]"]:checked')].map(c => c.value);
    let shown = 0;
    document.querySelectorAll('#userPanel [data-category]').forEach(function (row) {
      row.hidden = !scope.includes(row.dataset.category);
      if (row.hidden) row.querySelector('input').checked = false; else shown++;
    });
    document.getElementById('noOwnable').hidden = shown > 0;
  }
  document.querySelectorAll('[name="scope[]"]').forEach(c => c.addEventListener('change', showOwnable));
  showOwnable();

  // One form for New and Edit: fill it for the button that opened it
  document.getElementById('userPanel').addEventListener('show.bs.offcanvas', function (event) {
    if (!event.relatedTarget) return;          // opened after an error: keep the values and messages
    const item = event.relatedTarget.dataset.item ? JSON.parse(event.relatedTarget.dataset.item) : null;
    const f = this.elements;
    this.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    this.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
    this.setAttribute('action', item ? item.action : this.dataset.addAction);
    f['full_name'].value = item ? item.full_name : '';
    f['email'].value     = item ? item.email : '';
    f['role'].value      = item ? item.role : '';
    f['role'].disabled   = !!item && item.self;
    ['faculty_id', 'year_of_study', 'specialization'].forEach(n => f[n].value = item && item[n] ? item[n] : '');
    ['scope', 'owns'].forEach(n => this.querySelectorAll('[name="' + n + '[]"]').forEach(c => c.checked = !!item && item[n].includes(c.value)));
    showOwnable();
    showRoleSections(this);
    this.querySelector('[data-for="self"]').hidden = !(item && item.self);
    this.querySelector('[data-for="edit"]').hidden = !item || item.self;
    this.querySelector('[data-for="new"]').hidden  = !!item;
    document.getElementById('userPanelTitle').textContent = item ? 'Edit user' : 'New user';
    this.querySelector('[type="submit"]').textContent = item ? 'Save changes' : 'Create user';
  });
  <?php if ($errors !== []): ?>
  window.addEventListener('load', () => bootstrap.Offcanvas.getOrCreateInstance('#userPanel').show());
  <?php endif; ?>
</script>
