<?php // Layout for pages shown before sign-in: a centred card. ?>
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
<body class="d-flex align-items-center min-vh-100 py-4">
  <main class="container">
    <div class="row justify-content-center">
      <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="text-center mb-4">
          <span class="lers-logo fs-3 d-inline-block" style="background:var(--lers-navy);color:#fff">LERS</span>
          <h1 class="h5 mt-3 mb-0 text-navy">Laboratory Equipment Reservation System</h1>
        </div>
        <?php foreach (take_flashes() as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?> py-2" role="alert"><?= e($f['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
      </div>
    </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
