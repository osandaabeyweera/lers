<h1 class="h3 page-title mb-3">User accounts</h1>
<div class="row g-4">
  <div class="col-xl-8">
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
            <tr><td class="text-nowrap">N. Perera</td><td>nperera@uni.lk</td><td>Researcher</td><td><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary">Edit</button> <button class="btn btn-sm btn-outline-secondary">Reset password</button> <button class="btn btn-sm btn-outline-danger">Deactivate</button></td></tr>
            <tr><td class="text-nowrap">K. Silva</td><td>ksilva@uni.lk</td><td>Student</td><td><span class="status status-must-reset"><i class="bi bi-key-fill" aria-hidden="true"></i>must reset</span></td><td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary">Edit</button> <button class="btn btn-sm btn-outline-danger">Deactivate</button></td></tr>
            <tr><td class="text-nowrap">R. Fernando</td><td>rfernando@uni.lk</td><td>Technician</td><td><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span></td><td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary">Edit</button> <button class="btn btn-sm btn-outline-secondary">Reset password</button> <button class="btn btn-sm btn-outline-danger">Deactivate</button></td></tr>
            <tr><td class="text-nowrap text-body-secondary">A. Jayasinghe</td><td class="text-body-secondary">ajay@uni.lk</td><td class="text-body-secondary">Student</td><td><span class="status status-deactivated"><i class="bi bi-slash-circle" aria-hidden="true"></i>deactivated</span></td><td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary">Reactivate</button></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <form class="card shadow-sm" method="post" action="#">
      <div class="card-header"><i class="bi bi-person-plus me-1"></i>New user</div>
      <div class="card-body">
        <div class="mb-3"><label for="fullName" class="form-label req">Full name</label>
          <input type="text" class="form-control" id="fullName" name="full_name" minlength="2" maxlength="100" required></div>
        <div class="mb-3"><label for="newEmail" class="form-label req">Email</label>
          <!-- Error state as returned by the server: e-mail must be unique -->
          <input type="email" class="form-control is-invalid" id="newEmail" name="email" maxlength="150" value="nperera@uni.lk" aria-describedby="emailFeedback" required>
          <div id="emailFeedback" class="invalid-feedback">An account with this email already exists.</div></div>
        <div class="mb-3"><label for="role" class="form-label req">Role</label>
          <select class="form-select" id="role" name="role" required>
            <option value="" selected disabled>Select role…</option><option>Administrator</option><option>Technician</option><option>Researcher</option><option>Student</option>
          </select></div>
        <div class="mb-3"><label for="tempPw" class="form-label">Temporary password</label>
          <input type="text" class="form-control font-monospace" id="tempPw" value="Generated on save" readonly aria-describedby="tempHelp">
          <div id="tempHelp" class="form-text">Created by the system. The user must change it at first sign-in.</div></div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Create user</button><button class="btn btn-outline-secondary" type="reset">Cancel</button></div>
      </div>
    </form>
  </div>
</div>
