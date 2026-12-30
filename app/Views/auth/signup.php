<?php
use App\Core\Csrf;
/** @var array $form  @var array $errors  @var array $faculties  id => name */

// Small helpers for this form: add "is-invalid" and show the error under a field.
$invalid = fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$message = fn (string $field): string => isset($errors[$field])
    ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
?>
<div class="card shadow-sm">
  <div class="card-body p-4">
    <h2 class="h4 mb-1 page-title">Create account</h2>
    <p class="text-body-secondary small mb-3">For Researchers and Students who book laboratory equipment.</p>

    <form action="<?= url('/signup') ?>" method="post" novalidate>
      <?= Csrf::field() ?>
      <div class="mb-3">
        <label for="full_name" class="form-label req">Full name</label>
        <input type="text" class="form-control<?= $invalid('full_name') ?>" id="full_name" name="full_name"
               maxlength="100" value="<?= e($form['full_name'] ?? '') ?>" autocomplete="name" required autofocus>
        <?= $message('full_name') ?>
      </div>
      <div class="mb-3">
        <label for="email" class="form-label req">Email</label>
        <input type="email" class="form-control<?= $invalid('email') ?>" id="email" name="email"
               maxlength="150" value="<?= e($form['email'] ?? '') ?>" placeholder="name@university.lk" autocomplete="username" required>
        <?= $message('email') ?>
      </div>
      <div class="mb-3">
        <label for="role" class="form-label req">I am a</label>
        <select class="form-select<?= $invalid('role') ?>" id="role" name="role" required>
          <option value="">Choose…</option>
          <option value="STUDENT"<?= ($form['role'] ?? '') === 'STUDENT' ? ' selected' : '' ?>>Student</option>
          <option value="RESEARCHER"<?= ($form['role'] ?? '') === 'RESEARCHER' ? ' selected' : '' ?>>Researcher</option>
        </select>
        <?= $message('role') ?>
      </div>
      <?php require APP_ROOT . '/app/Views/partials/profile-fields.php'; ?>
      <div class="mb-3">
        <label for="password" class="form-label req">Password</label>
        <input type="password" class="form-control<?= $invalid('password') ?>" id="password" name="password"
               autocomplete="new-password" minlength="8" required>
        <div class="form-text">At least 8 characters, with letters and numbers.</div>
        <?= $message('password') ?>
      </div>
      <div class="mb-3">
        <label for="password_confirm" class="form-label req">Confirm password</label>
        <input type="password" class="form-control<?= $invalid('password_confirm') ?>" id="password_confirm"
               name="password_confirm" autocomplete="new-password" required>
        <?= $message('password_confirm') ?>
      </div>
      <button type="submit" class="btn btn-primary w-100 py-2">Create account</button>
    </form>
  </div>
  <div class="card-footer bg-white text-center small text-body-secondary py-3">
    Already have an account? <a href="<?= url('/login') ?>">Sign in</a><br>
    Administrator and Technician accounts are created by the Lab Administrator.
  </div>
</div>
