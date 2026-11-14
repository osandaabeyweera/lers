<h1 class="h3 page-title mb-3">Equipment status</h1>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Tag</th><th>Equipment</th><th>Location</th><th>Status</th><th>Future bookings</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <tr><td class="fw-semibold">SP-01</td><td>Spectrophotometer</td><td>Lab B-204</td><td><span class="status status-available"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>available</span></td><td>6</td><td class="text-end"><button class="btn btn-sm btn-outline-warning text-warning-emphasis" data-bs-toggle="modal" data-bs-target="#maintModal">Set Maintenance</button></td></tr>
        <tr><td class="fw-semibold">PC-03</td><td>PCR Thermocycler</td><td>Lab B-110</td><td><span class="status status-available"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>available</span></td><td>3</td><td class="text-end"><button class="btn btn-sm btn-outline-warning text-warning-emphasis" data-bs-toggle="modal" data-bs-target="#maintModal">Set Maintenance</button></td></tr>
        <tr><td class="fw-semibold">CF-02</td><td>Centrifuge</td><td>Lab B-110</td><td><span class="status status-maintenance"><i class="bi bi-wrench-adjustable" aria-hidden="true"></i>maintenance</span></td><td>0</td><td class="text-end"><form method="post" class="d-inline"><button class="btn btn-sm btn-primary" name="action" value="available">Set Available</button></form></td></tr>
        <tr><td class="fw-semibold">FM-01</td><td>Fluorescence Microscope</td><td>Lab C-012</td><td><span class="status status-available"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>available</span></td><td>4</td><td class="text-end"><button class="btn btn-sm btn-outline-warning text-warning-emphasis" data-bs-toggle="modal" data-bs-target="#maintModal">Set Maintenance</button></td></tr>
      </tbody>
    </table>
  </div>
</div>
<p class="small text-body-secondary mt-2"><i class="bi bi-info-circle me-1"></i>Technicians change status only. Adding, editing and retiring equipment belongs to the Administrator.</p>

<div class="modal fade" id="maintModal" tabindex="-1" aria-labelledby="maintTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#">
      <div class="modal-header"><h2 class="modal-title h5" id="maintTitle">Set SP-01 to Maintenance?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>6 future reservations</strong> (confirmed or pending) will be cancelled with the reason “Equipment under maintenance”.</div></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-warning" name="action" value="maintenance">Confirm</button></div>
    </form>
  </div>
</div>
