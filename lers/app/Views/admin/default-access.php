<?php
use App\Core\Csrf;
/**
 * @var array $rules      AccessRule::all()        @var array $faculties  id => name
 * @var array $equipment  Equipment::active()
 * @var ?int  $editingId  null = "New rule" form   @var array $form  @var array $errors  field => message
 */
$isEdit  = $editingId !== null;
$who     = ['STUDENT' => 'Students', 'RESEARCHER' => 'Researchers', '' => 'Both'];
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback d-block">' . e($errors[$f]) . '</div>' : '';
$groups  = [];
foreach ($equipment as $eq) {
    $groups[$eq['category']][] = $eq;
}
ksort($groups);
?>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h1 class="h3 page-title mb-0">Default access rules</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#rulePanel">
    <i class="bi bi-plus-lg me-1"></i>New rule
  </button>
</div>
<p class="text-body-secondary small mb-3">
  When Researchers and Students sign in for the first time, they can use the equipment of every active rule that matches their profile.
  They can request anything else they need.
</p>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Faculty</th><th>Applies to</th><th>Year</th><th>Specialization</th><th>Equipment</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($rules === []): ?>
          <tr><td colspan="7" class="text-center text-body-secondary py-4">There are no rules yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($rules as $r): ?>
          <?php
            $id   = (int) $r['rule_id'];
            $edit = ['label' => 'Edit', 'icon' => 'bi-pencil-square', 'attrs' => [
                'data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#rulePanel', 'data-item' => json_encode([
                    'action' => url("/admin/default-access/$id"), 'faculty_id' => $r['faculty_id'], 'role' => (string) $r['role_name'],
                    'year_of_study' => $r['year_of_study'], 'specialization' => $r['specialization'], 'equipment' => array_keys($r['items']),
                ]),
            ]];
            $toggle = $r['is_active']
                ? ['label' => 'Deactivate', 'icon' => 'bi-slash-circle', 'danger' => true, 'form' => "toggle-$id"]
                : ['label' => 'Reactivate', 'icon' => 'bi-check-circle', 'form' => "toggle-$id"];
          ?>
          <tr<?= $r['is_active'] ? '' : ' class="text-body-secondary"' ?>>
            <td class="fw-semibold"><?= e($r['faculty']) ?></td>
            <td><?= $who[(string) $r['role_name']] ?></td>
            <td class="col-fit"><?= $r['role_name'] === 'RESEARCHER' ? '—' : e($r['year_of_study'] ?? 'Any') ?></td>
            <td><?= e($r['specialization'] ?? 'Any') ?></td>
            <td><div class="d-flex flex-wrap gap-1">
              <?php foreach ($r['items'] as $label): ?><span class="badge rounded-pill bg-light text-dark border fw-normal text-wrap text-start"><?= e($label) ?></span><?php endforeach; ?>
              <?php if ($r['items'] === []): ?><span class="small">None left (retired)</span><?php endif; ?>
            </div></td>
            <td class="col-fit">
              <?php if ($r['is_active']): ?><span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span>
              <?php else: ?><span class="status status-deactivated"><i class="bi bi-slash-circle" aria-hidden="true"></i>inactive</span><?php endif; ?></td>
            <td class="text-end">
              <form id="toggle-<?= $id ?>" method="post" action="<?= url("/admin/default-access/$id/" . ($r['is_active'] ? 'deactivate' : 'reactivate')) ?>"><?= Csrf::field() ?></form>
              <?= action_menu([$edit, 'divider', $toggle], "Actions for {$r['faculty']} rule $id") ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New / Edit rule: slide-in panel -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="rulePanel" aria-labelledby="rulePanelTitle" method="post" novalidate
      data-add-action="<?= url('/admin/default-access') ?>" action="<?= url('/admin/default-access' . ($isEdit ? "/$editingId" : '')) ?>">
  <?= Csrf::field() ?>
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="rulePanelTitle"><?= $isEdit ? 'Edit rule' : 'New rule' ?></h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <div class="mb-3"><label for="ruleFaculty" class="form-label req">Faculty</label>
      <select class="form-select<?= $invalid('faculty_id') ?>" id="ruleFaculty" name="faculty_id" required>
        <option value="">Choose…</option>
        <?php foreach ($faculties as $id => $name): ?><option value="<?= $id ?>"<?= $form['faculty_id'] === $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
      </select>
      <?= $message('faculty_id') ?></div>
    <div class="mb-3"><span class="form-label d-block">Applies to</span>
      <div class="btn-group w-100" role="group" aria-label="Applies to">
        <?php foreach ($who as $value => $label): ?>
          <input type="radio" class="btn-check" name="role" id="ruleRole<?= $value ?>" value="<?= $value ?>"<?= (string) $form['role'] === $value ? ' checked' : '' ?>>
          <label class="btn btn-outline-primary" for="ruleRole<?= $value ?>"><?= $label ?></label>
        <?php endforeach; ?>
      </div></div>
    <div class="row g-2 mb-4">
      <div class="col-sm-5"><label for="ruleYear" class="form-label">Year of study</label>
        <select class="form-select" id="ruleYear" name="year_of_study"<?= $form['role'] === 'RESEARCHER' ? ' disabled' : '' ?>>
          <option value="">Any year</option>
          <?php foreach (STUDY_YEARS as $y): ?><option value="<?= $y ?>"<?= $form['year_of_study'] === $y ? ' selected' : '' ?>>Year <?= $y ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-sm-7"><label for="ruleSpec" class="form-label">Specialization</label>
        <input type="text" class="form-control<?= $invalid('specialization') ?>" id="ruleSpec" name="specialization" maxlength="100" placeholder="Any" value="<?= e($form['specialization']) ?>">
        <?= $message('specialization') ?></div>
      <div class="form-text">Leave these empty to match everyone. The specialization must be spelled as in the user's profile.</div>
    </div>

    <fieldset>
      <legend class="form-label req fs-6">Equipment</legend>
      <?= $message('equipment') ?>
      <?php foreach ($groups as $category => $items): ?>
        <div class="small fw-semibold mt-2"><?= e($category) ?></div>
        <?php foreach ($items as $eq): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="equipment[]" value="<?= $eq['equipment_id'] ?>" id="rule-eq-<?= $eq['equipment_id'] ?>"<?= in_array($eq['equipment_id'], $form['equipment'], true) ? ' checked' : '' ?>>
            <label class="form-check-label" for="rule-eq-<?= $eq['equipment_id'] ?>"><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?></label>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </fieldset>
    <p class="small text-body-secondary mt-3 mb-0">Users who have already signed in keep their current qualifications.</p>
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save rule</button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>
<script>
  (function () {
    const panel = document.getElementById('rulePanel'), f = panel.elements;
    // Researchers have no year of study
    function showYear() {
      f['year_of_study'].disabled = f['role'].value === 'RESEARCHER';
      if (f['year_of_study'].disabled) f['year_of_study'].value = '';
    }
    f['role'].forEach(r => r.addEventListener('change', showYear));

    panel.addEventListener('show.bs.offcanvas', function (event) {
      if (!event.relatedTarget) return;          // opened after an error: keep the values and messages
      const item = event.relatedTarget.dataset.item ? JSON.parse(event.relatedTarget.dataset.item) : null;
      panel.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
      panel.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
      panel.setAttribute('action', item ? item.action : panel.dataset.addAction);
      f['faculty_id'].value     = item ? item.faculty_id : '';
      f['role'].value           = item ? item.role : 'STUDENT';
      f['year_of_study'].value  = item && item.year_of_study ? item.year_of_study : '';
      f['specialization'].value = item && item.specialization ? item.specialization : '';
      panel.querySelectorAll('[name="equipment[]"]').forEach(c => c.checked = !!item && item.equipment.includes(Number(c.value)));
      showYear();
      document.getElementById('rulePanelTitle').textContent = item ? 'Edit rule' : 'New rule';
    });
    <?php if ($errors !== []): ?>
    window.addEventListener('load', () => bootstrap.Offcanvas.getOrCreateInstance(panel).show());
    <?php endif; ?>
  })();
</script>
