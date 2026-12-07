<?php
/* Student home: 1) what to do next, 2) shortcuts, 3) my courses, 4) how I'm doing, 5) extras that have content. */
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$totalTopics = array_sum(array_column($courses, 'topic_total'));
$doneTopics = array_sum(array_column($courses, 'topic_done'));
$hasQuizData = $progress || $weak;
?>

<!-- 1. What to do next -->
<header class="ocean-welcome home-hero">
  <div class="home-hero-text">
    <div class="ocean-welcome-kicker"><?= e(date('l, j F')) ?></div>
    <h1 class="h3 mt-1 mb-2"><?= $greet ?>, <?= e(Auth::user()['name']) ?></h1>
    <?php if ($next): ?>
      <p class="mb-0">Pick up where you left off.</p>
    <?php elseif ($courses): ?>
      <p class="mb-0">You have finished every topic your teachers have published so far. Great work. Take a quiz to check what you remember.</p>
    <?php else: ?>
      <p class="mb-0">Start by joining a course. Your teacher gives you an 8-character join code.</p>
    <?php endif; ?>
  </div>

  <?php if ($next): ?>
    <a class="next-card" href="<?= url('/explore/' . (int)$next['subject_id'] . '/topics/' . (int)$next['topic_id']) ?>" style="<?= accent_style($next['accent']) ?>">
      <span class="next-label"><?= icon('play') ?> Continue learning</span>
      <strong class="next-title"><?= e($next['topic_title']) ?></strong>
      <span class="next-path"><?= e($next['course_title']) ?> · <?= e($next['subject_title']) ?></span>
      <span class="btn btn-primary btn-sm mt-2 align-self-start" aria-hidden="true">Open topic <?= icon('arrow-right') ?></span>
    </a>
  <?php elseif ($courses): ?>
    <a class="next-card" href="<?= url('/student/quiz') ?>">
      <span class="next-label"><?= icon('target') ?> Suggested next</span>
      <strong class="next-title">Take a practice quiz</strong>
      <span class="next-path">Up to <?= Quiz::QUESTIONS_PER_QUIZ ?> questions on the subject you choose</span>
      <span class="btn btn-primary btn-sm mt-2 align-self-start" aria-hidden="true">Start quiz <?= icon('arrow-right') ?></span>
    </a>
  <?php else: ?>
    <form class="next-card join-card" method="post" action="<?= url('/student/courses/join') ?>">
      <?= Csrf::field() ?>
      <label class="next-label" for="home-join"><?= icon('key') ?> Join a course</label>
      <div class="d-flex gap-2">
        <input class="form-control xp-code-input" id="home-join" name="join_code" required maxlength="8" placeholder="e.g. K7P2QX9M" autocomplete="off">
        <button class="btn btn-primary" type="submit">Join</button>
      </div>
      <span class="next-path">No code yet? Ask your teacher. Meanwhile you can use the AI tutor and quizzes below.</span>
    </form>
  <?php endif; ?>
</header>

<!-- 2. Shortcuts -->
<nav class="quick-grid mb-4" aria-label="Shortcuts">
  <a class="quick-tile" href="<?= url('/student/quiz') ?>"><span class="quick-ic"><?= icon('target') ?></span><span><strong>Practice quiz</strong><small>Test yourself and find weak topics</small></span></a>
  <?php if (Auth::canUseAi()): ?><a class="quick-tile" href="<?= url('/ai') ?>"><span class="quick-ic"><?= icon('sparkles') ?></span><span><strong>Ask the AI tutor</strong><small>Explanations in Bangla or English</small></span></a><?php endif; ?>
  <a class="quick-tile" href="<?= url('/resources') ?>"><span class="quick-ic"><?= icon('book') ?></span><span><strong>Library</strong><small>Notes and links from teachers</small></span></a>
  <a class="quick-tile" href="<?= url('/groups') ?>"><span class="quick-ic"><?= icon('users') ?></span><span><strong>Study groups</strong><small>Learn together with classmates</small></span></a>
</nav>

<?php if ($reviewDue): ?>
<section class="card mb-4" aria-labelledby="review-h"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <h2 class="h5 mb-1" id="review-h"><?= icon('history') ?> Today's review</h2>
    <span class="small text-body-secondary"><?= $reviewDue ?> question<?= $reviewDue === 1 ? '' : 's' ?> you missed before. A few minutes now helps you remember for the exam.</span>
  </div>
  <a class="btn btn-primary" href="<?= url('/student/review') ?>">Start review</a>
</div></section>
<?php endif; ?>

<?php if ($dueSoon): ?>
<section class="card due-soon mb-4" aria-labelledby="due-h"><div class="card-body">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h5 mb-0" id="due-h"><?= icon('history') ?> Due soon</h2>
    <span class="small text-body-secondary">Next <?= Assignment::DUE_SOON_DAYS ?> days, not submitted yet</span>
  </div>
  <ul class="list-unstyled link-list mb-0">
    <?php foreach ($dueSoon as $d): ?>
      <li><a class="d-flex flex-wrap justify-content-between gap-2" href="<?= url('/assignments/' . (int)$d['id']) ?>">
        <span><strong><?= e($d['title']) ?></strong> <span class="small text-body-secondary">· <?= e($d['course_title']) ?></span></span>
        <span class="asg-status is-due-soon"><?= e(due_label($d['due_at'])) ?></span>
      </a></li>
    <?php endforeach; ?>
  </ul>
</div></section>
<?php endif; ?>

<!-- 3. My courses -->
<?php if ($courses): ?>
<section class="home-section" aria-labelledby="courses-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="courses-h">My courses</h2>
      <p class="small text-body-secondary mb-0"><?= (int)$doneTopics ?> of <?= (int)$totalTopics ?> topics completed across <?= count($courses) ?> course<?= count($courses) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('/student/courses') ?>">All courses &amp; join</a>
  </div>
  <div class="row g-3">
    <?php foreach (array_slice($courses, 0, 3) as $c): $pct = (int)$c['topic_total'] ? (int)round($c['topic_done'] / $c['topic_total'] * 100) : 0; ?>
      <div class="col-md-6 col-lg-4">
        <a class="xp-subject-card" href="<?= url('/courses/' . (int)$c['id']) ?>" style="<?= accent_style($c['accent']) ?>">
          <span class="xp-kicker mb-1"><?= e($c['discipline_short'] ?: $c['discipline_name']) ?> · <?= e($c['teacher_name']) ?></span>
          <strong class="mb-3 fs-6"><?= e($c['title']) ?></strong>
          <div class="progress" role="progressbar" aria-label="<?= e($c['title']) ?> progress" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar xp-bar" style="width: <?= $pct ?>%"></div></div>
          <span class="d-flex justify-content-between small text-body-secondary mt-2"><span><?= (int)$c['topic_done'] ?> / <?= (int)$c['topic_total'] ?> topics</span><span><?= $pct ?>%</span></span>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 4. How I'm doing -->
<section class="home-section" aria-labelledby="progress-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="progress-h">How you're doing</h2>
      <p class="small text-body-secondary mb-0">Built from your practice quiz answers.</p>
    </div>
    <?php if ($recent): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('/student/quiz/history') ?>">Quiz history</a><?php endif; ?>
  </div>

  <?php if (!$hasQuizData): ?>
    <div class="card"><div class="card-body d-flex flex-wrap align-items-center gap-3">
      <span class="quick-ic"><?= icon('chart') ?></span>
      <div class="flex-grow-1">
        <strong>No quiz results yet</strong>
        <p class="small text-body-secondary mb-0">Take one practice quiz and this section will show your scores over time and the topics worth revising.</p>
      </div>
      <a class="btn btn-primary" href="<?= url('/student/quiz') ?>">Take a quiz</a>
    </div></div>
  <?php else: ?>
    <div class="row g-3">
      <div class="col-lg-8">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6 mb-3">Scores over time</h3>
          <?php if (!$progress): ?>
            <p class="text-body-secondary mb-0">Your scores will appear here after your first quiz.</p>
          <?php else: ?>
            <div style="height:240px"><canvas id="progressChart" aria-label="Quiz scores over time"></canvas></div>
            <script>
              document.addEventListener('DOMContentLoaded', function () {
                const rows = <?= json_encode($progress, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
                const dark = document.documentElement.getAttribute('data-bs-theme') !== 'light';
                new Chart(document.getElementById('progressChart'), {
                  type: 'line',
                  data: {
                    labels: rows.map(r => r.created_at.substring(5, 10) + ' ' + r.subject_name),
                    datasets: [{ label: 'Score %', data: rows.map(r => Number(r.percent)), borderColor: dark ? '#5fe0d6' : '#0f7d86', backgroundColor: dark ? 'rgba(95, 224, 214, .12)' : 'rgba(15, 125, 134, .12)', pointBackgroundColor: '#e7b36c', fill: true, tension: .3 }]
                  },
                  options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: {
                    y: { min: 0, max: 100, ticks: { color: dark ? '#8ea7b7' : '#42626f' }, grid: { color: dark ? 'rgba(150, 225, 232, .08)' : 'rgba(8, 72, 84, .08)' } },
                    x: { ticks: { color: dark ? '#8ea7b7' : '#42626f' }, grid: { display: false } } } }
                });
              });
            </script>
          <?php endif; ?>
        </div></div>
      </div>
      <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6 mb-1">Topics to revise</h3>
          <?php if (!$weak): ?>
            <p class="text-body-secondary small mb-0">Nothing to revise right now. Topics appear here once you answer at least 3 questions on them and score below 60%.</p>
          <?php else: ?>
            <p class="small text-body-secondary">Below 60% in your quizzes.</p>
            <ul class="list-unstyled revise-list mb-0">
              <?php foreach ($weak as $w): ?>
                <li>
                  <div class="d-flex justify-content-between gap-2"><strong><?= e($w['topic_name']) ?></strong><span class="badge text-bg-danger"><?= (int)$w['percent'] ?>%</span></div>
                  <div class="small text-body-secondary"><?= e($w['subject_name']) ?> · <?= (int)$w['correct'] ?>/<?= (int)$w['answered'] ?> correct</div>
                  <div class="d-flex gap-2 mt-1">
                    <a class="btn btn-sm btn-outline-primary" href="<?= url('/student/quiz/start?subject_id=' . (int)$w['subject_id'] . '&topic_id=' . (int)$w['id']) ?>">Practise</a>
                    <?php if (Auth::canUseAi()): ?><a class="btn btn-sm btn-ghost" href="<?= url('/ai') ?>">Ask AI</a><?php endif; ?>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div></div>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- 5. Extras: only the boxes that have something in them -->
<?php if ($recommended || $recent || $groups): ?>
<section class="home-section" aria-label="More for you">
  <div class="row g-3">
    <?php if ($recommended): ?>
      <div class="col-md">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6">Recommended reading</h3>
          <p class="small text-body-secondary">Picked for your weak topics.</p>
          <ul class="list-unstyled link-list mb-0">
            <?php foreach ($recommended as $r): ?><li><a href="<?= url('/resources/' . (int)$r['id']) ?>"><?= icon('book') ?> <?= e($r['title']) ?></a></li><?php endforeach; ?>
          </ul>
        </div></div>
      </div>
    <?php endif; ?>
    <?php if ($recent): ?>
      <div class="col-md">
        <div class="card h-100"><div class="card-body">
          <h3 class="h6">Recent quizzes</h3>
          <ul class="list-unstyled link-list mb-0">
            <?php foreach ($recent as $a): $p = $a['total'] ? (int)round($a['score'] / $a['total'] * 100) : 0; ?>
              <li><a href="<?= url('/student/quiz/result/' . (int)$a['id']) ?>" class="d-flex justify-content-between gap-2"><span><?= e($a['subject_name']) ?></span><span class="text-body-secondary"><?= (int)$a['score'] ?>/<?= (int)$a['total'] ?> · <?= $p ?>%</span></a></li>
            <?php endforeach; ?>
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
