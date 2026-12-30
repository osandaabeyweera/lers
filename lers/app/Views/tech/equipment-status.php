<?php
/** @var array $items  the active equipment in the Technician's scope  @var array $categories  that scope, id => name */
use App\Core\Csrf;
use App\Services\EquipmentService;
?>
<h1 class="h3 page-title mb-1">Equipment status</h1>
<p class="small text-body-secondary mb-3">Your scope: <?= e(implode(', ', $categories) ?: 'not set yet. Ask the Administrator to choose your equipment categories.') ?></p>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th>Location</th><th>Status</th><th>Upcoming bookings</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($items === []): ?><tr><td colspan="5" class="text-center text-body-secondary py-4">There is no equipment in your scope.</td></tr><?php endif; ?>
        <?php foreach ($items as $item): ?>
          <?php $id = (int) $item['equipment_id']; $available = $item['status'] === 'AVAILABLE'; ?>
          <tr>
            <td><span class="fw-semibold"><?= e($item['name']) ?></span> <?= e($item['asset_tag']) ?></td>
            <td><?= e($item['location']) ?></td>
            <td class="col-fit">
              <?php if ($available): ?><span class="status status-available"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>available</span>
              <?php else: ?><span class="status status-maintenance"><i class="bi bi-wrench-adjustable" aria-hidden="true"></i>maintenance</span>
                <?php if ($item['status_reason']): ?><div class="small text-body-secondary mt-1"><?= EquipmentService::MAINTENANCE_REASONS[$item['status_reason']] ?>, since <?= e(date('j M Y', strtotime($item['status_since']))) ?><?= $item['status_note'] ? '. ' . e($item['status_note']) : '' ?></div><?php endif; ?><?php endif; ?>
              <?php if ($item['in_use']): ?><div class="small text-body-secondary mt-1">In use now</div><?php endif; ?></td>
            <td><?= (int) $item['future_bookings'] ?></td>
            <td class="text-end">
              <?php if ($available): ?>
                <?= action_menu([['label' => 'Set to maintenance', 'icon' => 'bi-wrench-adjustable', 'attrs' => [
                    'data-bs-toggle' => 'modal', 'data-bs-target' => '#maintModal',
                    'data-action' => url("/tech/equipment-status/$id/maintenance"), 'data-name' => $item['name'] . ' ' . $item['asset_tag'],
                    'data-bookings' => $item['future_bookings'], 'data-in-use' => $item['in_use'],
                ]]], 'Actions for ' . $item['asset_tag']) ?>
              <?php else: ?>
                <form id="available-<?= $id ?>" method="post" action="<?= url("/tech/equipment-status/$id/available") ?>"><?= Csrf::field() ?></form>
                <?= action_menu([['label' => 'Set to available', 'icon' => 'bi-check-circle', 'form' => "available-$id"]], 'Actions for ' . $item['asset_tag']) ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="small text-body-secondary mt-2">The Administrator adds, edits and retires equipment.</p>

<div class="modal fade" id="maintModal" tabindex="-1" aria-labelledby="maintTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="maintTitle">Set to maintenance?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p>Nobody can book <strong data-field="name"></strong> until you set it to available again.</p>
        <fieldset class="mb-3"><legend class="form-label fs-6 req">Reason</legend>
          <?php foreach (EquipmentService::MAINTENANCE_REASONS as $value => $label): ?>
            <div class="form-check"><input class="form-check-input" type="radio" name="reason" value="<?= $value ?>" id="reason-<?= $value ?>" required>
              <label class="form-check-label" for="reason-<?= $value ?>"><?= $label ?></label></div>
          <?php endforeach; ?>
        </fieldset>
        <div class="mb-3"><label for="maintNote" class="form-label">Note <span class="text-body-secondary">(optional)</span></label>
          <input class="form-control" id="maintNote" name="note" maxlength="255"></div>
        <div class="alert alert-warning mb-0" data-field="warning"></div>
        <p class="mt-3 mb-0" data-field="in-use">Someone has it now. You can still record its return on the Handovers page.</p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-warning">Set to maintenance</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('maintModal').addEventListener('show.bs.modal', function (event) {
    const data = event.relatedTarget.dataset, n = Number(data.bookings);
    this.querySelector('form').reset();
    this.querySelector('form').action = data.action;
    this.querySelector('[data-field="name"]').textContent = data.name;
    this.querySelector('[data-field="in-use"]').hidden = data.inUse !== '1';
    const warning = this.querySelector('[data-field="warning"]');
    warning.hidden = n === 0;
    warning.textContent = n + (n === 1 ? ' upcoming booking' : ' upcoming bookings') + ' will be cancelled with the reason “Equipment under maintenance”. Setting it back to available does not restore them.';
  });
</script>
