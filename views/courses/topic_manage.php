<?php /* Teacher: one topic — its settings and its learning materials. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <a href="<?= url('/teacher/subjects/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a><span>/</span>
  <span aria-current="page"><?= e($t['title']) ?></span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($tpl['topic_word']) ?></span> <?= difficulty_badge($t['difficulty']) ?>
    <?php if (!(int)$t['is_published']): ?><span class="badge text-bg-secondary ms-1">Hidden</span><?php endif; ?>
    <h1 class="h3 mt-2 mb-1"><?= e($t['title']) ?></h1>
    <p class="text-body-secondary mb-0"><?= e($t['summary']) ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <a class="btn btn-primary" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$t['id']) ?>"><?= icon('eye') ?> Preview</a>
    <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/delete') ?>" onsubmit="return confirm('Delete this topic and its materials?')">
      <?= Csrf::field() ?><button class="btn btn-outline-danger" type="submit"><?= icon('trash') ?> Delete</button>
    </form>
  </div>
</header>

<div id="delete-alert"></div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card" id="materials"><div class="card-body">
      <h2 class="h5 mb-3">Learning materials <span class="text-body-secondary fs-6">(<?= count($materials) ?>)</span></h2>
      <?php if (!$materials): ?>
        <p class="text-body-secondary">Nothing here yet. Add <?= e(strtolower(implode(', ', array_map(fn($x) => $x[1], array_slice($tpl['material_types'], 0, 3))))) ?> and more below.</p>
      <?php else: ?>
        <div class="list-group list-group-flush xp-manage-list">
          <?php foreach ($materials as $m): $pub = (int)$m['is_published']; ?>
            <div class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2<?= $pub ? '' : ' is-hidden' ?>" data-row>
              <span class="xp-type-ic" title="<?= e(ExploreTemplates::typeLabel($tpl, $m['type'])) ?>"><?= icon(ExploreTemplates::typeIcon($tpl, $m['type'])) ?></span>
              <div class="flex-grow-1">
                <span class="fw-semibold"><?= e($m['title']) ?></span> <span class="xp-hidden-tag">Hidden</span>
                <div class="small text-body-secondary"><?= e(ExploreTemplates::typeLabel($tpl, $m['type'])) ?><?= $m['language'] ? ' · ' . e($m['language']) : '' ?><?= $m['difficulty'] ? ' · ' . e(ucfirst($m['difficulty'])) : '' ?></div>
              </div>
              <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/materials/' . (int)$m['id'] . '/edit') ?>">Edit</a>
              <button class="btn btn-sm btn-ghost" type="button" data-toggle-url="<?= url('/teacher/materials/' . (int)$m['id'] . '/toggle') ?>"
                      title="<?= $pub ? 'Hide from students' : 'Show to students' ?>" aria-label="<?= $pub ? 'Hide from students' : 'Show to students' ?>"><?= icon($pub ? 'eye' : 'eye-off') ?></button>
              <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete <?= e($m['title']) ?>"
                      data-delete-url="<?= url('/teacher/materials/' . (int)$m['id'] . '/delete') ?>" data-confirm="Delete this material?"><?= icon('trash') ?></button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div></div>

    <div class="card mt-3" id="add-material"><div class="card-body">
      <h2 class="h5 mb-3"><?= icon('plus') ?> Add material</h2>
      <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/materials') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $m = null; $formKey = 'material'; $prefix = 'mat-'; require __DIR__ . '/_material_fields.php'; ?>
        <button class="btn btn-primary mt-3" type="submit">Add material</button>
      </form>
    </div></div>
  </div>

  <div class="col-lg-5">
    <div class="card"><div class="card-body">
      <h2 class="h5 mb-3"><?= e($tpl['topic_word']) ?> settings</h2>
      <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/update') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $formKey = 'topic'; $prefix = 'topic-'; require __DIR__ . '/_topic_fields.php'; ?>
        <button class="btn btn-outline-primary mt-3" type="submit">Save <?= strtolower(e($tpl['topic_word'])) ?></button>
      </form>
    </div></div>
  </div>
</div>
