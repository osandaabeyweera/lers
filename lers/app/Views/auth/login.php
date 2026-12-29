<?php
use App\Core\Csrf;
/** @var string $email  @var ?string $error */
?>
<div class="card shadow-sm">
  <div class="card-body p-4">
    <h2 class="h4 mb-1 page-title">Sign in</h2>
    <p class="text-body-secondary small mb-3">One sign-in for Administrators, Technicians, Researchers and Students.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><div><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <form action="<?= url('/login') ?>" method="post" novalidate>
      <?= Csrf::field() ?>
      <div class="mb-3">
        <label for="email" class="form-label req">Email</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-envelope"></i></span>
          <input type="email" class="form-control" id="email" name="email" maxlength="150" value="<?= e($email) ?>"
                 placeholder="name@university.lk" autocomplete="username" required autofocus>
        </div>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label req">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" aria-describedby="lockHelp" required>
        </div>
        <div class="form-text" id="lockHelp">After <?= LOGIN_MAX_ATTEMPTS ?> wrong passwords, an account is locked for <?= LOGIN_LOCK_MINUTES ?> minutes.</div>
      </div>
      <button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
    </form>
  </div>
  <div class="card-footer bg-white text-center small text-body-secondary py-3">
    New Researcher or Student? <a href="<?= url('/signup') ?>">Create an account</a>
  </div>
</div>
