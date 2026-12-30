<?php
use App\Core\Csrf;
/**
 * @var ?array  $reservation  null = new booking, otherwise the booking being changed
 * @var array   $equipment    items with a "qualified" flag
 * @var array   $slots        ['08:00', '08:30', …]
 * @var array   $form  @var array $errors  @var ?string $formError
 */
$isEdit  = $reservation !== null;
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
?>
<h1 class="h3 page-title mb-3"><?= $isEdit ? 'Change reservation' : 'Book equipment' ?></h1>

<div class="row g-4">
  <div class="col-lg-7">
    <?php if ($formError): ?>
      <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-x-circle-fill fs-5" aria-hidden="true"></i>
        <div><strong>Slot not available.</strong> <?= e($formError) ?></div>
      </div>
    <?php endif; ?>

    <?php if (!$isEdit): ?><p><a href="<?= url('/calendar') ?>">Pick a time on the calendar instead</a></p><?php endif; ?>
    <form class="card shadow-sm" method="post" novalidate
          action="<?= url($isEdit ? '/reservations/' . $reservation['reservation_id'] : '/reservations') ?>">
      <?= Csrf::field() ?>
      <div class="card-body">

        <div class="mb-3">
          <label for="equipment_id" class="form-label req">Equipment</label>
          <?php if ($isEdit): ?>
            <p class="form-control-plaintext fw-semibold mb-0" id="equipment_id">
              <?= e($reservation['equipment_name']) ?> <?= e($reservation['asset_tag']) ?>
              <span class="text-body-secondary fw-normal">(<?= e($reservation['location']) ?>)</span>
            </p>
            <div class="form-text">To use different equipment, cancel this booking and make a new one.</div>
          <?php else: ?>
            <select class="form-select<?= $invalid('equipment_id') ?>" id="equipment_id" name="equipment_id" required>
              <option value="">Choose equipment…</option>
              <?php foreach ($equipment as $eq): ?>
                <?php
                  // Unbookable items are shown but disabled, with the reason (Chapter 01, UC-02 step 1)
                  $reason = !$eq['qualified'] ? 'not qualified'
                          : ($eq['status'] !== 'AVAILABLE' ? strtolower($eq['status']) : null);
                ?>
                <option value="<?= (int) $eq['equipment_id'] ?>"
                  <?= (int) $form['equipment_id'] === (int) $eq['equipment_id'] ? ' selected' : '' ?>
                  <?= $reason ? ' disabled' : '' ?>>
                  <?= e($eq['name'] . ' ' . $eq['asset_tag'] . ' – ' . $eq['location']) ?>
                  <?= $reason ? ' (' . e($reason) . ')' : ($eq['requires_approval'] ? (\App\Core\Auth::role() === 'STUDENT' ? ' (needs Admin approval)' : ' (high demand)') : '') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?= $message('equipment_id') ?>
            <div class="form-text">Equipment you are not qualified for, or that is under maintenance, can't be selected.</div>
          <?php endif; ?>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-sm-5">
            <label for="date" class="form-label req">Date</label>
            <input type="date" class="form-control<?= $invalid('date') ?>" id="date" name="date"
                   value="<?= e($form['date']) ?>" min="<?= date('Y-m-d') ?>" required>
            <?= $message('date') ?>
          </div>
          <div class="col-6 col-sm-3">
            <label for="start" class="form-label req">From</label>
            <select class="form-select<?= $invalid('start') ?>" id="start" name="start" required>
              <?php foreach (array_slice($slots, 0, -1) as $t): ?>
                <option<?= $form['start'] === $t ? ' selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
            <?= $message('start') ?>
          </div>
          <div class="col-6 col-sm-4">
            <label for="end" class="form-label req">To</label>
            <select class="form-select<?= $invalid('end') ?>" id="end" name="end" required>
              <?php foreach (array_slice($slots, 1) as $t): ?>
                <option<?= $form['end'] === $t ? ' selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
            <?= $message('end') ?>
          </div>
          <div class="form-text">Lab hours <?= LAB_OPEN ?>–<?= LAB_CLOSE ?>, in <?= SLOT_MINUTES ?>-minute slots, on one day.</div>
        </div>

        <div class="mb-3">
          <label for="purpose" class="form-label">Purpose of use <span class="text-body-secondary">(optional, shown to the Administrator)</span></label>
          <textarea class="form-control<?= $invalid('purpose') ?>" id="purpose" name="purpose" rows="3" maxlength="255"><?= e($form['purpose']) ?></textarea>
          <?= $message('purpose') ?>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i><?= $isEdit ? 'Save changes' : 'Confirm booking' ?></button>
          <a class="btn btn-outline-secondary" href="<?= url('/reservations') ?>">Back</a>
        </div>
      </div>
    </form>
  </div>

  <div class="col-lg-5">
    <h2 class="h6 text-uppercase text-body-secondary mb-3">What happens next</h2>
    <div class="alert alert-success d-flex gap-2"><i class="bi bi-check-circle-fill fs-5"></i>
      <div><strong>Booking confirmed</strong><br><span class="small">Equipment that does not need approval is confirmed straight away after the conflict check.</span></div></div>
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-hourglass-split fs-5"></i>
      <div><strong>Pending approval</strong><br><span class="small">High-demand equipment booked by a Student goes to the Administrator's queue. While you wait, other Students can't book the time, but a Researcher still can. Researchers are confirmed straight away.</span></div></div>
    <div class="alert alert-danger d-flex gap-2"><i class="bi bi-x-circle-fill fs-5"></i>
      <div><strong>Slot not available</strong><br><span class="small">Someone else already has that time. Choose another time.</span></div></div>
  </div>
</div>
<script>
  // Tells the user straight away when the times can't be right. The server checks everything again.
  (function () {
    const now  = '<?= date('Y-m-d H:i') ?>';   // the lab's clock, not the computer's
    const date = document.getElementById('date'), start = document.getElementById('start'), end = document.getElementById('end');

    function show(field, text) {
      let message = field.parentElement.querySelector('.invalid-feedback');
      if (!message) {
        message = document.createElement('div');
        message.className = 'invalid-feedback';
        message.setAttribute('role', 'alert');
        field.after(message);
      }
      message.textContent = text;
      field.classList.toggle('is-invalid', text !== '');
    }
    function check() {
      show(date, date.value === '' ? 'Choose a valid date.'
        : date.value + ' ' + start.value <= now ? 'The booking must start in the future.' : '');
      show(start, '');
      show(end, end.value <= start.value ? 'The end time must be after the start time.' : '');
      return document.querySelector('#date.is-invalid, #end.is-invalid');
    }
    [date, start, end].forEach(field => field.addEventListener('change', check));
    date.form.addEventListener('submit', function (event) {
      const wrong = check();
      if (wrong) { event.preventDefault(); wrong.focus(); }
    });
  })();
</script>
