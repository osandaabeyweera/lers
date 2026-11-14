<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 page-title mb-0">Usage report: scheduled vs actual</h1>
  <a class="btn btn-outline-primary" href="#"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
</div>
<form class="card card-body shadow-sm mb-3" method="get" action="#">
  <div class="row g-2 align-items-end">
    <div class="col-sm-6 col-md-3"><label for="from" class="form-label small fw-semibold req">From</label>
      <input type="date" class="form-control" id="from" name="from" value="2026-09-01" min="2025-01-01" max="2026-10-20" required></div>
    <div class="col-sm-6 col-md-3"><label for="to" class="form-label small fw-semibold req">To</label>
      <input type="date" class="form-control" id="to" name="to" value="2026-09-30" min="2025-01-01" max="2026-10-20" required></div>
    <div class="col-sm-6 col-md-3"><label for="group" class="form-label small fw-semibold">Group by</label>
      <select class="form-select" id="group" name="group"><option selected>Equipment</option><option>Role</option></select></div>
    <div class="col-sm-6 col-md-3 d-grid"><button class="btn btn-primary" type="submit"><i class="bi bi-play-fill me-1"></i>Run report</button></div>
  </div>
  <div class="form-text">The range may be at most one year, and “From” must not be after “To”.</div>
</form>
<div class="row g-3 mb-3">
  <div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-calendar-check me-1"></i>Scheduled hours</div><div class="stat-value">212.0</div></div></div></div><div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-stopwatch me-1"></i>Actual hours</div><div class="stat-value">171.5</div></div></div></div><div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-speedometer2 me-1"></i>Utilisation</div><div class="stat-value">81%</div></div></div></div><div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-person-x me-1"></i>No-shows</div><div class="stat-value">9</div></div></div></div><div class="col-6 col-md"><div class="card shadow-sm stat-tile h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-exclamation-circle me-1"></i>Not checked out</div><div class="stat-value">2</div></div></div></div>
</div>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th class="text-end">Scheduled h</th><th class="text-end">Actual h</th><th style="width:28%">Utilisation</th><th class="text-end">No-shows</th><th class="text-end">Not checked out</th></tr></thead>
      <tbody>
        <tr><td>Spectrophotometer SP-01</td><td class="text-end">64.0</td><td class="text-end">58.5</td><td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="91" aria-valuemin="0" aria-valuemax="100" aria-label="Utilisation"><div class="progress-bar bg-success" style="width:91%"></div></div><span class="small fw-semibold">91%</span></div></td><td class="text-end">1</td><td class="text-end">0</td></tr>
        <tr><td>PCR Thermocycler PC-03</td><td class="text-end">72.5</td><td class="text-end">51.0</td><td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100" aria-label="Utilisation"><div class="progress-bar bg-warning" style="width:70%"></div></div><span class="small fw-semibold">70%</span></div></td><td class="text-end">5</td><td class="text-end">1</td></tr>
        <tr><td>Fluorescence Microscope FM-01</td><td class="text-end">40.0</td><td class="text-end">37.0</td><td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="92" aria-valuemin="0" aria-valuemax="100" aria-label="Utilisation"><div class="progress-bar bg-success" style="width:92%"></div></div><span class="small fw-semibold">92%</span></div></td><td class="text-end">1</td><td class="text-end">1</td></tr>
        <tr><td>Centrifuge CF-02</td><td class="text-end">35.5</td><td class="text-end">25.0</td><td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100" aria-label="Utilisation"><div class="progress-bar bg-warning" style="width:70%"></div></div><span class="small fw-semibold">70%</span></div></td><td class="text-end">2</td><td class="text-end">0</td></tr>
      </tbody>
    </table>
  </div>
</div>
