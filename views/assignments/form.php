<?php /* Teacher: edit one assignment. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>">Assignments</a><span>/</span>
  <a href="<?= url('/teacher/assignments/' . (int)$a['id']) ?>"><?= e($a['title']) ?></a><span>/</span>
  <span aria-current="page">Edit</span>
</nav>
<div class="card"><div class="card-body p-4">
  <h1 class="h4 mb-3">Edit assignment</h1>
  <form method="post" action="<?= url('/teacher/assignments/' . (int)$a['id'] . '/update') ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <?php require __DIR__ . '/_fields.php'; ?>
    <p class="small text-body-secondary mt-3 mb-0">Changing the rubric does not change grades you have already saved.</p>
    <div class="d-flex gap-2 mt-3">
      <button class="btn btn-primary" type="submit">Save</button>
      <a class="btn btn-outline-secondary" href="<?= url('/teacher/assignments/' . (int)$a['id']) ?>">Cancel</a>
    </div>
  </form>
</div></div>
