<?php
/* Teacher home: 1) greeting + main action, 2) setup checklist until the first course is ready,
   3) shortcuts, 4) my courses with what each still needs, 5) how students are doing, 6) my content. */
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstCourse = $courses[0] ?? null;
$steps = [
    ['Create a course', 'Pick your department, e.g. CSE or Medical.', (int)($setup['courses'] ?? 0), '/teacher/courses/create', 'Create course'],
    ['Add a subject', 'A big area inside the course, e.g. "Graph Algorithms".', (int)($setup['subjects'] ?? 0), $firstCourse ? '/teacher/courses/' . (int)$firstCourse['id'] : '/teacher/courses', 'Add subject'],
    ['Add topics', 'Split the subject into lessons, e.g. "BFS".', (int)($setup['topics'] ?? 0), $firstCourse ? '/teacher/courses/' . (int)$firstCourse['id'] : '/teacher/courses', 'Add topics'],
    ['Add learning materials', 'Explanations, code, cases, problems or links.', (int)($setup['materials'] ?? 0), $firstCourse ? '/teacher/courses/' . (int)$firstCourse['id'] : '/teacher/courses', 'Add materials'],
    ['Invite students', 'Share the course join code with your class.', (int)($setup['students'] ?? 0), $firstCourse ? '/teacher/courses/' . (int)$firstCourse['id'] . '#students' : '/teacher/courses', 'Get join code'],
];
$doneSteps = count(array_filter($steps, fn($s) => $s[2] > 0));
$nextStep = null;
foreach ($steps as $i => $s) { if ($s[2] === 0) { $nextStep = $i; break; } }
$hasInsights = $summary['answers'] || $topics || $hardest;
?>

<!-- 1. Greeting -->
<header class="ocean-welcome home-hero">
  <div class="home-hero-text">
    <div class="ocean-welcome-kicker"><?= e(date('l, j F')) ?><?= $isAdminView ? ' · Admin view: all teachers' : '' ?></div>
    <h1 class="h3 mt-1 mb-2"><?= $greet ?>, <?= e(Auth::user()['name']) ?></h1>
    <p class="mb-0">
      <?php if ($nextStep !== null): ?>Your next step: <strong><?= e(strtolower($steps[$nextStep][0])) ?></strong>.
      <?php elseif ($hasInsights): ?>Here is what your students are working on and where they need help.
      <?php else: ?>Your course is ready. Once students take quizzes, their results show up below.<?php endif; ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-self-center">
    <?php if ($draftCount): ?>
      <a class="btn btn-outline-primary" href="<?= url('/teacher/drafts') ?>"><?= icon('sparkles') ?> AI drafts <span class="badge text-bg-warning"><?= $draftCount ?></span></a>
    <?php endif; ?>
    <?php if ($nextStep !== null): ?>
      <a class="btn btn-primary" href="<?= url($steps[$nextStep][3]) ?>"><?= e($steps[$nextStep][4]) ?> <?= icon('arrow-right') ?></a>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= url('/teacher/courses') ?>">Open my courses <?= icon('arrow-right') ?></a>
    <?php endif; ?>
  </div>
</header>

<!-- 2. Setup checklist (until every step has been done once) -->
<?php if ($nextStep !== null): ?>
<section class="card setup-card mb-4" aria-labelledby="setup-h"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h2 class="h5 mb-0" id="setup-h">Get your first course ready</h2>
      <p class="small text-body-secondary mb-0">Five steps. Each one ticks itself off when you do it.</p>
    </div>
    <span class="setup-count"><?= $doneSteps ?> / <?= count($steps) ?> done</span>
  </div>
  <div class="progress mb-3" role="progressbar" aria-label="Setup progress" aria-valuenow="<?= $doneSteps ?>" aria-valuemin="0" aria-valuemax="<?= count($steps) ?>"><div class="progress-bar" style="width: <?= round($doneSteps / count($steps) * 100) ?>%"></div></div>
  <ol class="setup-steps list-unstyled mb-0">
    <?php foreach ($steps as $i => [$label, $help, $n, $href, $cta]): $state = $n > 0 ? 'done' : ($i === $nextStep ? 'current' : 'todo'); ?>
      <li class="is-<?= $state ?>">
        <span class="setup-dot" aria-hidden="true"><?= $state === 'done' ? icon('check') : $i + 1 ?></span>
        <div class="flex-grow-1">
          <strong><?= e($label) ?></strong><span class="visually-hidden"> (<?= $state === 'done' ? 'done' : 'not done yet' ?>)</span>
          <div class="small text-body-secondary"><?= e($help) ?></div>
        </div>
        <?php if ($state === 'current'): ?><a class="btn btn-sm btn-primary" href="<?= url($href) ?>"><?= e($cta) ?></a><?php endif; ?>
        <?php if ($state === 'done'): ?><span class="small text-body-secondary"><?= $n ?></span><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</div></section>
<?php endif; ?>

<!-- 3. Shortcuts -->
<nav class="quick-grid mb-4" aria-label="Shortcuts">
  <a class="quick-tile" href="<?= url('/teacher/courses/create') ?>"><span class="quick-ic"><?= icon('plus') ?></span><span><strong>New course</strong><small>Subjects, topics and materials</small></span></a>
  <a class="quick-tile" href="<?= url('/teacher/questions') ?>"><span class="quick-ic"><?= icon('target') ?></span><span><strong>Add quiz questions</strong><small>For students' practice quizzes</small></span></a>
  <a class="quick-tile" href="<?= url('/teacher/resources/create') ?>"><span class="quick-ic"><?= icon('book') ?></span><span><strong>Share a resource</strong><small>Notes or a link for the library</small></span></a>
  <a class="quick-tile" href="<?= url('/groups/create') ?>"><span class="quick-ic"><?= icon('users') ?></span><span><strong>Start a study group</strong><small>Guide students in a subject</small></span></a>
</nav>

<!-- 4. My courses -->
<?php if ($courses): ?>
<section class="home-section" aria-labelledby="courses-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="courses-h"><?= $isAdminView ? 'All courses' : 'My courses' ?></h2>
      <p class="small text-body-secondary mb-0">Open a course to add subjects, topics and materials, or to invite students.</p>
    </div>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('/teacher/courses') ?>">All courses</a>
  </div>
  <div class="row g-3">
    <?php foreach ($courses as $c):
      $hint = !(int)$c['is_published'] ? ['Draft: students cannot see it yet', 'warn']
            : (!(int)$c['subject_count'] ? ['Next: add a subject', 'warn']
            : (!(int)$c['topic_count'] ? ['Next: add topics to a subject', 'warn']
            : (!(int)$c['student_count'] ? ['Next: share join code ' . $c['join_code'], 'warn'] : [(int)$c['student_count'] . ' student' . ((int)$c['student_count'] === 1 ? '' : 's') . ' enrolled', 'ok']))); ?>
      <div class="col-md-6 col-xl-4 course-col">
        <a class="xp-subject-card" href="<?= url('/teacher/courses/' . (int)$c['id']) ?>" style="<?= accent_style($c['accent']) ?>">
          <span class="xp-kicker mb-1"><?= e($c['discipline_short'] ?: $c['discipline_name']) ?><?= $c['code'] ? ' · ' . e($c['code']) : '' ?></span>
          <strong class="fs-6 mb-1"><?= e($c['title']) ?></strong>
          <span class="small text-body-secondary mb-3"><?= (int)$c['subject_count'] ?> subject<?= (int)$c['subject_count'] === 1 ? '' : 's' ?><?= $isAdminView ? ' · ' . e($c['teacher_name']) : '' ?></span>
          <span class="course-hint is-<?= $hint[1] ?>"><?= icon($hint[1] === 'ok' ? 'check' : 'arrow-right') ?> <?= e($hint[0]) ?></span>
        </a>
        <?php if ($c['to_grade']): ?>
          <a class="course-progress-link is-grade" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>"><?= icon('book') ?> <?= (int)$c['to_grade'] ?> submission<?= $c['to_grade'] === 1 ? '' : 's' ?> to check</a>
        <?php endif; ?>
        <?php if ((int)$c['student_count']): ?>
          <a class="course-progress-link<?= $c['attention'] ? ' is-alert' : '' ?>" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/insights') ?>">
            <?= icon($c['attention'] ? 'target' : 'chart') ?>
            <?= $c['attention'] ? (int)$c['attention'] . ' student' . ($c['attention'] === 1 ? '' : 's') . ' need' . ($c['attention'] === 1 ? 's' : '') . ' attention' : 'Class progress' ?>
          </a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 5. How students are doing -->
<section class="home-section" aria-labelledby="insights-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="insights-h">How your students are doing</h2>
      <p class="small text-body-secondary mb-0">From practice quizzes that use your questions.</p>
    </div>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('/teacher/questions') ?>">Question bank</a>
  </div>

  <?php if (!$hasInsights): ?>
    <div class="card"><div class="card-body d-flex flex-wrap align-items-center gap-3">
      <span class="quick-ic"><?= icon('chart') ?></span>
      <div class="flex-grow-1">
        <strong>No quiz answers yet</strong>
        <p class="small text-body-secondary mb-0">
          <?= (int)$counts['questions'] === 0 ? 'Add a few quiz questions first. When students practise with them, you will see which topics they struggle with.' : 'You have ' . (int)$counts['questions'] . ' question' . ((int)$counts['questions'] === 1 ? '' : 's') . ' ready. Results appear here as soon as students take quizzes.' ?>
        </p>
      </div>
      <?php if ((int)$counts['questions'] === 0): ?><a class="btn btn-primary" href="<?= url('/teacher/questions') ?>">Add questions</a><?php endif; ?>
    </div></div>
  <?php else: ?>
    <div class="row g-3 mb-3">
      <?php foreach ([
        [$summary['students'], 'Students who answered', 'users'],
        [$summary['answers'] ? $summary['percent'] . '%' : '–', 'Average accuracy', 'target'],
        [$counts['questions'], 'Questions in your bank', 'check'],
        [$counts['resources'], 'Resources published', 'book'],
      ] as [$value, $label, $ic]): ?>
        <div class="col-6 col-md-3">
          <div class="card h-100 stat-tile"><div class="card-body">
            <span class="stat-ic"><?= icon($ic) ?></span>
            <div class="stat-num"><?= e($value) ?></div>
            <div class="small text-body-secondary"><?= e($label) ?></div>
          </div></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="row g-3">
      <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6">Topic accuracy <span class="small text-body-secondary fw-normal">(lowest first)</span></h3>
          <?php if (!$topics): ?>
            <p class="text-body-secondary small mb-0">Not enough answers per topic yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Topic</th><th class="text-end">Answers</th><th style="width:40%">Accuracy</th></tr></thead>
                <tbody>
                <?php foreach ($topics as $t): $pct = (int)$t['percent']; $tone = $pct < 60 ? 'danger' : ($pct < 80 ? 'warning' : 'success'); ?>
                  <tr>
                    <td><?= e($t['topic_name']) ?> <span class="small text-body-secondary">(<?= e($t['subject_name']) ?>)</span></td>
                    <td class="text-end"><?= (int)$t['answered'] ?></td>
                    <td><div class="d-flex align-items-center gap-2">
                      <div class="progress flex-grow-1" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($t['topic_name']) ?> accuracy"><div class="progress-bar bg-<?= $tone ?>" style="width: <?= $pct ?>%"></div></div>
                      <span class="small"><?= $pct ?>%</span>
                    </div></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div></div>
      </div>
      <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6">Most-missed questions</h3>
          <?php if (!$hardest): ?>
            <p class="text-body-secondary small mb-0">A question appears here after at least <?= Quiz::MIN_ANSWERS ?> answers.</p>
          <?php else: ?>
            <ul class="list-unstyled link-list mb-0">
              <?php foreach ($hardest as $h): ?>
                <li class="d-flex justify-content-between gap-2"><span><?= e($h['question_text']) ?></span><span class="badge text-bg-danger align-self-start"><?= (int)$h['percent'] ?>%</span></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div></div>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- 6. My content: only boxes that have something -->
<?php if ($recentResources || $groups): ?>
<section class="home-section" aria-label="My content">
  <div class="row g-3">
    <?php if ($recentResources): ?>
      <div class="col-md">
        <div class="card h-100"><div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2"><h3 class="h6 mb-0">Recent resources</h3><a class="small" href="<?= url('/teacher/resources') ?>">Manage all</a></div>
          <ul class="list-unstyled link-list mb-0">
            <?php foreach ($recentResources as $r): ?><li><a href="<?= url('/resources/' . (int)$r['id']) ?>" class="d-flex justify-content-between gap-2"><span><?= e($r['title']) ?></span><span class="small text-body-secondary text-nowrap"><?= e($r['subject_name']) ?></span></a></li><?php endforeach; ?>
          </ul>
        </div></div>
      </div>
    <?php endif; ?>
    <?php if ($groups): ?>
      <div class="col-md">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6">My study groups</h3>
          <ul class="list-unstyled link-list mb-0">
            <?php foreach ($groups as $g): ?><li><a href="<?= url('/groups/' . (int)$g['id']) ?>"><?= icon('users') ?> <?= e($g['name']) ?> <span class="small text-body-secondary">· <?= e($g['subject_name']) ?></span></a></li><?php endforeach; ?>
          </ul>
        </div></div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
