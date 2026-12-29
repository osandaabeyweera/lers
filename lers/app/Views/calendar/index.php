<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Validation;
/**
 * @var string $date  @var string $category  @var string $q   the filters
 * @var array  $rows      equipment, each with 'blocked' (reason or null) and 'slots' (Availability::slots())
 * @var bool   $canBook   Researchers and Students; other roles only look
 * @var ?array $hold      the slot this user holds now
 */
$times   = array_slice(Validation::slotTimes(), 0, -1);
$perHour = intdiv(60, SLOT_MINUTES);
$labels  = [   // state => [CSS class, text for the tooltip and screen readers]
    'BOOKED' => ['slot-booked', 'booked'],
    'MINE'   => ['slot-mine',   'your booking'],
    'HELD'   => ['slot-held',   'held by another user'],
    'PAST'   => ['slot-past',   'past'],
    'FREE'   => ['',            'free'],
    'REQUESTED' => ['slot-requested', 'requested by a Student; you have priority'],
];
$link = fn (string $day): string => e(url('/calendar?' . http_build_query(['date' => $day, 'category' => $category, 'q' => $q])));
$day  = strtotime($date);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 page-title mb-0"><?= $canBook ? 'Book equipment' : 'Equipment availability' ?></h1>
  <?php if ($canBook): ?><a class="btn btn-outline-primary btn-sm" href="<?= url('/reservations/new') ?>"><i class="bi bi-pencil-square me-1"></i>Enter a time instead</a><?php endif; ?>
</div>

<?php if ($hold): ?>
  <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
    <div class="flex-grow-1">You are holding <strong><?= e($hold['equipment_name'] . ' ' . $hold['asset_tag']) ?></strong>,
      <?= e(date('j M H:i', strtotime($hold['start_time']))) ?> – <?= e(substr($hold['end_time'], 11, 5)) ?>. Holding another slot releases this one.</div>
    <a class="btn btn-primary btn-sm" href="<?= url("/reservations/{$hold['reservation_id']}/confirm") ?>">Finish booking</a>
  </div>
<?php endif; ?>

<form class="card card-body shadow-sm mb-3" method="get" action="<?= url('/calendar') ?>">
  <div class="row g-2 align-items-end">
    <div class="col-sm-6 col-md-3">
      <label for="date" class="form-label small fw-semibold">Date</label>
      <input type="date" class="form-control" id="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="col-sm-6 col-md-3">
      <label for="cat" class="form-label small fw-semibold">Category</label>
      <select id="cat" name="category" class="form-select">
        <option value="">All categories</option>
        <?php foreach (EQUIPMENT_CATEGORIES as $c): ?><option<?= $c === $category ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-8 col-md-4">
      <label for="q" class="form-label small fw-semibold">Search</label>
      <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Equipment name or tag">
    </div>
    <div class="col-sm-4 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Show</button></div>
  </div>
</form>

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center gap-2">
    <?php if ($date > date('Y-m-d')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= $link(date('Y-m-d', strtotime('-1 day', $day))) ?>" aria-label="Previous day"><i class="bi bi-chevron-left"></i></a><?php endif; ?>
    <span><?= e(date('l j F Y', $day)) ?></span>
    <a class="btn btn-sm btn-outline-secondary" href="<?= $link(date('Y-m-d', strtotime('+1 day', $day))) ?>" aria-label="Next day"><i class="bi bi-chevron-right"></i></a>
  </div>
  <?php if ($rows === []): ?>
    <p class="card-body text-body-secondary mb-0">No equipment matches your search.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-borderless cal" id="calendar">
        <thead><tr><th scope="col" class="eq-col">Equipment</th>
          <?php foreach (array_chunk($times, $perHour) as $hour): ?><th scope="col" colspan="<?= count($hour) ?>"><?= $hour[0] ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($rows as $eq): ?>
            <?php $name = $eq['name'] . ' ' . $eq['asset_tag']; ?>
            <tr data-equipment="<?= (int) $eq['equipment_id'] ?>" data-name="<?= e($name) ?>">
              <th scope="row" class="eq-col<?= $eq['blocked'] ? ' text-body-secondary' : '' ?>">
                <div class="eq-name"><?= e($eq['name']) ?></div>
                <div class="eq-meta"><?= e($eq['asset_tag'] . ' · ' . $eq['location']) ?></div>
                <?php if ($eq['requires_approval']): ?><div class="eq-meta"><?= Auth::role() === 'RESEARCHER' ? 'High demand: you have priority' : 'Students need approval' ?></div><?php endif; ?>
              </th>
              <?php if ($eq['blocked']): ?>
                <td colspan="<?= count($times) ?>"><div class="cal-blocked d-flex align-items-center justify-content-center"><?= e($eq['blocked']) ?></div></td>
              <?php else: ?>
                <?php foreach ($eq['slots'] as $time => $state): ?>
                  <?php [$class, $text] = $labels[$state]; $id = 's' . $eq['equipment_id'] . '-' . str_replace(':', '', $time); ?>
                  <td><?php if ($canBook && in_array($state, ['FREE', 'REQUESTED'], true)): ?>
                    <input type="checkbox" class="btn-check" id="<?= $id ?>" value="<?= $time ?>" autocomplete="off"><label class="slot <?= $class ?>" for="<?= $id ?>" title="<?= $time ?> <?= $text ?>"><span class="visually-hidden"><?= e($name) ?> <?= $time ?> <?= $text ?></span></label>
                  <?php else: ?><span class="slot <?= $class ?>" title="<?= $time ?> <?= $text ?>"><span class="visually-hidden"><?= $time ?> <?= $text ?></span></span><?php endif; ?></td>
                <?php endforeach; ?>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-body border-top py-2 small d-flex flex-wrap gap-3">
      <span><span class="legend-swatch"></span>Free</span>
      <span><span class="legend-swatch slot-booked"></span>Booked</span>
      <?php if ($canBook): ?><span><span class="legend-swatch slot-mine"></span>Your booking</span><?php endif; ?>
      <span><span class="legend-swatch slot-held"></span>Held by another user</span>
      <?php if (Auth::role() === 'RESEARCHER'): ?><span><span class="legend-swatch slot-requested"></span>Requested by a Student (you can book it)</span><?php endif; ?>
      <?php if ($canBook): ?><span><span class="legend-swatch selected"></span>Your selection</span><?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php if ($canBook && $rows !== []): ?>
  <form class="card shadow-sm mt-3" method="post" action="<?= url('/reservations/hold') ?>" id="holdForm">
    <?= Csrf::field() ?>
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <input type="hidden" name="equipment_id"><input type="hidden" name="start"><input type="hidden" name="end">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
      <div class="flex-grow-1"><span id="picked" aria-live="polite">Select one or more slots next to each other.</span>
        <div class="small text-body-secondary">The slot is held for you for <?= HOLD_MINUTES ?> minutes while you confirm.</div></div>
      <button class="btn btn-outline-secondary" type="button" id="clearSlots" disabled>Clear</button>
      <button class="btn btn-primary" type="submit" id="holdButton" disabled>Hold slot and continue</button>
    </div>
  </form>
  <script>
    // Keeps the selection to one item and one unbroken time range. The server checks everything again.
    (function () {
      const slotMinutes = <?= SLOT_MINUTES ?>;
      const calendar = document.getElementById('calendar'), form = document.getElementById('holdForm').elements;
      const picked = document.getElementById('picked'), help = picked.textContent;
      const hold = document.getElementById('holdButton'), clear = document.getElementById('clearSlots');
      const minutes = t => Number(t.slice(0, 2)) * 60 + Number(t.slice(3));
      const text = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');

      function show() {
        const chosen = [...calendar.querySelectorAll('input:checked')];
        hold.disabled = clear.disabled = chosen.length === 0;
        if (chosen.length === 0) { picked.textContent = help; return; }
        const row = chosen[0].closest('tr');
        form['equipment_id'].value = row.dataset.equipment;
        form['start'].value = chosen[0].value;
        form['end'].value   = text(minutes(chosen[chosen.length - 1].value) + slotMinutes);
        picked.textContent  = row.dataset.name + ', ' + form['start'].value + ' – ' + form['end'].value;
      }

      calendar.addEventListener('change', function (event) {
        const slot = event.target, row = slot.closest('tr');
        calendar.querySelectorAll('input:checked').forEach(s => { if (s.closest('tr') !== row) s.checked = false; });

        const all    = [...row.querySelectorAll('input')];
        const others = all.filter(s => s.checked && s !== slot).map(s => minutes(s.value));
        const at     = minutes(slot.value);
        if (slot.checked && others.length) {
          // fill the gap between the new slot and the selection, or start again if something in between is taken
          const from = Math.min(at, ...others), to = Math.max(at, ...others);
          const range = all.filter(s => minutes(s.value) >= from && minutes(s.value) <= to);
          const unbroken = range.length === (to - from) / slotMinutes + 1;
          all.forEach(s => { s.checked = unbroken ? range.includes(s) : s === slot; });
        } else if (!slot.checked && others.some(m => m < at) && others.some(m => m > at)) {
          all.forEach(s => { if (minutes(s.value) > at) s.checked = false; });   // unticked in the middle: keep the first part
        }
        show();
      });
      clear.addEventListener('click', function () {
        calendar.querySelectorAll('input:checked').forEach(s => { s.checked = false; });
        show();
      });
    })();
  </script>
<?php endif; ?>
