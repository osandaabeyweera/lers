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
        <tr><td class="text-nowrap">N. Perera</td><td>nperera@uni.lk</td><td>Researcher</td><td><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for N. Perera" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-key" aria-hidden="true"></i>Reset password</button></form></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap">K. Silva</td><td>ksilva@uni.lk</td><td>Student</td><td><span class="status status-must-reset"><i class="bi bi-key-fill" aria-hidden="true"></i>must reset</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for K. Silva" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap">R. Fernando</td><td>rfernando@uni.lk</td><td>Technician</td><td><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for R. Fernando" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#userPanel" data-mode="edit"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></li><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-key" aria-hidden="true"></i>Reset password</button></form></li><li><hr class="dropdown-divider"></li><li><form method="post" action="#"><button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-dash" aria-hidden="true"></i>Deactivate</button></form></li></ul></div></td></tr>
        <tr><td class="text-nowrap text-body-secondary">A. Jayasinghe</td><td class="text-body-secondary">ajay@uni.lk</td><td class="text-body-secondary">Student</td><td><span class="status status-deactivated"><i class="bi bi-slash-circle" aria-hidden="true"></i>deactivated</span></td><td class="text-end text-nowrap"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for A. Jayasinghe" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-person-check" aria-hidden="true"></i>Reactivate</button></form></li></ul></div></td></tr>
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
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">Create user</button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>
<script>
  document.getElementById('userPanel').addEventListener('show.bs.offcanvas', function (event) {
    const edit = event.relatedTarget && event.relatedTarget.dataset.mode === 'edit';
    document.getElementById('userPanelTitle').innerHTML = edit
      ? '<i class="bi bi-pencil-square me-1"></i>Edit user' : '<i class="bi bi-person-plus me-1"></i>New user';
    this.querySelector('[type="submit"]').textContent = edit ? 'Save changes' : 'Create user';
  });
</script>
