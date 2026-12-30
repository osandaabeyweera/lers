<?php
use App\Core\Auth;
$user = Auth::user();
?>
<h1 class="h3 page-title mb-3">Welcome, <?= e($user['name']) ?></h1>

<?php if (Auth::isLabUser()): ?>
  <!-- ============================== Lab User ============================== -->
  <?php if ($defaultAccess !== []): ?>
    <div class="alert alert-info" id="defaultAccess">
      <strong>You can already book this equipment</strong>, because it matches your academic profile:
      <ul class="mb-1"><?php foreach ($defaultAccess as $name): ?><li><?= e($name) ?></li><?php endforeach; ?></ul>
      Need something else? <a href="<?= url('/qualifications') ?>" class="alert-link">Request it</a>.
    </div>
  <?php endif; ?>
  <?php require APP_ROOT . '/app/Views/dashboard/today.php'; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/calendar') ?>">
        <div class="card-body"><i class="bi bi-calendar-plus fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">Book equipment</h2>
          <p class="small text-body-secondary mb-0">See what is free and pick a time slot.</p></div>
      </a>
    </div>
    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/reservations') ?>">
        <div class="card-body"><i class="bi bi-list-check fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">My reservations</h2>
          <p class="small text-body-secondary mb-0">View, change or cancel your bookings.</p></div>
      </a>
    </div>

    <div class="col-md-6 col-xl-4">
      <a class="card h-100 shadow-sm text-decoration-none" href="<?= url('/qualifications') ?>">
        <div class="card-body"><i class="bi bi-patch-check fs-3 text-navy"></i>
          <h2 class="h6 mt-2 mb-1">My qualifications</h2>
          <p class="small text-body-secondary mb-0">See the equipment you can book, and request more.</p></div>
      </a>
    </div>
  </div>

<?php elseif (Auth::role() === 'ADMIN'): ?>
  <!-- ============================ Administrator ============================ -->
  <div class="row g-3">
    <?php foreach ([
        ['/admin/equipment',      'bi-box-seam',      'Equipment',      'Add, edit and retire laboratory equipment.'],
        ['/admin/approvals',      'bi-inbox',         'Approval Queue', 'Approve or reject bookings for flagged equipment.'],
        ['/admin/users',          'bi-people',        'Users',          'Create, edit and deactivate accounts, and reset passwords.'],
        ['/admin/default-access', 'bi-diagram-3',     'Default Access', 'Equipment granted automatically by faculty and year.'],
        ['/admin/reports',        'bi-bar-chart',     'Usage Reports',  'Equipment, user and comparison reports.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-4">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?>
              <?php if ($href === '/admin/approvals' && $pendingApprovals > 0): ?><span class="badge rounded-pill text-bg-warning ms-1"><?= $pendingApprovals ?> pending</span><?php endif; ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>
  <!-- ============================== Technician ============================== -->
  <div class="row g-3 mb-4">
    <?php foreach ([
        ['/tech/handovers',        'bi-arrow-left-right', 'Handovers',    'Record when equipment is collected and returned, and its condition.'],
        ['/tech/qualifications',   'bi-patch-check', 'Qualifications',   'Grant or revoke the qualifications of Researchers and Students.'],
        ['/tech/equipment-status', 'bi-tools',       'Equipment Status', 'Switch equipment between Available and Maintenance.'],
    ] as [$href, $icon, $label, $text]): ?>
      <div class="col-md-6 col-xl-4">
        <a class="card h-100 shadow-sm text-decoration-none" href="<?= url($href) ?>">
          <div class="card-body"><i class="bi <?= $icon ?> fs-3 text-navy"></i>
            <h2 class="h6 mt-2 mb-1"><?= e($label) ?>
              <?php if ($href === '/tech/handovers' && $overdue > 0): ?><span class="badge rounded-pill text-bg-danger ms-1"><?= $overdue ?> overdue</span><?php endif; ?></h2>
            <p class="small text-body-secondary mb-0"><?= e($text) ?></p></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <?php require APP_ROOT . '/app/Views/dashboard/requests.php'; ?>
<?php endif; ?>
