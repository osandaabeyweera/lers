<?php
// Shared layout for signed-in pages: top bar, role-based sidebar, flash messages.
// $content (the page body) and $title come from View::render().
use App\Core\Auth;
use App\Core\Csrf;

$user = Auth::user();

// Sidebar links per role (Chapter 02 wireframes). Server-side checks still guard every page.
$menus = [
    'ADMIN' => [
        ['/dashboard',        'bi-house',       'Dashboard'],
        ['/admin/approvals',  'bi-inbox',       'Approval Queue'],
        ['/admin/users',      'bi-people',      'Users'],
        ['/admin/equipment',  'bi-box-seam',    'Equipment'],
        ['/admin/default-access', 'bi-diagram-3', 'Default Access'],
        ['/admin/reports',    'bi-bar-chart',   'Usage Reports'],
        ['/calendar',         'bi-calendar3',   'Availability'],
    ],
    'TECHNICIAN' => [
        ['/dashboard',             'bi-house',       'Dashboard'],
        ['/tech/handovers',        'bi-arrow-left-right', 'Handovers'],
        ['/tech/qualifications',   'bi-patch-check', 'Qualifications'],
        ['/tech/equipment-status', 'bi-tools',       'Equipment Status'],
        ['/calendar',              'bi-calendar3',   'Availability'],
    ],
    'LAB_USER' => [
        ['/dashboard',          'bi-house',        'Dashboard'],
        ['/calendar',           'bi-calendar3',    'Book Equipment'],
        ['/reservations',       'bi-list-check',   'My Reservations'],
        ['/qualifications',     'bi-patch-check',  'My Qualifications'],
    ],
];
$menu   = $menus[Auth::isLabUser() ? 'LAB_USER' : $user['role']];
$menu[] = ['/password', 'bi-key', 'Change Password'];   // every role
if (!empty($_SESSION['must_reset'])) {
    $menu = [['/password', 'bi-key', 'Change Password']];  // temporary password: nothing else until changed
}
$current = request_path();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'LERS') ?> · LERS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= url('/assets/css/lers.css') ?>">
</head>
<body>
  <nav class="navbar navbar-dark lers-topbar sticky-top px-3" style="min-height:56px">
    <button class="btn btn-sm btn-outline-light d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideNav" aria-controls="sideNav" aria-label="Open menu">
      <i class="bi bi-list"></i>
    </button>
    <a class="navbar-brand d-flex align-items-center gap-2 me-auto" href="<?= url('/dashboard') ?>">
      <span class="lers-logo">LERS</span><span class="d-none d-md-inline fs-6">Laboratory Equipment Reservation System</span>
    </a>
    <div class="d-flex align-items-center gap-3 text-white">
      <span class="badge rounded-pill bg-light text-navy"><i class="bi bi-person-badge me-1"></i><?= e(ucfirst(strtolower($user['role']))) ?></span>
      <span class="d-none d-sm-inline small"><?= e($user['name']) ?></span>
      <form action="<?= url('/logout') ?>" method="post" class="m-0">
        <?= Csrf::field() ?>
        <button class="btn btn-sm btn-outline-light" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
      </form>
    </div>
  </nav>
  <div class="container-fluid">
    <div class="row">
      <aside class="col-lg-2 p-0 lers-sidebar">
        <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="sideNav" aria-labelledby="sideNavLabel">
          <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="sideNavLabel">Menu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sideNav" aria-label="Close"></button>
          </div>
          <div class="offcanvas-body p-2 p-lg-3">
            <ul class="nav flex-column gap-1 w-100">
              <?php foreach ($menu as [$href, $icon, $label]): ?>
                <?php $active = $current === $href || str_starts_with($current, "$href/"); ?>
                <li class="nav-item">
                  <a class="nav-link d-flex align-items-center gap-2<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?> href="<?= url($href) ?>">
                    <i class="bi <?= $icon ?>"></i><?= e($label) ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </aside>
      <main class="col-lg-10 p-3 p-md-4">
        <?php foreach (take_flashes() as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?> alert-dismissible" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endforeach; ?>

        <?= $content ?>
      </main>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
