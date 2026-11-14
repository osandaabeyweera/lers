<?php
/**
 * CR-02 / FR-42, FR-43 preview: default access rules.
 * @var array $equipment  real, non-retired equipment (used for the sample rules and the form)
 */
$tag = fn (int $i): string => isset($equipment[$i]) ? $equipment[$i]['name'] . ' ' . $equipment[$i]['asset_tag'] : 'Sample equipment';
$rules = [
    ['Science',     'Students',    'Year 1', 'Any',           [$tag(0), $tag(1)], true],
    ['Science',     'Students',    'Year 3', 'Biochemistry',  [$tag(2)],          true],
    ['Engineering', 'Researchers', '—',      'Any',           [$tag(1), $tag(3)], true],
    ['Medicine',    'Both',        'Any',    'Any',           [$tag(0)],          false],
];
?>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h1 class="h3 page-title mb-0">Default access rules</h1>
  <button class="btn btn-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#rulePanel" data-mode="add">
    <i class="bi bi-plus-lg me-1"></i>New rule
  </button>
</div>
<p class="text-body-secondary small mb-3">
  When a Researcher or Student signs in for the first time, they are qualified automatically for the equipment of every active rule that matches their profile.
  Anything else they need, they request from the dashboard.
</p>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Faculty</th><th>Applies to</th><th>Year</th><th>Specialization</th><th>Equipment granted</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rules as [$faculty, $who, $year, $spec, $items, $active]): ?>
          <tr<?= $active ? '' : ' class="text-body-secondary"' ?>>
            <td class="fw-semibold"><?= e($faculty) ?></td>
            <td><?= e($who) ?></td>
            <td class="col-fit"><?= e($year) ?></td>
            <td><?= e($spec) ?></td>
            <td><div class="d-flex flex-wrap gap-1">
              <?php foreach ($items as $item): ?>
                <span class="badge rounded-pill bg-light text-dark border fw-normal"><?= e($item) ?></span>
              <?php endforeach; ?>
            </div></td>
            <td class="col-fit">
              <?php if ($active): ?>
                <span class="status status-active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>active</span>
              <?php else: ?>
                <span class="status status-deactivated"><i class="bi bi-slash-circle" aria-hidden="true"></i>inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <?= action_menu($active ? [
                  ['label' => 'Edit', 'icon' => 'bi-pencil-square', 'attrs' => ['data-bs-toggle' => 'offcanvas', 'data-bs-target' => '#rulePanel', 'data-mode' => 'edit']],
                  'divider',
                  ['label' => 'Deactivate rule', 'icon' => 'bi-slash-circle', 'danger' => true, 'attrs' => ['data-bs-toggle' => 'modal', 'data-bs-target' => '#deactivateRuleModal']],
              ] : [
                  ['label' => 'Reactivate rule', 'icon' => 'bi-check-circle', 'attrs' => ['data-bs-toggle' => 'modal', 'data-bs-target' => '#deactivateRuleModal']],
              ], 'Actions for ' . $faculty . ' rule') ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New / Edit rule: slide-in panel -->
<form class="offcanvas offcanvas-end lers-panel" tabindex="-1" id="rulePanel" aria-labelledby="rulePanelTitle" method="post" action="#">
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h5 mb-0" id="rulePanelTitle"><i class="bi bi-diagram-3 me-1"></i>New rule</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <div class="fw-semibold small text-uppercase text-body-secondary mb-2">Who it applies to</div>
    <div class="mb-3"><label for="ruleFaculty" class="form-label req">Faculty</label>
      <select class="form-select" id="ruleFaculty" name="faculty" required>
        <option value="">Select faculty…</option><option>Science</option><option>Engineering</option><option>Medicine</option><option>Computing</option>
      </select></div>
    <div class="mb-3"><span class="form-label d-block req">Role</span>
      <div class="btn-group w-100" role="group" aria-label="Role">
        <input type="radio" class="btn-check" name="role" id="ruleRoleS" value="STUDENT" checked><label class="btn btn-outline-primary" for="ruleRoleS">Students</label>
        <input type="radio" class="btn-check" name="role" id="ruleRoleR" value="RESEARCHER"><label class="btn btn-outline-primary" for="ruleRoleR">Researchers</label>
        <input type="radio" class="btn-check" name="role" id="ruleRoleB" value=""><label class="btn btn-outline-primary" for="ruleRoleB">Both</label>
      </div></div>
    <div class="row g-2 mb-4">
      <div class="col-sm-5"><label for="ruleYear" class="form-label">Year of study</label>
        <select class="form-select" id="ruleYear" name="year_of_study"><option value="">Any year</option><option>1</option><option>2</option><option>3</option><option>4</option></select></div>
      <div class="col-sm-7"><label for="ruleSpec" class="form-label">Specialization</label>
        <input type="text" class="form-control" id="ruleSpec" name="specialization" maxlength="100" placeholder="Any"></div>
      <div class="form-text">Leave a field empty to match everyone.</div>
    </div>

    <div class="fw-semibold small text-uppercase text-body-secondary mb-2">Equipment to grant</div>
    <?php foreach (EQUIPMENT_CATEGORIES as $cat): ?>
      <?php $inCat = array_filter($equipment, fn ($eq) => $eq['category'] === $cat); ?>
      <?php if ($inCat === []) continue; ?>
      <div class="small fw-semibold mt-2"><?= e($cat) ?></div>
      <?php foreach ($inCat as $eq): ?>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="equipment[]" value="<?= (int) $eq['equipment_id'] ?>" id="rule-eq-<?= (int) $eq['equipment_id'] ?>">
          <label class="form-check-label" for="rule-eq-<?= (int) $eq['equipment_id'] ?>"><?= e($eq['name'] . ' ' . $eq['asset_tag']) ?></label>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>A new rule applies to users at their <strong>first</strong> sign-in. Users who already signed in keep their current qualifications.</div>
  </div>
  <div class="offcanvas-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save rule</button>
    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="offcanvas">Cancel</button>
  </div>
</form>

<div class="modal fade" id="deactivateRuleModal" tabindex="-1" aria-labelledby="deactivateRuleTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#">
      <div class="modal-header"><h2 class="modal-title h5" id="deactivateRuleTitle">Change this rule's status?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">An inactive rule is not applied to new users. Qualifications it already granted are kept.</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
        <button type="submit" class="btn btn-primary">Confirm</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('rulePanel').addEventListener('show.bs.offcanvas', function (event) {
    const edit = event.relatedTarget && event.relatedTarget.dataset.mode === 'edit';
    document.getElementById('rulePanelTitle').innerHTML = '<i class="bi bi-diagram-3 me-1"></i>' + (edit ? 'Edit rule' : 'New rule');
  });
  // Year of study only applies to Students
  document.querySelectorAll('#rulePanel [name="role"]').forEach(function (r) {
    r.addEventListener('change', function () {
      const year = document.getElementById('ruleYear');
      year.disabled = document.getElementById('ruleRoleR').checked;
      if (year.disabled) year.value = '';
    });
  });
</script>
