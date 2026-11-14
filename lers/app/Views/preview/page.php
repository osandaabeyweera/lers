<?php /** @var string $screen  @var string $plannedFor */ ?>
<div class="alert alert-info d-flex gap-2 align-items-start" role="note" id="previewNote">
  <i class="bi bi-eye fs-5" aria-hidden="true"></i>
  <div><strong>Interface preview with sample data.</strong> <?= e($plannedFor) ?></div>
</div>

<div class="lers-preview">
  <?php require __DIR__ . '/' . $screen . '.php'; ?>
</div>

<?php require APP_ROOT . '/app/Views/partials/preview-toast.php'; ?>
