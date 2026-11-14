<h1 class="h3 page-title mb-3">Qualification management</h1>
<form class="card card-body shadow-sm mb-3" method="get" action="#">
  <div class="row g-2 align-items-end">
    <div class="col-md-5">
      <label for="user" class="form-label small fw-semibold req">Lab user</label>
      <select id="user" name="user_id" class="form-select" required>
        <option value="">Select a Researcher or Student…</option>
        <option selected>K. Silva (Student) · ksilva@uni.lk</option><option>N. Perera (Researcher) · nperera@uni.lk</option><option>M. Dias (Researcher) · mdias@uni.lk</option>
      </select>
    </div>
    <div class="col-md-4">
      <label for="cat" class="form-label small fw-semibold">Equipment category</label>
      <select id="cat" name="category" class="form-select"><option>All categories</option><option>Analytical</option><option>Imaging</option></select>
    </div>
    <div class="col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Show</button></div>
  </div>
</form>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th>Status</th><th>Granted by</th><th>Date</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <tr><td>Spectrophotometer SP-01</td><td class="col-fit"><span class="status status-qualified"><i class="bi bi-patch-check-fill" aria-hidden="true"></i>qualified</span></td><td>R. Fernando</td><td>02 Sep 2026</td>
            <td class="text-end"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#revokeModal"><i class="bi bi-x-octagon" aria-hidden="true"></i>Revoke qualification</button></li></ul></div></td></tr>
        <tr><td>PCR Thermocycler PC-03</td><td class="col-fit"><span class="status status-qualified"><i class="bi bi-patch-check-fill" aria-hidden="true"></i>qualified</span></td><td>R. Fernando</td><td>10 Sep 2026</td>
            <td class="text-end"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#revokeModal"><i class="bi bi-x-octagon" aria-hidden="true"></i>Revoke qualification</button></li></ul></div></td></tr>
        <tr><td>Fluorescence Microscope FM-01</td><td class="col-fit"><span class="status status-not-qualified"><i class="bi bi-dash-circle" aria-hidden="true"></i>not qualified</span></td><td class="text-body-secondary">—</td><td class="text-body-secondary">—</td>
            <td class="text-end"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-patch-check" aria-hidden="true"></i>Grant qualification</button></form></li></ul></div></td></tr>
        <tr><td>Rotary Evaporator RE-02</td><td class="col-fit"><span class="status status-revoked"><i class="bi bi-x-octagon-fill" aria-hidden="true"></i>revoked</span></td><td class="text-body-secondary">R. Fernando</td><td class="text-body-secondary">revoked 30 Sep 2026</td>
            <td class="text-end"><div class="dropdown lers-actions"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions" data-bs-popper-config='{"strategy":"fixed"}'>Actions</button><ul class="dropdown-menu dropdown-menu-end"><li><form method="post" action="#"><button type="submit" class="dropdown-item"><i class="bi bi-patch-check" aria-hidden="true"></i>Grant qualification</button></form></li></ul></div></td></tr>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="revokeModal" tabindex="-1" aria-labelledby="revokeTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#">
      <div class="modal-header"><h2 class="modal-title h5" id="revokeTitle">Revoke qualification?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p class="mb-2"><strong>K. Silva</strong> · PCR Thermocycler PC-03</p>
        <div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>2 future reservations</strong> for this equipment will be cancelled and shown on the user's dashboard.</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger" name="action" value="revoke">Revoke &amp; cancel 2 bookings</button></div>
    </form>
  </div>
</div>
