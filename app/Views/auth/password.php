<?php
use App\Core\Csrf;
/** @var array $errors */
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
?>
<div class="row">
  <div class="col-md-8 col-lg-6 col-xl-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 page-title mb-3"><i class="bi bi-shield-lock me-2"></i><?= !empty($_SESSION['must_reset']) ? 'Set a new password' : 'Change password' ?></h1>
        <?php if (!empty($_SESSION['must_reset'])): ?>
          <div class="alert alert-warning small" role="status">
            You are signed in with a <strong>temporary password</strong>. Choose a new password before you can use the system.
          </div>
        <?php endif; ?>
        <form action="<?= url('/password') ?>" method="post" novalidate>
          <?= Csrf::field() ?>
          <div class="mb-3">
            <label for="current" class="form-label req">Current password</label>
            <input type="password" class="form-control<?= $invalid('current_password') ?>" id="current" name="current_password" autocomplete="current-password" required>
            <?= $message('current_password') ?>
          </div>
          <div class="mb-3">
            <label for="newpw" class="form-label req">New password</label>
            <input type="password" class="form-control<?= $invalid('new_password') ?>" id="newpw" name="new_password" minlength="8" maxlength="72"
                   autocomplete="new-password" aria-describedby="pwRules" required>
            <?= $message('new_password') ?>
            <div id="pwRules" class="form-text">
              <ul class="mb-0 ps-3">
                <li>At least 8 characters</li>
                <li>Contains at least one letter and one number</li>
                <li>Different from the current password</li>
              </ul>
            </div>
          </div>
          <div class="mb-4">
            <label for="confirmpw" class="form-label req">Confirm new password</label>
            <input type="password" class="form-control<?= $invalid('confirm_password') ?>" id="confirmpw" name="confirm_password" maxlength="72"
                   autocomplete="new-password" required>
            <?= $message('confirm_password') ?>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Update password</button>
        </form>
      </div>
    </div>
  </div>
</div>
