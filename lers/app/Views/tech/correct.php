<?php
/**
 * Correct a no-show or a used booking (FR-54, UC-20).
 *
 * @var array $r  the booking, a row of App\Models\Handover  @var array $form  @var array $errors
 * @var array $corrections  earlier corrections, newest first
 */
use App\Core\Csrf;
use App\Validation;

$noShow  = $r['status'] === 'NO_SHOW';
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
$record  = fn (?string $in, ?string $out, ?string $before, ?string $after): string => $in === null ? 'no record'
    : date('j M H:i', strtotime($in)) . ' (' . condition_text($before) . ') to ' . ($out === null ? 'not returned' : date('j M H:i', strtotime($out)) . ' (' . condition_text($after) . ')');
?>
<h1 class="h3 page-title mb-1">Correct a usage record</h1>
<p class="mb-3"><strong><?= e($r['equipment_name'] . ' ' . $r['asset_tag']) ?></strong>, <?= e($r['full_name']) ?>,
  booked <?= e(date('D j M Y', strtotime($r['start_time']))) ?> <?= e(substr($r['start_time'], 11, 5)) ?> – <?= e(substr($r['end_time'], 11, 5)) ?>
  <?= reservation_badge($r['status']) ?></p>

<div class="row"><div class="col-lg-8">
  <?php if (isset($errors['form'])): ?><div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form class="card shadow-sm" method="post" novalidate action="<?= url("/tech/handovers/{$r['reservation_id']}/correct") ?>">
    <?= Csrf::field() ?>
    <div class="card-body">
      <?php foreach (['out' => ['Collected', 'check_in_at'], 'in' => ['Returned', 'check_out_at']] as $side => [$label, $field]): ?>
        <?php $optional = $side === 'in' && $noShow; ?>
        <fieldset class="mb-4"><legend class="h6"><?= $label ?></legend>
          <?php if ($optional): ?><p class="small text-body-secondary">Leave the return empty if the equipment is still out.</p><?php endif; ?>
          <div class="row g-3">
            <div class="col-sm-6"><label for="<?= $field ?>" class="form-label<?= $optional ? '' : ' req' ?>">Date and time</label>
              <input type="datetime-local" class="form-control<?= $invalid($field) ?>" id="<?= $field ?>" name="<?= $field ?>" value="<?= e($form[$field]) ?>" max="<?= date('Y-m-d\TH:i') ?>"><?= $message($field) ?></div>
            <div class="col-sm-6"><label for="condition_<?= $side ?>" class="form-label<?= $optional ? '' : ' req' ?>">Condition</label>
              <select class="form-select<?= $invalid("condition_$side") ?>" id="condition_<?= $side ?>" name="condition_<?= $side ?>">
                <option value="">Choose…</option>
                <?php foreach (Validation::CONDITIONS as $value => $text): ?><option value="<?= $value ?>"<?= $form["condition_$side"] === $value ? ' selected' : '' ?>><?= $text ?></option><?php endforeach; ?>
              </select><?= $message("condition_$side") ?></div>
            <div class="col-12"><label for="note_<?= $side ?>" class="form-label">Note <span class="text-body-secondary">(needed unless the condition is Good)</span></label>
              <input class="form-control<?= $invalid("note_$side") ?>" id="note_<?= $side ?>" name="note_<?= $side ?>" value="<?= e($form["note_$side"]) ?>" maxlength="255"><?= $message("note_$side") ?></div>
          </div>
        </fieldset>
      <?php endforeach; ?>
      <div class="mb-3"><label for="reason" class="form-label req">Reason for the correction</label>
        <input class="form-control<?= $invalid('reason') ?>" id="reason" name="reason" value="<?= e($form['reason']) ?>" maxlength="255"><?= $message('reason') ?></div>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit">Save correction</button>
        <a class="btn btn-outline-secondary" href="<?= url('/tech/handovers') ?>">Back</a>
      </div>
    </div>
  </form>

  <?php if ($corrections !== []): ?>
    <h2 class="h5 mt-4 mb-3">Earlier corrections</h2>
    <ul class="list-group shadow-sm" id="corrections">
      <?php foreach ($corrections as $c): ?>
        <li class="list-group-item"><strong><?= e(date('j M Y H:i', strtotime($c['corrected_at']))) ?>, <?= e($c['full_name']) ?>:</strong> <?= e($c['reason']) ?>
          <div class="small text-body-secondary">Before: <?= e($record($c['old_check_in_at'], $c['old_check_out_at'], $c['old_condition_out'], $c['old_condition_in'])) ?><br>
            After: <?= e($record($c['new_check_in_at'], $c['new_check_out_at'], $c['new_condition_out'], $c['new_condition_in'])) ?></div></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div></div>
