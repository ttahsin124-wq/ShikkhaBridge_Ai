<?php
/* Teacher: class progress for one course. Summary first, then who needs help, then the full grid and the hard parts. */
$k = $in['kpi'];
$hasStudents = $k['students'] > 0;
$scoreTone = fn(?int $p) => $p === null ? '' : ($p >= 80 ? 'good' : ($p >= Insights::LOW_SCORE ? 'mid' : 'low'));
$ago = function (?int $ts): string {
    if (!$ts) return 'never';
    $d = (int)floor((time() - $ts) / 86400);
    return $d <= 0 ? 'today' : ($d === 1 ? 'yesterday' : $d . ' days ago');
};
// subject groups for the grid header
$groups = [];
foreach ($in['topics'] as $t) {
    $groups[$t['subject_id']]['title'] = $t['subject_title'];
    $groups[$t['subject_id']]['n'] = ($groups[$t['subject_id']]['n'] ?? 0) + 1;
}
?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <span aria-current="page">Class progress</span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($c['discipline_name']) ?></span>
    <h1 class="h3 mt-2 mb-1">Class progress</h1>
    <p class="text-body-secondary mb-0"><?= e($c['title']) ?><?= $c['code'] ? ' · ' . e($c['code']) : '' ?>. Who is keeping up, who needs help, and which topics are hard.</p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <?php if ($hasStudents): ?><a class="btn btn-outline-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '/insights.csv') ?>"><?= icon('chart') ?> Export CSV</a><?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= icon('edit') ?> Manage course</a>
  </div>
</header>

<?php if (!$hasStudents): ?>
  <div class="card"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    <span class="quick-ic"><?= icon('users') ?></span>
    <div class="flex-grow-1">
      <strong>No students yet</strong>
      <p class="small text-body-secondary mb-0">Share the join code <strong><?= e($c['join_code']) ?></strong> with your class. Progress appears here as soon as students start.</p>
    </div>
    <a class="btn btn-primary" href="<?= url('/teacher/courses/' . (int)$c['id'] . '#students') ?>">Invite students</a>
  </div></div>
<?php else: ?>

<!-- 1. Summary -->
<section class="row g-3 mb-4" aria-label="Summary">
  <?php foreach ([
    [$k['students'], 'Students enrolled', 'users', ''],
    [$k['active'] . ' / ' . $k['students'], 'Active in the last ' . Insights::INACTIVE_DAYS . ' days', 'pulse', ''],
    [$k['completion'] . '%', 'Average completion (' . $k['topics'] . ' topics)', 'layers', ''],
    [$k['score'] === null ? '–' : $k['score'] . '%', 'Average "Check yourself" score', 'target', $scoreTone($k['score'])],
  ] as [$v, $label, $ic, $tone]): ?>
    <div class="col-6 col-lg-3">
      <div class="card h-100 stat-tile"><div class="card-body">
        <span class="stat-ic"><?= icon($ic) ?></span>
        <div class="stat-num<?= $tone ? ' is-' . $tone : '' ?>"><?= e($v) ?></div>
        <div class="small text-body-secondary"><?= e($label) ?></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</section>

<!-- 2. Needs attention -->
<section class="home-section" aria-labelledby="att-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="att-h">Needs attention <span class="attn-count<?= $k['flagged'] ? ' is-on' : '' ?>"><?= (int)$k['flagged'] ?></span></h2>
      <p class="small text-body-secondary mb-0">Inactive <?= Insights::INACTIVE_DAYS ?>+ days, check scores below <?= Insights::LOW_SCORE ?>%, or <?= Insights::BEHIND_GAP ?>+ points behind the class.</p>
    </div>
  </div>
  <?php if (!$in['flagged']): ?>
    <div class="card"><div class="card-body d-flex align-items-center gap-3">
      <span class="quick-ic"><?= icon('check') ?></span>
      <div><strong>Everyone is on track</strong><p class="small text-body-secondary mb-0">No student is inactive, struggling or far behind right now.</p></div>
    </div></div>
  <?php else: ?>
    <div class="attn-list">
      <?php foreach ($in['flagged'] as $s): $high = in_array('high', array_column($s['flags'], 1), true); ?>
        <article class="attn-card<?= $high ? ' is-high' : '' ?>">
          <div class="attn-who">
            <span class="attn-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 1))) ?></span>
            <div class="attn-id">
              <strong class="d-block text-truncate"><?= e($s['name']) ?></strong>
              <span class="small text-body-secondary d-block text-truncate"><?= e($s['email']) ?> · Student <?= (int)$s['id'] ?></span>
            </div>
          </div>
          <ul class="attn-flags list-unstyled">
            <?php foreach ($s['flags'] as [$text, $sev]): ?><li class="is-<?= e($sev) ?>"><?= e($text) ?></li><?php endforeach; ?>
          </ul>
          <div class="attn-meta small text-body-secondary">
            <span><?= (int)$s['done'] ?>/<?= (int)$k['topics'] ?> topics · <?= (int)$s['completion'] ?>%</span>
            <span>Last active: <?= e($ago($s['last_active'])) ?></span>
          </div>
          <a class="btn btn-sm btn-outline-primary align-self-start" href="mailto:<?= e($s['email']) ?>?subject=<?= rawurlencode('About ' . $c['title']) ?>"><?= icon('mail') ?> Email</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- 3. Progress grid -->
<section class="home-section" aria-labelledby="grid-h">
  <div class="home-section-head">
    <div>
      <h2 class="h5 mb-0" id="grid-h">Progress by topic</h2>
      <p class="small text-body-secondary mb-0">Each cell is one student and one topic. Hover a cell for details.</p>
    </div>
    <ul class="grid-legend list-unstyled small" aria-label="Legend">
      <li><span class="pg-cell is-done" aria-hidden="true"><?= icon('check') ?></span> Completed</li>
      <li><span class="pg-cell is-good" aria-hidden="true">90</span> Check score %</li>
      <li><span class="pg-cell is-low" aria-hidden="true">40</span> Low score</li>
      <li><span class="pg-cell" aria-hidden="true"></span> Not started</li>
    </ul>
  </div>
  <?php if (!$in['topics']): ?>
    <p class="text-body-secondary">This course has no published topics yet.</p>
  <?php else: ?>
    <div class="pg-wrap" tabindex="0" role="region" aria-label="Progress grid, scrolls sideways">
      <table class="pg-table">
        <thead>
          <tr class="pg-subjects">
            <th scope="col" rowspan="2" class="pg-name">Student</th>
            <th scope="col" rowspan="2" class="pg-total">Done</th>
            <?php foreach ($groups as $g): ?><th scope="colgroup" colspan="<?= (int)$g['n'] ?>"><?= e($g['title']) ?></th><?php endforeach; ?>
          </tr>
          <tr class="pg-topics">
            <?php foreach ($in['topics'] as $t): ?><th scope="col" title="<?= e($t['title']) ?>"><span><?= e($t['title']) ?></span></th><?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($in['students'] as $s): $uid = (int)$s['id']; ?>
            <tr>
              <th scope="row" class="pg-name" title="Student <?= $uid ?>"><?= e($s['name']) ?><?php if ($s['flags']): ?> <span class="pg-flag" title="<?= e(implode('; ', array_column($s['flags'], 0))) ?>">!</span><?php endif; ?></th>
              <td class="pg-total"><?= (int)$s['completion'] ?>%</td>
              <?php foreach ($in['topics'] as $t):
                $tid = (int)$t['id'];
                $isDone = isset($in['done'][$uid][$tid]);
                $ch = $in['checks'][$uid][$tid] ?? null;
                $cls = $ch ? 'is-' . $scoreTone($ch['last']) : ($isDone ? 'is-done' : '');
                $label = $s['name'] . ', ' . $t['title'] . ': ' . ($isDone ? 'completed' : 'not completed')
                       . ($ch ? ', check score ' . $ch['last'] . '% (' . $ch['tries'] . ' ' . ($ch['tries'] === 1 ? 'try' : 'tries') . ')' : ''); ?>
                <td><span class="pg-cell <?= $cls ?><?= $isDone && $ch ? ' has-done' : '' ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>"><?= $ch ? (int)$ch['last'] : ($isDone ? icon('check') : '') ?></span></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- 4. The hard parts -->
<section class="home-section" aria-labelledby="hard-h">
  <h2 class="h5 mb-3" id="hard-h">Where the class struggles</h2>
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card h-100"><div class="card-body">
        <h3 class="h6">Topics by check score <span class="small text-body-secondary fw-normal">(lowest first)</span></h3>
        <?php if (!$in['hardestTopics']): ?>
          <p class="small text-body-secondary mb-0">No "Check yourself" results yet. Add quiz questions to your topics (the AI can draft them) and students' scores will show up here.</p>
        <?php else: ?>
          <ul class="list-unstyled hard-list mb-0">
            <?php foreach ($in['hardestTopics'] as $t): ?>
              <li>
                <div class="d-flex justify-content-between gap-2"><span><strong><?= e($t['title']) ?></strong> <span class="small text-body-secondary">· <?= e($t['subject_title']) ?></span></span><span class="score-pill is-<?= $scoreTone($t['avg_score']) ?>"><?= (int)$t['avg_score'] ?>%</span></div>
                <div class="small text-body-secondary"><?= (int)$t['attempts'] ?> student<?= (int)$t['attempts'] === 1 ? '' : 's' ?> checked · <?= (int)$t['finished_pct'] ?>% completed the topic</div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div></div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100"><div class="card-body">
        <h3 class="h6">Most-missed questions</h3>
        <?php if (!$in['hardestQuestions']): ?>
          <p class="small text-body-secondary mb-0">A question appears here after at least <?= Insights::MIN_ANSWERS ?> answers.</p>
        <?php else: ?>
          <ul class="list-unstyled hard-list mb-0">
            <?php foreach ($in['hardestQuestions'] as $q): ?>
              <li>
                <div class="d-flex justify-content-between gap-2"><span><?= inline_code($q['question_text']) ?></span><span class="score-pill is-<?= $scoreTone((int)$q['percent']) ?>"><?= (int)$q['percent'] ?>%</span></div>
                <div class="small text-body-secondary"><?= e($q['topic_title']) ?> · <?= (int)$q['answers'] ?> answers · correct answer <?= e($q['correct_option']) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="small text-body-secondary mt-2 mb-0">If most students miss one question, it may be unclear. Worth a second look before re-teaching.</p>
        <?php endif; ?>
      </div></div>
    </div>
  </div>
</section>
<?php endif; ?>
