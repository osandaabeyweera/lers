<?php
/**
 * The top of every report page: the tabs, the period and the CSV button.
 *
 * @var array  $form  @var array $errors
 * @var string $path  the page, e.g. /admin/reports/users  @var string $heading  @var bool $canExport
 * @var ?array $select  one more choice: [field name, label, value => text], or null
 */
$tabs    = ['/admin/reports' => 'Comparison', '/admin/reports/equipment' => 'Equipment', '/admin/reports/users' => 'Users'];
$period  = ['from' => $form['from'], 'to' => $form['to']];
$chosen  = $period + ($select ? [$select[0] => $form[$select[0]]] : []);
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$message = fn (string $f): string => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 page-title mb-0"><?= e($heading) ?></h1>
  <?php if ($canExport): ?><a class="btn btn-outline-primary" href="<?= e(url("$path/csv?" . http_build_query($chosen))) ?>"><i class="bi bi-download me-1"></i>Export CSV</a><?php endif; ?>
</div>
<ul class="nav nav-tabs mb-3">
  <?php foreach ($tabs as $href => $label): ?>
    <?php $active = $href === $path || ($href !== '/admin/reports' && str_starts_with($path, "$href/")); ?>
    <li class="nav-item"><a class="nav-link<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?> href="<?= e(url("$href?" . http_build_query($period))) ?>"><?= $label ?></a></li>
  <?php endforeach; ?>
</ul>

<form class="card card-body shadow-sm mb-4" method="get" action="<?= url($path) ?>" novalidate>
  <div class="row g-3">
    <?php foreach (['from' => 'From', 'to' => 'To'] as $field => $label): ?>
      <div class="col-sm-6 col-md-3"><label for="<?= $field ?>" class="form-label small fw-semibold"><?= $label ?></label>
        <input type="date" class="form-control<?= $invalid($field) ?>" id="<?= $field ?>" name="<?= $field ?>" value="<?= e($form[$field]) ?>" max="<?= date('Y-m-d') ?>" required><?= $message($field) ?></div>
    <?php endforeach; ?>
    <?php if ($select): ?>
      <div class="col-sm-6 col-md-3"><label for="<?= $select[0] ?>" class="form-label small fw-semibold"><?= $select[1] ?></label>
        <select class="form-select" id="<?= $select[0] ?>" name="<?= $select[0] ?>">
          <?php foreach ($select[2] as $value => $text): ?><option value="<?= e($value) ?>"<?= $form[$select[0]] === $value ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?>
        </select></div>
    <?php endif; ?>
    <div class="col-sm-6 col-md-3"><label class="form-label small d-none d-sm-block">&nbsp;</label>
      <button class="btn btn-primary w-100" type="submit">Run report</button></div>
  </div>
</form>
