<?php /* Teacher: a subject inside a course — its settings and its topics. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <span aria-current="page"><?= e($s['title']) ?></span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($tpl['label']) ?></span>
    <?php if (!(int)$s['is_published']): ?><span class="badge text-bg-secondary ms-1">Hidden</span><?php endif; ?>
    <h1 class="h3 mt-2 mb-1"><?= e($s['title']) ?></h1>
    <p class="text-body-secondary mb-0"><?= e($s['summary'] ?: 'Organise this subject into ' . strtolower($tpl['topic_word']) . 's, then add materials to each.') ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <a class="btn btn-primary" href="<?= url('/explore/' . (int)$s['id']) ?>"><?= icon('eye') ?> Open learning space</a>
    <form method="post" action="<?= url('/teacher/subjects/' . (int)$s['id'] . '/delete') ?>" onsubmit="return confirm('Delete this subject and all of its topics and materials?')">
      <?= Csrf::field() ?><button class="btn btn-outline-danger" type="submit"><?= icon('trash') ?> Delete</button>
    </form>
  </div>
</header>

<?php $stepHere = 'topics'; require __DIR__ . '/_steps.php'; ?>

<div id="delete-alert"></div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card"><div class="card-body">
      <h2 class="h5 mb-3"><?= e($tpl['topic_word']) ?>s <span class="text-body-secondary fs-6">(<?= count($topics) ?>)</span></h2>
      <?php if (!$topics): ?>
        <p class="text-body-secondary">No <?= strtolower(e($tpl['topic_word'])) ?>s yet. Add the first one below.</p>
      <?php else: ?>
        <ol class="list-group list-group-flush xp-manage-list">
          <?php foreach ($topics as $i => $t): $pub = (int)$t['is_published']; ?>
            <li class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2<?= $pub ? '' : ' is-hidden' ?>" data-row>
              <span class="xp-index"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <div class="flex-grow-1">
                <a class="fw-semibold" href="<?= url('/teacher/topics/' . (int)$t['id']) ?>"><?= e($t['title']) ?></a>
                <span class="xp-hidden-tag">Hidden</span>
                <div class="small text-body-secondary d-flex flex-wrap gap-2 align-items-center">
                  <?= difficulty_badge($t['difficulty']) ?> <span><?= (int)$t['material_count'] ?> materials</span>
                </div>
              </div>
              <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/topics/' . (int)$t['id']) ?>">Edit &amp; materials</a>
              <button class="btn btn-sm btn-ghost" type="button" data-toggle-url="<?= url('/teacher/topics/' . (int)$t['id'] . '/toggle') ?>"
                      title="<?= $pub ? 'Hide from students' : 'Show to students' ?>" aria-label="<?= $pub ? 'Hide from students' : 'Show to students' ?>"><?= icon($pub ? 'eye' : 'eye-off') ?></button>
              <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete <?= e($t['title']) ?>"
                      data-delete-url="<?= url('/teacher/topics/' . (int)$t['id'] . '/delete') ?>" data-confirm="Delete this topic and its materials?"><?= icon('trash') ?></button>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div></div>

    <div class="card mt-3" id="add-topic"><div class="card-body">
      <h2 class="h5 mb-3"><?= icon('plus') ?> Add a <?= strtolower(e($tpl['topic_word'])) ?></h2>
      <form method="post" action="<?= url('/teacher/subjects/' . (int)$s['id'] . '/topics') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $t = null; $formKey = 'topic'; $prefix = 'new-'; require __DIR__ . '/_topic_fields.php'; ?>
        <button class="btn btn-primary mt-3" type="submit">Add <?= strtolower(e($tpl['topic_word'])) ?></button>
      </form>
    </div></div>
  </div>

  <div class="col-lg-4">
    <div class="card"><div class="card-body">
      <h2 class="h5">Subject settings</h2>
      <form method="post" action="<?= url('/teacher/subjects/' . (int)$s['id'] . '/update') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <div class="mb-2">
          <label class="form-label" for="s-title">Name</label>
          <input class="form-control" id="s-title" name="title" required maxlength="150" value="<?= e($s['title']) ?>">
          <?= err($errors, 'subject_title') ?>
        </div>
        <div class="mb-2">
          <label class="form-label" for="s-summary">Summary</label>
          <textarea class="form-control" id="s-summary" name="summary" rows="3" maxlength="500"><?= e($s['summary']) ?></textarea>
        </div>
        <div class="mb-2">
          <label class="form-label" for="s-order">Order in course</label>
          <input class="form-control" type="number" id="s-order" name="sort_order" value="<?= (int)$s['sort_order'] ?>">
        </div>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="s-pub" name="is_published" value="1" <?= (int)$s['is_published'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="s-pub">Visible to students</label>
        </div>
        <button class="btn btn-outline-primary" type="submit">Save</button>
      </form>
    </div></div>
  </div>
</div>
