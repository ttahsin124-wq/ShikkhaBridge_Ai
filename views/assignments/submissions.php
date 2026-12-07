<?php
/* Teacher: one assignment's submissions, plus who has not submitted yet. */
$graded = count(array_filter($subs, fn($s) => $s['grade'] !== null));
$firstUngraded = null;
foreach ($subs as $s) { if ($s['grade'] === null) { $firstUngraded = $s; break; } }
?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>">Assignments</a><span>/</span>
  <span aria-current="page"><?= e($a['title']) ?></span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($a['accent']) ?>">
  <div>
    <?php if (!(int)$a['is_published']): ?><span class="badge text-bg-secondary mb-2">Hidden from students</span><?php endif; ?>
    <h1 class="h3 mb-1"><?= e($a['title']) ?></h1>
    <p class="text-body-secondary mb-0">
      <?= $a['due_at'] ? 'Due ' . e(format_date($a['due_at'])) . ' (' . e(due_label($a['due_at'])) . ')' : 'No deadline' ?>
      · <?= (int)$a['max_points'] ?> points<?= $a['rubric'] ? ' · rubric with ' . count($a['rubric']) . ' rows' : '' ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <?php if ($firstUngraded): ?><a class="btn btn-primary" href="<?= url('/teacher/submissions/' . (int)$firstUngraded['id']) ?>"><?= icon('check') ?> Start grading</a><?php endif; ?>
    <a class="btn btn-outline-primary" href="<?= url('/assignments/' . (int)$a['id']) ?>"><?= icon('eye') ?> Student view</a>
    <a class="btn btn-outline-secondary" href="<?= url('/teacher/assignments/' . (int)$a['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
  </div>
</header>

<section class="row g-3 mb-4" aria-label="Summary">
  <?php foreach ([[count($subs), 'Submitted', 'users'], [count($subs) - $graded, 'Waiting for a grade', 'target'], [count($missing), 'Not submitted yet', 'history']] as [$v, $l, $ic]): ?>
    <div class="col-md-4"><div class="card h-100 stat-tile"><div class="card-body"><span class="stat-ic"><?= icon($ic) ?></span><div class="stat-num"><?= (int)$v ?></div><div class="small text-body-secondary"><?= e($l) ?></div></div></div></div>
  <?php endforeach; ?>
</section>

<section class="home-section" aria-labelledby="subs-h">
  <h2 class="h5 mb-3" id="subs-h">Submissions</h2>
  <?php if (!$subs): ?>
    <p class="text-body-secondary">Nobody has submitted yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Student</th><th>Status</th><th>Submitted</th><th>File</th><th class="text-end">Grade</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($subs as $s): ?>
            <tr>
              <td><strong><?= e($s['student_name']) ?></strong><div class="small text-body-secondary"><?= e($s['student_email']) ?> · Student <?= (int)$s['user_id'] ?></div></td>
              <td>
                <?php $fl = count(json_decode((string)$s['ai_report'], true)['flags'] ?? []); ?>
                <?php if ((int)$s['attempt'] === 2): ?><span class="asg-status is-submitted"><?= icon('history') ?> Resubmitted</span><?php endif; ?>
                <?php if ($s['review_requested_at']): ?><span class="asg-status is-late"><?= icon('history') ?> Review requested</span><?php endif; ?>
                <?php if ($s['graded_source'] === 'ai'): ?><span class="asg-status is-submitted">AI score · confirm</span>
                <?php elseif ($s['grade'] !== null): ?><span class="asg-status is-graded">Graded</span>
                <?php else: ?><span class="asg-status is-submitted">To grade</span><?php endif; ?>
                <?php if ((int)$s['is_late']): ?><span class="asg-status is-late">Late</span><?php endif; ?>
                <?php if ($fl): ?><span class="asg-status is-late" title="The AI flagged something to check"><?= icon('target') ?> <?= $fl ?> flag<?= $fl === 1 ? '' : 's' ?></span><?php endif; ?>
                <?php if (in_array($s['ai_status'], ['failed', 'skipped'], true) && $s['grade'] === null): ?><span class="asg-status">AI could not check</span><?php endif; ?>
              </td>
              <td class="small"><?= e(format_date($s['submitted_at'])) ?></td>
              <td class="small"><?php if ($s['file_name']): ?><a href="<?= url('/submissions/' . (int)$s['id'] . '/file') ?>"><?= icon('book') ?> <?= e($s['file_name']) ?></a><?php else: ?><span class="text-body-secondary">none</span><?php endif; ?></td>
              <td class="text-end"><?= $s['grade'] !== null ? (int)$s['grade'] . ' / ' . (int)$a['max_points'] : '–' ?></td>
              <td class="text-end"><a class="btn btn-sm <?= $s['graded_source'] !== 'teacher' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= url('/teacher/submissions/' . (int)$s['id']) ?>"><?= $s['grade'] === null ? 'Grade' : ($s['graded_source'] === 'ai' ? 'Check' : 'Regrade') ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($missing): ?>
<section class="home-section" aria-labelledby="miss-h">
  <h2 class="h5 mb-1" id="miss-h">Not submitted yet <span class="attn-count<?= $a['due_at'] && strtotime($a['due_at']) < time() ? ' is-on' : '' ?>"><?= count($missing) ?></span></h2>
  <p class="small text-body-secondary">Enrolled students with no submission.</p>
  <ul class="list-unstyled link-list mb-0">
    <?php foreach ($missing as $m): ?><li class="d-flex justify-content-between gap-2"><span><?= e($m['name']) ?></span><span class="small text-body-secondary"><?= e($m['email']) ?></span></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
