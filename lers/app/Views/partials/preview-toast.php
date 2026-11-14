<?php
// Shared by every preview: forms inside a .lers-preview block don't submit.
// Instead they close their modal / side panel and show a short notice.
// Include once per page, after the preview content.
?>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
  <div id="previewToast" class="toast text-bg-dark" role="status" aria-live="polite">
    <div class="toast-body"><i class="bi bi-info-circle me-1"></i>This action is part of the remaining work. Nothing was changed.</div>
  </div>
</div>
<script>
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
