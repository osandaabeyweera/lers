<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">User accounts</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="add">
    <i class="bi bi-person-plus me-1"></i>New user
  </button>
</div>
<form class="row g-2 mb-3" method="get" action="#" role="search">
  <div class="col-md-4"><input type="search" class="form-control" name="q" maxlength="100" placeholder="Search name or email" aria-label="Search users"></div>
  <div class="col-6 col-md-3"><select class="form-select" name="role" aria-label="Filter by role"><option value="">All roles</option><option>Administrator</option><option>Technician</option><option>Researcher</option><option>Student</option></select></div>
  <div class="col-6 col-md-3"><select class="form-select" name="status" aria-label="Filter by status"><option value="">All statuses</option><option>Active</option><option>Must reset</option><option>Deactivated</option></select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
</form>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <tr><td class="text-nowrap">N. Perera</td><td>nperera@uni.lk</td><td>Researcher<div class="small text-body-secondary">Science · Analytical chemistry</div></td><td class="col-fit"><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for N. Perera" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit" data-name="N. Perera" data-email="nperera@uni.lk" data-role="Researcher" data-faculty="Science" data-specialization="Analytical chemistry"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-key" aria-hidden="true"></i>Reset password</button></form></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap">K. Silva</td><td>ksilva@uni.lk</td><td>Student<div class="small text-body-secondary">Science · Year 3 · Biochemistry</div></td><td class="col-fit"><span class="status status-must-reset"><i class="bi bi-key-fill" aria-hidden="true"></i>must reset</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for K. Silva" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit" data-name="K. Silva" data-email="ksilva@uni.lk" data-role="Student" data-faculty="Science" data-year="3" data-specialization="Biochemistry"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap">R. Fernando</td><td>rfernando@uni.lk</td><td>Technician<div class="small text-body-secondary">Scope: Separation, Spectroscopy · owns 1</div></td><td class="col-fit"><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for R. Fernando" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit" data-name="R. Fernando" data-email="rfernando@uni.lk" data-role="Technician" data-scope="Separation,Spectroscopy" data-owns="CF"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-key" aria-hidden="true"></i>Reset password</button></form></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap text-body-secondary">A. Jayasinghe</td><td class="text-body-secondary">ajay@uni.lk</td><td class="text-body-secondary">Student</td><td class="col-fit"><span class="status status-deactivated"><i class="bi bi-slash-circle" aria-hidden="true"></i>deactivated</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for A. Jayasinghe" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-person-check" aria-hidden="true"></i>Reactivate</button></form></li></ul></div></td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- New / Edit user: form that slides in from the right -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="userPanel" aria-labelledby="userPanelTitle" method="post" action="#">
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="userPanelTitle"><i class="bi bi-person-plus me-1"></i>New user</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <div class="mb-3"><label for="fullName" class="form-label req">Full name</label>
      <input type="text" class="form-control" id="fullName" name="full_name" minlength="2" maxlength="100" required></div>
    <div class="mb-3"><label for="newEmail" class="form-label req">Email</label>
      <input type="email" class="form-control" id="newEmail" name="email" maxlength="150" required></div>
    <div class="mb-3"><label for="role" class="form-label req">Role</label>
      <select class="form-select" id="role" name="role" required>
        <option value="" selected disabled>Select role…</option><option>Administrator</option><option>Technician</option><option>Researcher</option><option>Student</option>
      </select></div>
    <div class="mb-3"><label for="tempPw" class="form-label">Temporary password</label>
      <input type="text" class="form-control font-monospace" id="tempPw" value="Generated on save" readonly aria-describedby="tempHelp">
      <div id="tempHelp" class="form-text">Created by the system. The user must change it at first sign-in.</div></div>

    <!-- CR-02 / FR-41: academic profile, used by the default access rules (Researchers and Students) -->
    <fieldset class="border rounded p-3 mb-3 d-none" data-for-roles="Researcher Student">
      <legend class="float-none w-auto px-1 fs-6 fw-semibold mb-0">Academic profile</legend>
      <div class="mb-3"><label for="faculty" class="form-label req">Faculty</label>
        <select class="form-select" id="faculty" name="faculty">
          <option value="">Select faculty…</option><option>Science</option><option>Engineering</option><option>Medicine</option><option>Computing</option>
        </select></div>
      <div class="mb-3" data-for-roles="Student"><label for="year" class="form-label req">Year of study</label>
        <select class="form-select" id="year" name="year_of_study"><option value="">Select year…</option><option value="1">Year 1</option><option value="2">Year 2</option><option value="3">Year 3</option><option value="4">Year 4</option></select></div>
      <div><label for="specialization" class="form-label">Specialization</label>
        <input type="text" class="form-control" id="specialization" name="specialization" maxlength="100" placeholder="Biochemistry"></div>
      <div class="form-text mt-2"><i class="bi bi-diagram-3 me-1"></i>Default equipment for this profile is granted at the user's first sign-in.</div>
    </fieldset>

    <!-- CR-02 / FR-47, FR-48: technician scope and optional ownership -->
    <fieldset class="border rounded p-3 mb-3 d-none" data-for-roles="Technician">
      <legend class="float-none w-auto px-1 fs-6 fw-semibold mb-0">Technician scope</legend>
      <p class="small text-body-secondary mb-2">Equipment categories this Technician looks after. They can set equipment in these categories to Available or Maintenance, and grant or revoke qualifications for it.</p>
      <div class="row row-cols-2 g-1 mb-3" id="scopeList">
        <?php foreach (EQUIPMENT_CATEGORIES as $cat): ?>
          <div class="col"><div class="form-check">
            <input class="form-check-input" type="checkbox" name="scope[]" value="<?= e($cat) ?>" id="scope-<?= e($cat) ?>">
            <label class="form-check-label" for="scope-<?= e($cat) ?>"><?= e($cat) ?></label>
          </div></div>
        <?php endforeach; ?>
      </div>

      <div class="fw-semibold small mb-1">Equipment ownership <span class="fw-normal text-body-secondary">(optional)</span></div>
      <p class="small text-body-secondary mb-2">Only an owner can approve users' qualification requests for that equipment.</p>
      <div id="ownershipList">
        <?php foreach ($equipment as $eq): ?>
          <div class="form-check d-none" data-category="<?= e($eq['category']) ?>">
            <input class="form-check-input" type="checkbox" name="owns[]" value="<?= (int) $eq['equipment_id'] ?>" id="own-<?= (int) $eq['equipment_id'] ?>" data-tag="<?= e($eq['asset_tag']) ?>">
            <label class="form-check-label" for="own-<?= (int) $eq['equipment_id'] ?>"><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?> <span class="text-body-secondary small">· <?= e($eq['category']) ?></span></label>
          </div>
        <?php endforeach; ?>
        <p class="small text-body-secondary fst-italic mb-0" id="ownershipEmpty">Select a category above to see its equipment.</p>
      </div>
    </fieldset>
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">Create user</button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>
<script>
  (function () {
    const panel = document.getElementById('userPanel');
    const f = panel.elements;

    // Show the sections that belong to the chosen role
    function showRoleSections() {
      const role = f['role'].value;
      panel.querySelectorAll('[data-for-roles]').forEach(el =>
        el.classList.toggle('d-none', !el.dataset.forRoles.split(' ').includes(role)));
    }
    // Ownership list only shows equipment in the selected scope categories (BR-13)
    function showOwnership() {
      const scope = [...panel.querySelectorAll('[name="scope[]"]:checked')].map(c => c.value);
      let shown = 0;
      panel.querySelectorAll('#ownershipList [data-category]').forEach(row => {
        const inScope = scope.includes(row.dataset.category);
        row.classList.toggle('d-none', !inScope);
        if (!inScope) row.querySelector('input').checked = false;
        shown += inScope ? 1 : 0;
      });
      document.getElementById('ownershipEmpty').classList.toggle('d-none', shown > 0);
    }

    f['role'].addEventListener('change', showRoleSections);
    panel.querySelectorAll('[name="scope[]"]').forEach(c => c.addEventListener('change', showOwnership));

    panel.addEventListener('show.bs.offcanvas', function (event) {
      const d = (event.relatedTarget && event.relatedTarget.dataset.mode === 'edit') ? event.relatedTarget.dataset : null;
      document.getElementById('userPanelTitle').innerHTML = d
        ? '<i class="bi bi-pencil-square me-1"></i>Edit user' : '<i class="bi bi-person-plus me-1"></i>New user';
      panel.querySelector('[type="submit"]').textContent = d ? 'Save changes' : 'Create user';

      f['full_name'].value      = d ? d.name : '';
      f['email'].value          = d ? d.email : '';
      f['role'].value           = d ? d.role : '';
      f['faculty'].value        = d && d.faculty ? d.faculty : '';
      f['year_of_study'].value  = d && d.year ? d.year : '';
      f['specialization'].value = d && d.specialization ? d.specialization : '';
      const scope = d && d.scope ? d.scope.split(',') : [];
      panel.querySelectorAll('[name="scope[]"]').forEach(c => c.checked = scope.includes(c.value));
      showOwnership();
      panel.querySelectorAll('[name="owns[]"]').forEach(c =>
        c.checked = !!(d && d.owns) && !c.closest('[data-category]').classList.contains('d-none') && c.dataset.tag.startsWith(d.owns));
      showRoleSections();
    });
  })();
</script>
