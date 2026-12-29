<?php
/**
 * Academic profile (FR-41), on the sign-up form and the Administrator's user form. The form must have a "role" select.
 * @var array $form  @var array $errors  @var array $faculties  id => name
 */
$fieldError = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback d-block">' . e($errors[$f]) . '</div>' : '';
$fieldClass = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$formRole   = $form['role'] ?? '';
?>
<div data-for-roles="RESEARCHER STUDENT"<?= in_array($formRole, ['RESEARCHER', 'STUDENT'], true) ? '' : ' hidden' ?>>
  <div class="row g-2 mb-3">
    <div class="col">
      <label for="faculty" class="form-label req">Faculty</label>
      <select class="form-select<?= $fieldClass('faculty_id') ?>" id="faculty" name="faculty_id">
        <option value="">Choose…</option>
        <?php foreach ($faculties as $id => $name): ?><option value="<?= $id ?>"<?= ($form['faculty_id'] ?? null) === $id ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
      </select>
      <?= $fieldError('faculty_id') ?>
    </div>
    <div class="col-5" data-for-roles="STUDENT"<?= $formRole === 'STUDENT' ? '' : ' hidden' ?>>
      <label for="year" class="form-label req">Year of study</label>
      <select class="form-select<?= $fieldClass('year_of_study') ?>" id="year" name="year_of_study">
        <option value="">Choose…</option>
        <?php foreach (STUDY_YEARS as $y): ?><option value="<?= $y ?>"<?= ($form['year_of_study'] ?? null) === $y ? ' selected' : '' ?>>Year <?= $y ?></option><?php endforeach; ?>
      </select>
      <?= $fieldError('year_of_study') ?>
    </div>
  </div>
  <div class="mb-3">
    <label for="specialization" class="form-label">Specialization <span class="text-body-secondary">(optional)</span></label>
    <input type="text" class="form-control<?= $fieldClass('specialization') ?>" id="specialization" name="specialization" maxlength="100"
           value="<?= e($form['specialization'] ?? '') ?>" placeholder="Biochemistry">
    <?= $fieldError('specialization') ?>
  </div>
</div>
<script>
  // Show only the sections that belong to the chosen role
  function showRoleSections(form) {
    const role = form.elements['role'].value;
    form.querySelectorAll('[data-for-roles]').forEach(el => el.hidden = !el.dataset.forRoles.split(' ').includes(role));
  }
  document.currentScript.closest('form').elements['role'].addEventListener('change', function () { showRoleSections(this.form); });
</script>
