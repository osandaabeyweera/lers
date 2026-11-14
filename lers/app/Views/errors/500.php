<?php /** @var ?string $detail */ ?>
<div class="card shadow-sm"><div class="card-body p-4 text-center">
  <i class="bi bi-exclamation-octagon fs-1 text-danger"></i>
  <h2 class="h4 mt-2">Something went wrong</h2>
  <p class="text-body-secondary">The error was logged. Please try again.</p>
  <?php if (!empty($detail)): ?>
    <pre class="text-start small bg-light p-2 border rounded"><?= e($detail) ?></pre>
  <?php endif; ?>
  <a class="btn btn-primary" href="<?= url('/') ?>">Go to start</a>
</div></div>
