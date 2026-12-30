<?php
/** @var array $user  @var array $qualifications  Qualification::activeForUser()  @var array $history  Qualification::revokedForUser() */
use App\Models\Qualification;

$day = fn (string $dateTime): string => date('j M Y', strtotime($dateTime));
?>
<a class="small" href="<?= url('/admin/users') ?>"><i class="bi bi-arrow-left me-1"></i>Users</a>
<h1 class="h3 page-title mt-1 mb-1">Qualifications of <?= e($user['full_name']) ?></h1>
<p class="text-body-secondary"><?= e(profile_text($user) ?: 'No academic profile yet') ?></p>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Equipment</th><th>How</th><th>Granted</th></tr></thead>
      <tbody>
        <?php if ($qualifications === []): ?><tr><td colspan="3" class="text-center text-body-secondary py-4">Not qualified for any equipment.</td></tr><?php endif; ?>
        <?php foreach ($qualifications as $q): ?>
          <tr><td><?= e($q['name'] . ' ' . $q['asset_tag']) ?></td><td><?= e(ucfirst(Qualification::SOURCES[$q['source']])) ?></td>
            <td class="small"><?= $day($q['granted_at']) ?> by <?= e($q['granted_by_name']) ?></td></tr>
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
            <tr><td><?= e($h['name'] . ' ' . $h['asset_tag']) ?></td><td class="small"><?= $day($h['granted_at']) ?> by <?= e($h['granted_by_name']) ?></td>
              <td class="small"><?= $day($h['revoked_at']) ?> by <?= e($h['revoked_by_name']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<p class="small text-body-secondary mt-2">Technicians grant and revoke qualifications.</p>
