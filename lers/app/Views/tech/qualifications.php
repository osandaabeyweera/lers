<?php
/**
 * @var array      $labUsers  active Researchers and Students
 * @var array|null $labUser   the selected one
 * @var string     $category    @var array $categories  the Technician's scope, id => name
 * @var array      $rows      Qualification::overviewForUser()
 * @var array      $history   Qualification::revokedForUser()
 */
use App\Core\Csrf;

$pills = [
    'QUALIFIED' => ['status-qualified',     'bi-patch-check-fill', 'qualified'],
    'REVOKED'   => ['status-revoked',       'bi-x-octagon-fill',   'revoked'],
    'NONE'      => ['status-not-qualified', 'bi-dash-circle',      'not qualified'],
];
$day    = fn (string $dateTime): string => date('j M Y', strtotime($dateTime));
$hidden = $labUser === null ? '' : Csrf::field()
    . '<input type="hidden" name="user_id" value="' . (int) $labUser['user_id'] . '">'
    . '<input type="hidden" name="category" value="' . e($category) . '">';
?>
<h1 class="h3 page-title mb-1">Qualifications</h1>
<p class="small text-body-secondary mb-3">Your scope: <?= e(implode(', ', $categories) ?: 'not set yet. Ask the Administrator to choose your equipment categories.') ?></p>
<form class="card card-body shadow-sm mb-3" method="get" action="<?= url('/tech/qualifications') ?>">
  <div class="row g-2 align-items-end">
    <div class="col-md-5">
      <label for="user" class="form-label small fw-semibold req">Lab user</label>
      <select id="user" name="user_id" class="form-select" required>
        <option value="">Select a Researcher or Student…</option>
        <?php foreach ($labUsers as $u): ?>
          <option value="<?= (int) $u['user_id'] ?>"<?= $labUser && $labUser['user_id'] === $u['user_id'] ? ' selected' : '' ?>><?= e($u['full_name'] . ' (' . ucfirst(strtolower($u['role_name'])) . ') · ' . $u['email']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label for="cat" class="form-label small fw-semibold">Equipment category</label>
      <select id="cat" name="category" class="form-select">
        <option value="">All my categories</option>
        <?php foreach ($categories as $c): ?><option<?= $c === $category ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Show</button></div>
  </div>
</form>

<?php if ($labUser === null): ?>
  <p class="text-body-secondary">Select a user to see what they are qualified for.</p>
<?php elseif ($rows === []): ?>
  <p class="text-body-secondary">There is no equipment to show.</p>
<?php else: ?>
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Equipment</th><th>Status</th><th>Details</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $name  = $r['name'] . ' ' . $r['asset_tag'];
              $state = $r['granted_at'] ? 'QUALIFIED' : ($r['revoked_at'] ? 'REVOKED' : 'NONE');
              [$class, $icon, $label] = $pills[$state];
              $formId = 'grant-' . (int) $r['equipment_id'];
            ?>
            <tr>
              <td><span class="fw-semibold"><?= e($r['name']) ?></span> <?= e($r['asset_tag']) ?>
                <?php if ($r['status'] === 'MAINTENANCE'): ?><div class="small text-body-secondary">Under maintenance</div><?php endif; ?></td>
              <td class="col-fit"><span class="status <?= $class ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i><?= $label ?></span></td>
              <td class="small text-body-secondary">
                <?php if ($state === 'QUALIFIED'): ?>Granted by <?= e($r['granted_by_name']) ?>, <?= $day($r['granted_at']) ?>
                <?php elseif ($state === 'REVOKED'): ?>Revoked by <?= e($r['revoked_by_name']) ?>, <?= $day($r['revoked_at']) ?>
                <?php else: ?>—<?php endif; ?></td>
              <td class="text-end">
                <?php if ($state === 'QUALIFIED'): ?>
                  <?= action_menu([['label' => 'Revoke qualification', 'icon' => 'bi-x-octagon', 'danger' => true, 'attrs' => [
                      'data-bs-toggle' => 'modal', 'data-bs-target' => '#revokeModal',
                      'data-equipment' => $r['equipment_id'], 'data-name' => $name, 'data-bookings' => $r['upcoming_bookings'],
                  ]]], 'Actions for ' . $name) ?>
                <?php else: ?>
                  <form id="<?= $formId ?>" method="post" action="<?= url('/tech/qualifications/grant') ?>"><?= $hidden ?>
                    <input type="hidden" name="equipment_id" value="<?= (int) $r['equipment_id'] ?>"></form>
                  <?= action_menu([['label' => 'Grant qualification', 'icon' => 'bi-patch-check', 'form' => $formId]], 'Actions for ' . $name) ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($history !== []): ?>
    <h2 class="h5 mt-4 mb-3">Revoked qualifications</h2>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Equipment</th><th>Granted</th><th>Revoked</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr><td><?= e($h['name'] . ' ' . $h['asset_tag']) ?></td>
                <td class="small"><?= $day($h['granted_at']) ?> by <?= e($h['granted_by_name']) ?></td>
                <td class="small"><?= $day($h['revoked_at']) ?> by <?= e($h['revoked_by_name']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <div class="modal fade" id="revokeModal" tabindex="-1" aria-labelledby="revokeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="<?= url('/tech/qualifications/revoke') ?>">
        <?= $hidden ?>
        <input type="hidden" name="equipment_id" value="">
        <div class="modal-header"><h2 class="modal-title h5" id="revokeTitle">Revoke this qualification?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <p><strong><?= e($labUser['full_name']) ?></strong> will no longer be able to book <strong data-field="name"></strong>.</p>
          <div class="alert alert-warning mb-0" data-field="warning"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep</button>
          <button type="submit" class="btn btn-danger">Revoke qualification</button></div>
      </form>
    </div>
  </div>
  <script>
    document.getElementById('revokeModal').addEventListener('show.bs.modal', function (event) {
      const data = event.relatedTarget.dataset, n = Number(data.bookings);
      this.querySelector('[name="equipment_id"]').value = data.equipment;
      this.querySelector('[data-field="name"]').textContent = data.name;
      const warning = this.querySelector('[data-field="warning"]');
      warning.hidden = n === 0;
      warning.textContent = n + (n === 1 ? ' upcoming booking' : ' upcoming bookings') + ' will be cancelled. The user sees this on their dashboard.';
    });
  </script>
<?php endif; ?>
