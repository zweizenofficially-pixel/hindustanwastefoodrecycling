<div class="admin-page-head">
  <div><h1><?= e($title) ?></h1><p class="text-muted mb-0">Tick what each role may do. Users get the combined permissions of all their roles. The Super Admin role always has everything.</p></div>
</div>
<div class="row g-4">
  <?php foreach ($roles as $r): ?>
    <?php $locked = $r['slug'] === 'super-admin'; ?>
    <div class="col-md-6 col-xl-3">
      <form class="panel h-100" method="post" action="<?= site_url('admin/roles/' . $r['id']) ?>"><?= csrf_field() ?>
        <h2 class="h5 mb-1"><?= e($r['name']) ?></h2>
        <p class="small text-muted"><?= e($r['description'] ?? '') ?></p>
        <?php foreach ($permissions as $p): ?>
          <div class="form-check"><input class="form-check-input" type="checkbox" id="r<?= $r['id'] ?>p<?= $p['id'] ?>" name="permissions[]" value="<?= $p['id'] ?>"<?= ! empty($matrix[$r['id']][$p['id']]) ? ' checked' : '' ?><?= $locked ? ' disabled' : '' ?>>
            <label class="form-check-label small" for="r<?= $r['id'] ?>p<?= $p['id'] ?>"><?= e($p['description']) ?></label></div>
        <?php endforeach ?>
        <?php if (! $locked): ?><button class="btn btn-primary btn-sm mt-3" type="submit">Save <?= e($r['name']) ?></button><?php endif ?>
      </form>
    </div>
  <?php endforeach ?>
</div>
