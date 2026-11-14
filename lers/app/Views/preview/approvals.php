<div class="d-flex align-items-center gap-2 mb-3">
  <h1 class="h3 page-title mb-0">Approval queue</h1><span class="badge rounded-pill text-bg-warning">3 pending</span>
</div>
<p class="text-body-secondary small">Requests for approval-flagged equipment, earliest start first. Requests not decided before their start time expire automatically.</p>
<div class="card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <div class="flex-grow-1">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1"><h2 class="h6 mb-0">Fluorescence Microscope FM-01</h2><span class="status status-pending"><i class="bi bi-hourglass-split" aria-hidden="true"></i>pending approval</span></div>
      <div><i class="bi bi-calendar-event me-1"></i>Thu 22 Oct · 13:00 – 14:00</div>
      <div class="small text-body-secondary"><i class="bi bi-person me-1"></i>N. Perera (Researcher) · requested 20 Oct 09:12</div>
      <div class="small mt-1"><span class="fw-semibold">Purpose:</span> Imaging of stained tissue samples for MSc project</div>
    </div>
    <div class="d-flex gap-2">
      <form method="post" action="#" class="m-0"><input type="hidden" name="reservation_id" value="1051">
        <button class="btn btn-success" name="action" value="approve"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
      <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg me-1"></i>Reject</button>
    </div>
  </div>
</div>
<div class="card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <div class="flex-grow-1">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1"><h2 class="h6 mb-0">Rotary Evaporator RE-02</h2><span class="status status-pending"><i class="bi bi-hourglass-split" aria-hidden="true"></i>pending approval</span></div>
      <div><i class="bi bi-calendar-event me-1"></i>Fri 23 Oct · 09:00 – 11:00</div>
      <div class="small text-body-secondary"><i class="bi bi-person me-1"></i>K. Silva (Student) · requested 20 Oct 10:40</div>
      <div class="small mt-1"><span class="fw-semibold">Purpose:</span> Solvent removal for final-year lab practical</div>
    </div>
    <div class="d-flex gap-2">
      <form method="post" action="#" class="m-0"><input type="hidden" name="reservation_id" value="1053">
        <button class="btn btn-success" name="action" value="approve"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
      <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg me-1"></i>Reject</button>
    </div>
  </div>
</div>
<div class="card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <div class="flex-grow-1">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1"><h2 class="h6 mb-0">Fluorescence Microscope FM-01</h2><span class="status status-pending"><i class="bi bi-hourglass-split" aria-hidden="true"></i>pending approval</span></div>
      <div><i class="bi bi-calendar-event me-1"></i>Mon 26 Oct · 10:00 – 12:00</div>
      <div class="small text-body-secondary"><i class="bi bi-person me-1"></i>M. Dias (Researcher) · requested 20 Oct 11:05</div>
      <div class="small mt-1"><span class="fw-semibold">Purpose:</span> Live-cell imaging</div>
    </div>
    <div class="d-flex gap-2">
      <form method="post" action="#" class="m-0"><input type="hidden" name="reservation_id" value="1057">
        <button class="btn btn-success" name="action" value="approve"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
      <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg me-1"></i>Reject</button>
    </div>
  </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#">
      <div class="modal-header"><h2 class="modal-title h5" id="rejectTitle">Reject reservation</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p class="small text-body-secondary mb-3">#1053 · K. Silva · Rotary Evaporator RE-02 · Fri 23 Oct 09:00 – 11:00</p>
        <label for="reason" class="form-label req">Reason for rejection</label>
        <textarea class="form-control" id="reason" name="rejection_reason" rows="3" minlength="5" maxlength="255" required aria-describedby="reasonHelp"></textarea>
        <div id="reasonHelp" class="form-text">Required. The requester sees this reason on their dashboard (max 255 characters).</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger" name="action" value="reject">Reject request</button></div>
    </form>
  </div>
</div>
