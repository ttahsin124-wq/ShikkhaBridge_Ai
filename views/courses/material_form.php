<div class="row justify-content-center">
  <div class="col-lg-9">
    <a class="small" href="<?= url('/teacher/topics/' . (int)$t['id'] . '#materials') ?>">&larr; Back to <?= e($t['title']) ?></a>
    <div class="card mt-2"><div class="card-body p-4">
      <h1 class="h3 mb-3">Edit material</h1>
      <form method="post" action="<?= url('/teacher/materials/' . (int)$m['id'] . '/update') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $prefix = 'mat-'; require __DIR__ . '/_material_fields.php'; ?>
        <div class="d-flex gap-2 mt-4">
          <button class="btn btn-primary" type="submit">Save</button>
          <a class="btn btn-outline-secondary" href="<?= url('/teacher/topics/' . (int)$t['id'] . '#materials') ?>">Cancel</a>
        </div>
      </form>
    </div></div>
  </div>
</div>
