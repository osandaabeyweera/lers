<?php
/**
 * Handovers (FR-50): equipment that is out, today's collections, and past bookings that can be corrected.
 *
 * @var array $categories  the Technician's scope, id => name
 * @var array $out  @var array $toCollect  @var array $past  rows of App\Models\Handover
 * @var int   $days  @var int[] $periods  period of the past bookings
 * @var array $upcoming  equipment id => number of upcoming bookings
 */
use App\Core\Csrf;
use App\Services\HandoverService;
use App\Validation;

$item = fn (array $r): string => e($r['equipment_name'] . ' ' . $r['asset_tag']);
$when = fn (array $r): string => (substr($r['start_time'], 0, 10) === date('Y-m-d') ? '' : e(date('D j M', strtotime($r['start_time']))) . ', ')
                               . e(substr($r['start_time'], 11, 5)) . ' – ' . e(substr($r['end_time'], 11, 5));
$time = fn (string $t, array $r): string => e(substr($t, 0, 10) === substr($r['start_time'], 0, 10) ? substr($t, 11, 5) : date('j M H:i', strtotime($t)));
$note = fn (?string $text): string => $text ? '<div class="small text-body-secondary">' . e($text) . '</div>' : '';
$holders = array_column($out, 'full_name', 'equipment_id');   // who has each item now (BR-18)

/** The attributes that open the condition form for one booking. */
$opens = fn (array $r, string $action): array => [
    'data-bs-toggle' => 'modal', 'data-bs-target' => '#stateModal', 'data-kind' => $action,
    'data-action' => url("/tech/handovers/{$r['reservation_id']}/$action"), 'data-what' => "{$r['equipment_name']} {$r['asset_tag']}, {$r['full_name']}",
    'data-can-stop' => $r['equipment_status'] === 'AVAILABLE' ? '1' : '0', 'data-bookings' => $upcoming[$r['equipment_id']] ?? 0,
];
$attributes = fn (array $list): string => implode('', array_map(fn ($name, $value) => " $name=\"" . e($value) . '"', array_keys($list), $list));
?>
<h1 class="h3 page-title mb-1">Handovers</h1>
<p class="small text-body-secondary mb-3">Your scope: <?= e(implode(', ', $categories) ?: 'not set yet. Ask the Administrator to choose your equipment categories.') ?></p>

<h2 class="h5 mt-4 mb-3">Out now</h2>
<?php if ($out === []): ?>
  <p class="text-body-secondary">Nothing is out at the moment.</p>
<?php else: ?>
  <div class="card shadow-sm"><div class="table-responsive">
    <table class="table align-middle mb-0" id="out">
      <thead><tr><th>Equipment</th><th>User</th><th>Booked time</th><th>Collected</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($out as $r): ?>
          <tr>
            <td><span class="fw-semibold"><?= $item($r) ?></span><div class="small text-body-secondary"><?= e($r['location']) ?></div></td>
            <td><?= e($r['full_name']) ?><div class="small text-body-secondary"><?= e($r['email']) ?></div></td>
            <td class="text-nowrap"><?= $when($r) ?>
              <?php if ($r['overdue']): ?><div><span class="status status-no-show"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>overdue</span></div><?php endif; ?></td>
            <td><?= $time($r['check_in_at'], $r) ?> · <?= condition_text($r['condition_out']) ?><?= $note($r['note_out']) ?></td>
            <td class="text-end"><button class="btn btn-primary btn-sm text-nowrap" type="button"<?= $attributes($opens($r, 'return')) ?> aria-label="Record return of <?= $item($r) ?>">Record return</button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
<?php endif; ?>

<h2 class="h5 mt-4 mb-3">To collect today</h2>
<?php if ($toCollect === []): ?>
  <p class="text-body-secondary">No more bookings to collect today.</p>
<?php else: ?>
  <div class="card shadow-sm"><div class="table-responsive">
    <table class="table align-middle mb-0" id="toCollect">
      <thead><tr><th>Equipment</th><th>User</th><th>Booked time</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($toCollect as $r): ?>
          <?php
            $start  = strtotime($r['start_time']);
            $early  = HandoverService::collectionWindow($r['start_time'], $r['end_time'], time()) === 'EARLY';
            $holder = $holders[$r['equipment_id']] ?? null;
          ?>
          <tr>
            <td><span class="fw-semibold"><?= $item($r) ?></span><div class="small text-body-secondary"><?= e($r['location']) ?></div></td>
            <td><?= e($r['full_name']) ?><div class="small text-body-secondary"><?= e($r['email']) ?></div></td>
            <td class="text-nowrap"><?= $when($r) ?></td>
            <td class="text-end">
              <?php if ($early): ?><span class="small text-body-secondary">From <?= date('H:i', $start - COLLECT_EARLY_MINUTES * 60) ?></span>
              <?php elseif ($holder !== null): ?><span class="small text-danger-emphasis"><?= e($holder) ?> still has it</span>
              <?php else: ?>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                  <?php if (time() >= $start + NO_SHOW_AFTER_MINUTES * 60): ?>
                    <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" data-bs-toggle="modal" data-bs-target="#noShowModal"
                            data-action="<?= url("/tech/handovers/{$r['reservation_id']}/no-show") ?>" data-what="<?= $item($r) . ', ' . e($r['full_name']) ?>">Mark as no-show</button>
                  <?php endif; ?>
                  <button class="btn btn-primary btn-sm text-nowrap" type="button"<?= $attributes($opens($r, 'collect')) ?> aria-label="Record collection of <?= $item($r) ?>">Record collection</button>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-3">
  <h2 class="h5 mb-0">Returned and no-shows</h2>
  <nav class="btn-group btn-group-sm" aria-label="Period">
    <?php foreach ($periods as $p): ?>
      <a class="btn btn-outline-primary<?= $p === $days ? ' active' : '' ?>"<?= $p === $days ? ' aria-current="true"' : '' ?> href="<?= url("/tech/handovers?days=$p") ?>"><?= $p === 365 ? 'Last year' : "Last $p days" ?></a>
    <?php endforeach; ?>
  </nav>
</div>
<?php if ($past === []): ?>
  <p class="text-body-secondary">No past bookings in this period.</p>
<?php else: ?>
  <div class="card shadow-sm"><div class="table-responsive">
    <table class="table align-middle mb-0" id="past">
      <thead><tr><th>Equipment</th><th>User</th><th>Booked time</th><th>Status</th><th>Collected</th><th>Returned</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($past as $r): ?>
          <tr>
            <td class="fw-semibold"><?= $item($r) ?></td>
            <td><?= e($r['full_name']) ?></td>
            <td class="text-nowrap"><?= $when($r) ?></td>
            <td class="col-fit"><?= reservation_badge($r['status']) ?></td>
            <?php if ($r['check_in_at'] === null): ?><td class="text-body-secondary">–</td><td class="text-body-secondary">–</td><?php else: ?>
              <td><?= $time($r['check_in_at'], $r) ?> · <?= condition_text($r['condition_out']) ?><?= $note($r['note_out']) ?></td>
              <td><?= $time($r['check_out_at'], $r) ?><?= $r['overdue'] ? ' (late)' : '' ?> · <?= condition_text($r['condition_in']) ?><?= $note($r['note_in']) ?></td>
            <?php endif; ?>
            <td class="text-end"><a class="btn btn-outline-secondary btn-sm" href="<?= url("/tech/handovers/{$r['reservation_id']}/correct") ?>" aria-label="Correct <?= $item($r) ?>, <?= e($r['full_name']) ?>">Correct</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
<?php endif; ?>

<!-- Collection and return: the condition -->
<div class="modal fade" id="stateModal" tabindex="-1" aria-labelledby="stateTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="stateTitle"></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <p class="fw-semibold" data-field="what"></p>
        <fieldset class="mb-3"><legend class="form-label fs-6 req">Condition of the equipment</legend>
          <?php foreach (Validation::CONDITIONS as $value => $label): ?>
            <div class="form-check"><input class="form-check-input" type="radio" name="condition" value="<?= $value ?>" id="condition-<?= $value ?>" required>
              <label class="form-check-label" for="condition-<?= $value ?>"><?= $label ?></label></div>
          <?php endforeach; ?>
        </fieldset>
        <div class="mb-3"><label for="stateNote" class="form-label">Note <span class="text-body-secondary" data-field="optional"></span></label>
          <textarea class="form-control" id="stateNote" name="note" rows="2" maxlength="255"></textarea></div>
        <fieldset class="border rounded p-3" data-field="stop"><legend class="form-label fs-6 req">Set it to maintenance as broken?</legend>
          <div class="form-check"><input class="form-check-input" type="radio" name="maintenance" value="yes" id="stop-yes">
            <label class="form-check-label" for="stop-yes">Yes<span data-field="bookings"></span></label></div>
          <div class="form-check"><input class="form-check-input" type="radio" name="maintenance" value="no" id="stop-no">
            <label class="form-check-label" for="stop-no">No, it can still be used</label></div>
        </fieldset>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-primary"></button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="noShowModal" tabindex="-1" aria-labelledby="noShowTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="">
      <?= Csrf::field() ?>
      <div class="modal-header"><h2 class="modal-title h5" id="noShowTitle">Mark as a no-show?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><p class="fw-semibold" data-field="what"></p>
        <p class="mb-0">The rest of the booked time becomes free for others.</p></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-warning">Mark as no-show</button></div>
    </form>
  </div>
</div>
<script>
  (function () {
    const modal = document.getElementById('stateModal'), form = modal.querySelector('form');
    const field = name => modal.querySelector('[data-field="' + name + '"]');
    let mayStop = false;

    // a note is needed unless the condition is Good; the maintenance question only for damage at a return
    function update() {
      const condition = form.elements['condition'].value;
      const needsNote = condition !== '' && condition !== 'GOOD';
      const asks = mayStop && <?= json_encode(HandoverService::DAMAGED) ?>.includes(condition);
      form.elements['note'].required = needsNote;
      field('optional').textContent = needsNote ? '(needed for this condition)' : '(optional)';
      field('stop').hidden = !asks;
      form.elements['maintenance'].forEach(radio => radio.required = asks);
    }
    modal.addEventListener('show.bs.modal', function (event) {
      const data = event.relatedTarget.dataset, returning = data.kind === 'return', n = Number(data.bookings);
      form.reset();
      form.action = data.action;
      mayStop = returning && data.canStop === '1';
      document.getElementById('stateTitle').textContent = returning ? 'Record return' : 'Record collection';
      form.querySelector('[type="submit"]').textContent = returning ? 'Record return' : 'Record collection';
      field('what').textContent = data.what;
      field('bookings').textContent = n === 0 ? '' : ', and cancel ' + n + (n === 1 ? ' upcoming booking' : ' upcoming bookings');
      update();
    });
    form.addEventListener('change', update);
    document.getElementById('noShowModal').addEventListener('show.bs.modal', function (event) {
      this.querySelector('form').action = event.relatedTarget.dataset.action;
      this.querySelector('[data-field="what"]').textContent = event.relatedTarget.dataset.what;
    });
  })();
</script>
