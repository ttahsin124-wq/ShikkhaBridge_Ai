<?php /* Course page (students and teachers): the subjects, each opening its department's learning space. */
$theme = 'xp-' . $tpl['key']; ?>
<div class="<?= e($theme) ?>" style="<?= accent_style($c['accent']) ?>">
  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url($canManage ? '/teacher/courses' : '/student/courses') ?>">Courses</a><span>/</span><span aria-current="page"><?= e($c['title']) ?></span>
  </nav>

  <header class="xp-course-hero">
    <div class="xp-course-hero-text">
      <span class="xp-chip"><?= e($c['discipline_name']) ?></span>
      <h1 class="mt-3 mb-2"><?= e($c['title']) ?></h1>
      <p class="text-body-secondary mb-3"><?= e($c['description'] ?: $tpl['tagline']) ?></p>
      <div class="d-flex flex-wrap gap-3 small text-body-secondary">
        <span><?= icon('teacher') ?> <?= e($c['teacher_name']) ?></span>
        <?php if ($c['code']): ?><span><?= icon('book') ?> <?= e($c['code']) ?></span><?php endif; ?>
        <span><?= icon('layers') ?> <?= count($subjects) ?> subject<?= count($subjects) === 1 ? '' : 's' ?></span>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-start">
      <?php if ($canManage): ?>
        <a class="btn btn-outline-primary" href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= icon('edit') ?> Manage course</a>
      <?php else: ?>
        <form method="post" action="<?= url('/student/courses/' . (int)$c['id'] . '/leave') ?>" onsubmit="return confirm('Leave this course?')">
          <?= Csrf::field() ?><button class="btn btn-sm btn-ghost text-body-secondary" type="submit">Leave course</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <?php if ($level && $level['path']): $lt = $level['topic']; ?>
    <section class="card mb-4" aria-labelledby="lvl-h"><div class="card-body d-flex flex-wrap align-items-center gap-3">
      <div class="flex-grow-1">
        <h2 class="h6 text-body-secondary text-uppercase mb-1" id="lvl-h">Your level</h2>
        <?php if ($lt): ?>
          <div><strong><?= e($lt['title']) ?></strong> <span class="small text-body-secondary">· topic <?= (int)$level['index'] + 1 ?> of <?= count($level['path']) ?></span></div>
          <div class="small text-body-secondary">A topic counts as mastered at <?= Level::MASTERY ?>%+ on its "Check yourself".<?= (int)$c['mastery_gate'] ? ' Later topics open as you master each one.' : '' ?></div>
        <?php else: ?>
          <div><strong>All <?= count($level['path']) ?> topics mastered.</strong> Well done!</div>
        <?php endif; ?>
      </div>
      <?php if ($lt): ?><a class="btn btn-primary" href="<?= url('/explore/' . (int)$lt['subject_id'] . '/topics/' . (int)$lt['id']) ?>">Continue here</a><?php endif; ?>
      <?php if ((int)$level['index'] === 0): ?><a class="btn btn-outline-primary" href="<?= url('/courses/' . (int)$c['id'] . '/placement') ?>">Know some of this already? Find your level</a><?php endif; ?>
    </div></section>
  <?php endif; ?>

  <?php if ($assignments || $canManage): ?>
    <section class="mb-4" aria-labelledby="asg-h">
      <div class="home-section-head">
        <h2 class="h5 mb-0" id="asg-h">Assignments</h2>
        <?php if ($canManage): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>">Manage assignments</a><?php endif; ?>
      </div>
      <?php if (!$assignments): ?>
        <p class="small text-body-secondary">No assignments yet.</p>
      <?php else: ?>
        <div class="asg-cards">
          <?php foreach ($assignments as $as): [$label, $mod] = $canManage ? [$as['due_at'] ? due_label($as['due_at']) : 'No deadline', 'open'] : assignment_status($as); ?>
            <a class="asg-card<?= (int)$as['is_published'] ? '' : ' is-hidden' ?>" href="<?= url('/assignments/' . (int)$as['id']) ?>">
              <strong><?= e($as['title']) ?> <span class="xp-hidden-tag">Hidden</span></strong>
              <span class="small text-body-secondary"><?= $as['due_at'] ? 'Due ' . e(format_date($as['due_at'])) : 'No deadline' ?> · <?= (int)$as['max_points'] ?> pts</span>
              <span class="asg-status is-<?= e($mod) ?>"><?= e($label) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if (!$subjects): ?>
    <div class="xp-empty">
      <div class="icon-3d tone-indigo mb-3"><?= icon('layers') ?></div>
      <h2 class="h5">No subjects yet</h2>
      <p class="text-body-secondary mb-0"><?= $canManage ? 'Add a subject from the course manager.' : 'Your teacher has not published any subjects yet. Check back soon.' ?></p>
    </div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($subjects as $i => $s):
        $pct = (int)$s['topic_count'] ? (int)round($s['done_count'] / $s['topic_count'] * 100) : 0; ?>
        <div class="col-md-6 col-lg-4">
          <a class="xp-subject-card<?= (int)$s['is_published'] ? '' : ' is-hidden' ?>" href="<?= url('/explore/' . (int)$s['id']) ?>" data-tilt>
            <span class="xp-subject-index"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <h2 class="h5 mb-1"><?= e($s['title']) ?> <span class="xp-hidden-tag">Hidden</span></h2>
            <p class="small text-body-secondary mb-3"><?= e(excerpt($s['summary'], 120)) ?></p>
            <div class="d-flex justify-content-between small mb-1">
              <span><?= (int)$s['topic_count'] ?> <?= strtolower(e($tpl['topic_word'])) ?>s</span>
              <?php if (!$canManage): ?><span><?= $pct ?>% done</span><?php endif; ?>
            </div>
            <?php if (!$canManage): ?>
              <div class="progress" role="progressbar" aria-label="Subject progress" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar xp-bar" style="width: <?= $pct ?>%"></div></div>
            <?php endif; ?>
            <span class="xp-subject-go">Explore <?= icon('arrow-right') ?></span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
