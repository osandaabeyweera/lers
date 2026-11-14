<?php
use App\Core\Auth;
/** @var array $qualifications */
$user = Auth::user();
?>
<h1 class="h3 page-title mb-3">Welcome, <?= e($user['name']) ?></h1>

<?php if (Auth::isLabUser()): ?>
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
  </div>

  <h2 class="h5 mb-3" id="qualifications">My qualifications</h2>
  <?php if ($qualifications === []): ?>
    <p class="text-body-secondary">You are not qualified for any equipment yet. A Technician grants qualifications after your training.</p>
  <?php else: ?>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($qualifications as $q): ?>
        <span class="status status-qualified"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><?= e($q['name']) ?> <?= e($q['asset_tag']) ?></span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php elseif (Auth::role() === 'ADMIN'): ?>
  <div class="row g-3">
    <?php foreach ([
        ['/admin/equipment', 'bi-box-seam',  'Equipment',      'Add, edit and retire laboratory equipment.'],
        ['/admin/approvals', 'bi-inbox',     'Approval Queue', 'Approve or reject bookings for flagged equipment.'],
        ['/admin/users',     'bi-people',    'Users',          'Create and manage user accounts.'],
        ['/admin/reports',   'bi-bar-chart', 'Usage Reports',  'Scheduled vs actual use and no-shows.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-3">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>
  <div class="row g-3">
    <?php foreach ([
        ['/tech/qualifications',   'bi-patch-check', 'Qualifications',   'Grant or revoke equipment qualifications.'],
        ['/tech/equipment-status', 'bi-tools',       'Equipment Status', 'Switch equipment between Available and Maintenance.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-4">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
