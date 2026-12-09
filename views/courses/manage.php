<?php /* Teacher: one course — subjects, enrollment, join code. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span><span aria-current="page"><?= e($c['title']) ?></span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($c['discipline_name']) ?></span>
    <?php if (!(int)$c['is_published']): ?><span class="badge text-bg-secondary ms-1">Draft: students cannot see it</span><?php endif; ?>
    <h1 class="h3 mt-2 mb-1"><?= e($c['title']) ?> <?php if ($c['code']): ?><span class="text-body-secondary fs-6"><?= e($c['code']) ?></span><?php endif; ?></h1>
    <p class="text-body-secondary mb-0"><?= e($tpl['label']) ?>: <?= e($tpl['tagline']) ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <a class="btn btn-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/insights') ?>"><?= icon('chart') ?> Class progress</a>
    <a class="btn btn-outline-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>"><?= icon('book') ?> Assignments<?php if ($toGrade): ?> <span class="score-pill is-mid ms-1"><?= (int)$toGrade ?> to grade</span><?php endif; ?></a>
    <a class="btn btn-outline-primary" href="<?= url('/courses/' . (int)$c['id']) ?>"><?= icon('eye') ?> Student view</a>
    <a class="btn btn-outline-secondary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
    <form method="post" action="<?= url('/teacher/courses/' . (int)$c['id'] . '/delete') ?>" onsubmit="return confirm('Delete this course with all its subjects, topics, materials and enrollments?')">
      <?= Csrf::field() ?><button class="btn btn-outline-danger" type="submit"><?= icon('trash') ?> Delete</button>
    </form>
  </div>
</header>

<?php
  // what should the teacher do next with this course?
  $emptySubject = null; $firstWithTopics = null;
  foreach ($subjects as $sx) {
      if (!(int)$sx['topic_count'] && !$emptySubject) $emptySubject = $sx;
      if ((int)$sx['topic_count'] && !$firstWithTopics) $firstWithTopics = $sx;
  }
  $tw = strtolower($tpl['topic_word']);
  $stepCounts = ['subjects' => count($subjects), 'topics' => (int)$counts['topics'], 'materials' => (int)$counts['materials'], 'students' => count($students)];
  if (!$subjects) { $stepHere = 'subjects'; $stepNext = ['Add your first subject using the form below.', '#add-subject', 'Add subject']; }
  elseif (!(int)$counts['topics']) { $stepHere = 'topics'; $stepNext = ['Open "' . $emptySubject['title'] . '" and add its first ' . $tw . '.', url('/teacher/subjects/' . (int)$emptySubject['id']) . '#add-topic', 'Add ' . $tw . 's']; }
  elseif (!(int)$counts['materials']) { $stepHere = 'materials'; $stepNext = ['Open a ' . $tw . ' in "' . $firstWithTopics['title'] . '" and add explanations, examples or practice.', url('/teacher/subjects/' . (int)$firstWithTopics['id']), 'Open subject']; }
  elseif (!$students) { $stepHere = 'students'; $stepNext = ['Share the join code ' . $c['join_code'] . ' with your class, or add students by email.', '#students', 'Invite students']; }
  elseif (!(int)$c['is_published']) { $stepHere = 'students'; $stepNext = ['The course is a draft. Publish it so enrolled students can see it.', url('/teacher/courses/' . (int)$c['id'] . '/edit'), 'Publish']; }
  else { $stepHere = 'students'; $stepNext = ['Everything is set up. Check what your students see.', url('/courses/' . (int)$c['id']), 'Student view']; }
  require __DIR__ . '/_steps.php';
?>
<?php if (!isset(Course::LEVELS[$c['level'] ?? ''])): ?>
  <div class="alert alert-info d-flex flex-wrap align-items-center gap-2" role="status">
    <span class="flex-grow-1"><strong>Set this course's level.</strong> Choose a class (6–12) or University so AI lesson plans and questions are written at the right level.</span>
    <a class="btn btn-sm btn-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/edit') ?>#level">Set level</a>
  </div>
<?php endif; ?>

<div id="delete-alert"></div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card"><div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Subjects</h2>
        <span class="small text-body-secondary"><?= count($subjects) ?> total</span>
      </div>
      <?php if (!$subjects): ?>
        <p class="text-body-secondary">No subjects yet. Add one below, for example <em><?= $tpl['key'] === 'medical' ? 'Cardiology' : ($tpl['key'] === 'algorithm' ? 'Data Structures &amp; Algorithms' : 'Principles of Management') ?></em>.</p>
      <?php else: ?>
        <div class="list-group list-group-flush xp-manage-list">
          <?php foreach ($subjects as $s): $pub = (int)$s['is_published']; ?>
            <div class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2<?= $pub ? '' : ' is-hidden' ?>" data-row>
              <div class="flex-grow-1">
                <a class="fw-semibold" href="<?= url('/teacher/subjects/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a>
                <span class="xp-hidden-tag">Hidden</span>
                <div class="small text-body-secondary"><?= (int)$s['topic_count'] ?> topic<?= (int)$s['topic_count'] === 1 ? '' : 's' ?><?= $s['summary'] ? ' · ' . e(excerpt($s['summary'], 90)) : '' ?></div>
              </div>
              <a class="btn btn-sm btn-outline-primary" href="<?= url('/explore/' . (int)$s['id']) ?>">Open</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/subjects/' . (int)$s['id']) ?>">Manage topics</a>
              <button class="btn btn-sm btn-ghost" type="button" data-toggle-url="<?= url('/teacher/subjects/' . (int)$s['id'] . '/toggle') ?>"
                      aria-label="<?= $pub ? 'Hide from students' : 'Show to students' ?>" title="<?= $pub ? 'Hide from students' : 'Show to students' ?>">
                <?= icon($pub ? 'eye' : 'eye-off') ?>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form class="xp-inline-form mt-3" id="add-subject" method="post" action="<?= url('/teacher/courses/' . (int)$c['id'] . '/subjects') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <h3 class="h6 mb-2"><?= icon('plus') ?> Add a subject</h3>
        <div class="row g-2">
          <div class="col-md-5"><label class="visually-hidden" for="subject-title">Subject name</label>
            <input class="form-control" id="subject-title" name="title" required maxlength="150" placeholder="Subject name"></div>
          <div class="col-md-5"><label class="visually-hidden" for="subject-summary">Summary</label>
            <input class="form-control" id="subject-summary" name="summary" maxlength="500" placeholder="One-line summary (optional)"></div>
          <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Add</button></div>
        </div>
        <input type="hidden" name="is_published" value="1">
        <?= err($errors, 'subject_title') ?>
      </form>
    </div></div>
  </div>

  <div class="col-lg-4" id="students">
    <div class="card mb-3"><div class="card-body">
      <h2 class="h5">Join code</h2>
      <p class="small text-body-secondary">Students enter this code on their <strong>Courses</strong> page to join.</p>
      <div class="xp-joincode">
        <code id="join-code"><?= e($c['join_code']) ?></code>
        <button class="btn btn-sm btn-ghost" type="button" data-copy="#join-code" aria-label="Copy join code"><?= icon('copy') ?></button>
      </div>
      <form method="post" action="<?= url('/teacher/courses/' . (int)$c['id'] . '/join-code') ?>" class="mt-2" onsubmit="return confirm('Make a new code? The current code will stop working.')">
        <?= Csrf::field() ?><button class="btn btn-sm btn-link px-0" type="submit">Make a new code</button>
      </form>
    </div></div>

    <div class="card"><div class="card-body">
      <h2 class="h5">Students <span class="text-body-secondary fs-6">(<?= count($students) ?>)</span></h2>
      <form class="d-flex gap-2 mb-3" method="post" action="<?= url('/teacher/courses/' . (int)$c['id'] . '/students') ?>">
        <?= Csrf::field() ?>
        <label class="visually-hidden" for="student-email">Student email</label>
        <input class="form-control form-control-sm" type="email" id="student-email" name="email" placeholder="Add by student email" required>
        <button class="btn btn-sm btn-outline-primary text-nowrap flex-shrink-0" type="submit">Add</button>
      </form>
      <?php if (!$students): ?>
        <p class="small text-body-secondary mb-0">Nobody has joined yet.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0 xp-student-list">
          <?php foreach ($students as $st): ?>
            <li class="d-flex justify-content-between align-items-center gap-2" data-row>
              <span><span class="fw-semibold"><?= e($st['name']) ?></span>
                <span class="d-block small text-body-secondary"><?= (int)$st['topics_done'] ?> topics completed</span></span>
              <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Remove <?= e($st['name']) ?>"
                      data-delete-url="<?= url('/teacher/courses/' . (int)$c['id'] . '/students/' . (int)$st['id'] . '/remove') ?>"
                      data-confirm="Remove <?= e($st['name']) ?> from this course?"><?= icon('trash') ?></button>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div></div>
  </div>
</div>
