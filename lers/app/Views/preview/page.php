<?php /** @var string $screen  @var string $plannedFor */ ?>
<div class="alert alert-info d-flex gap-2 align-items-start" role="note" id="previewNote">
  <i class="bi bi-eye fs-5" aria-hidden="true"></i>
  <div><strong>Interface preview with sample data.</strong> <?= e($plannedFor) ?></div>
</div>

<div class="lers-preview">
  <?php require __DIR__ . '/' . $screen . '.php'; ?>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
  <div id="previewToast" class="toast text-bg-dark" role="status" aria-live="polite">
    <div class="toast-body"><i class="bi bi-info-circle me-1"></i>This action is part of the remaining work. Nothing was changed.</div>
  </div>
</div>
<script>
  // Preview screens: forms do not submit, they show a short notice instead.
  document.querySelectorAll('.lers-preview form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      const modal = form.closest('.modal');
      if (modal) bootstrap.Modal.getInstance(modal)?.hide();
      const panel = form.closest('.offcanvas');
      if (panel) bootstrap.Offcanvas.getInstance(panel)?.hide();
      bootstrap.Toast.getOrCreateInstance(document.getElementById('previewToast')).show();
    });
  });
</script>
