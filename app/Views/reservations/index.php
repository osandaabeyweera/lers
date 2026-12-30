<?php
use App\Core\Csrf;
/** @var array $upcoming  @var array $past */

// One table, used twice (upcoming and past).
$table = function (array $rows, bool $withActions): void { ?>
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Equipment</th><th>Date</th><th>Time</th><th>Purpose</th><th>Status</th><?= $withActions ? '<th class="text-end">Actions</th>' : '' ?></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><span class="fw-semibold"><?= e($r['equipment_name']) ?></span> <?= e($r['asset_tag']) ?>
                <div class="small text-body-secondary"><i class="bi bi-geo-alt me-1"></i><?= e($r['location']) ?></div></td>
              <td class="text-nowrap"><?= e(date('D j M Y', strtotime($r['start_time']))) ?></td>
              <td class="text-nowrap"><?= e(substr($r['start_time'], 11, 5)) ?> – <?= e(substr($r['end_time'], 11, 5)) ?></td>
              <td class="small"><?= e($r['purpose'] ?? '') ?></td>
              <td class="col-fit">
                <?= reservation_badge($r['status']) ?>
                <?php if ($r['rejection_reason']): ?><div class="small text-body-secondary mt-1">Reason: “<?= e($r['rejection_reason']) ?>”</div><?php endif; ?>
                <?php if ($r['check_in_at']): ?><div class="small text-body-secondary mt-1">Used <?= e(substr($r['check_in_at'], 11, 5)) ?> – <?= $r['check_out_at'] ? e(substr($r['check_out_at'], 11, 5)) : 'not returned yet' ?></div><?php endif; ?>
                <?php if ($r['cancel_reason']): ?><div class="small text-body-secondary mt-1"><?= e($r['cancel_reason']) ?></div><?php endif; ?>
              </td>
              <?php if ($withActions): ?>
                <td class="text-end text-nowrap">
                  <?php if ($r['can_change']): ?>
                    <?php $what = $r['equipment_name'] . ', ' . date('j M', strtotime($r['start_time'])) . ' ' . substr($r['start_time'], 11, 5); ?>
                    <?= action_menu([
                        ['label' => 'Change', 'icon' => 'bi-pencil-square', 'href' => url('/reservations/' . $r['reservation_id'] . '/edit')],
                        'divider',
                        ['label' => 'Cancel booking', 'icon' => 'bi-x-circle', 'danger' => true, 'attrs' => [
                            'data-bs-toggle' => 'modal', 'data-bs-target' => '#cancelModal',
                            'data-action' => url('/reservations/' . $r['reservation_id'] . '/cancel'),
                            'data-what'   => $what,
                        ]],
                    ], 'Actions for ' . $what) ?>
                  <?php elseif ($r['status'] === 'HELD'): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= url("/reservations/{$r['reservation_id']}/confirm") ?>">Finish booking</a>
                  <?php else: ?>
                    <span class="text-body-secondary">—</span>
                  <?php endif; ?>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php };
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">My reservations</h1>
  <a class="btn btn-primary" href="<?= url('/calendar') ?>"><i class="bi bi-plus-lg me-1"></i>Book equipment</a>
</div>

<h2 class="h5 mb-3">Upcoming</h2>
<?php if ($upcoming === []): ?>
  <p class="text-body-secondary">You have no upcoming reservations. <a href="<?= url('/calendar') ?>">Book equipment</a></p>
<?php else: $table($upcoming, true); endif; ?>

<h2 class="h5 mt-4 mb-3">Past</h2>
<?php if ($past === []): ?>
  <p class="text-body-secondary">No past reservations yet.</p>
<?php else: $table($past, false); endif; ?>

<!-- DELETE (soft): cancel confirmation -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="cancelTitle">Cancel this reservation?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p class="fw-semibold" data-field="what"></p>
        <p class="mb-0">The slot will be released immediately and other users will be able to book it.</p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep booking</button>
        <button type="submit" class="btn btn-danger">Cancel reservation</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('cancelModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    this.querySelector('form').action = btn.dataset.action;
    this.querySelector('[data-field="what"]').textContent = btn.dataset.what;
  });
</script>
