<?php /* Teacher: all assignments of one course + "New assignment" form. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <span aria-current="page">Assignments</span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($c['discipline_name']) ?></span>
    <h1 class="h3 mt-2 mb-1">Assignments</h1>
    <p class="text-body-secondary mb-0">Post work with a deadline, collect answers and files, and grade them with a rubric.</p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <a class="btn btn-primary" href="#new"><?= icon('plus') ?> New assignment</a>
    <a class="btn btn-outline-secondary" href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= icon('edit') ?> Manage course</a>
  </div>
</header>

<div id="delete-alert"></div>

<?php if (!$items): ?>
  <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    <span class="quick-ic"><?= icon('book') ?></span>
    <div class="flex-grow-1"><strong>No assignments yet</strong><p class="small text-body-secondary mb-0">Create the first one below. Enrolled students see it on the course page and on their home page when it is due soon.</p></div>
  </div></div>
<?php else: ?>
  <div class="asg-list mb-4">
    <?php foreach ($items as $it): $pub = (int)$it['is_published']; $late = $it['due_at'] && strtotime($it['due_at']) < time(); ?>
      <article class="asg-row<?= $pub ? '' : ' is-hidden' ?>" data-row>
        <div class="asg-row-main">
          <a class="asg-row-title" href="<?= url('/teacher/assignments/' . (int)$it['id']) ?>"><?= e($it['title']) ?></a>
          <span class="xp-hidden-tag">Hidden</span>
          <div class="small text-body-secondary">
            <?= $it['due_at'] ? e(format_date($it['due_at'])) . ' · <span class="' . ($late ? 'text-danger-emphasis' : '') . '">' . e(due_label($it['due_at'])) . '</span>' : 'No deadline' ?>
            · <?= (int)$it['max_points'] ?> points
          </div>
        </div>
        <div class="asg-row-stats">
          <span class="small"><strong><?= (int)$it['submitted'] ?></strong> / <?= (int)$students ?> submitted</span>
          <?php if ((int)$it['to_grade']): ?><span class="score-pill is-mid"><?= (int)$it['to_grade'] ?> to grade</span><?php endif; ?>
        </div>
        <div class="asg-row-actions">
          <a class="btn btn-sm btn-primary" href="<?= url('/teacher/assignments/' . (int)$it['id']) ?>"><?= (int)$it['to_grade'] ? 'Grade' : 'Open' ?></a>
          <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/assignments/' . (int)$it['id'] . '/edit') ?>">Edit</a>
          <button class="btn btn-sm btn-ghost" type="button" data-toggle-url="<?= url('/teacher/assignments/' . (int)$it['id'] . '/toggle') ?>"
                  title="<?= $pub ? 'Hide from students' : 'Show to students' ?>" aria-label="<?= $pub ? 'Hide from students' : 'Show to students' ?>"><?= icon($pub ? 'eye' : 'eye-off') ?></button>
          <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete <?= e($it['title']) ?>"
                  data-delete-url="<?= url('/teacher/assignments/' . (int)$it['id'] . '/delete') ?>" data-confirm="Delete this assignment and all its submissions and files?"><?= icon('trash') ?></button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="card" id="new" aria-labelledby="new-h"><div class="card-body">
  <h2 class="h5 mb-3" id="new-h"><?= icon('plus') ?> New assignment</h2>
  <form method="post" action="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <?php require __DIR__ . '/_fields.php'; ?>
    <button class="btn btn-primary mt-3" type="submit">Create assignment</button>
  </form>
</div></section>
