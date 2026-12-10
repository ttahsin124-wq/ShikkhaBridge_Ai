<?php
/* Teacher: grade one submission. Left: what the student handed in. Right: rubric, feedback, AI draft. */
$old = $_SESSION['old'] ?? [];
$scores = $s['rubric_scores'] ?: [];
$lang = Auth::user()['language_pref'] ?? 'en';
?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses/' . (int)$c['id'] . '/assignments') ?>">Assignments</a><span>/</span>
  <a href="<?= url('/teacher/assignments/' . (int)$a['id']) ?>"><?= e($a['title']) ?></a><span>/</span>
  <span aria-current="page"><?= e($s['student_name']) ?></span>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="h3 mb-1"><?= e($s['student_name']) ?></h1>
    <p class="text-body-secondary mb-0">
      Submitted <?= e(format_date($s['submitted_at'])) ?>
      <?php if ((int)$s['is_late']): ?><span class="asg-status is-late ms-1">Late</span><?php endif; ?>
      <?php if ((int)$s['attempt'] === 2): ?><span class="asg-status is-submitted ms-1">Resubmitted</span><?php endif; ?>
      <?php if ($s['grade'] !== null): ?><span class="asg-status is-graded ms-1">Graded <?= (int)$s['grade'] ?>/<?= (int)$a['max_points'] ?></span><?php endif; ?>
    </p>
  </div>
  <?php if ($nextId): ?><a class="btn btn-outline-secondary" href="<?= url('/teacher/submissions/' . (int)$nextId) ?>">Skip to next ungraded <?= icon('arrow-right') ?></a><?php endif; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="card h-100" aria-labelledby="ans-h"><div class="card-body">
      <h2 class="h6 text-body-secondary text-uppercase mb-3" id="ans-h">Student's answer</h2>
      <?php if ($s['body']): ?><div class="xp-prose"><?= rich_text($s['body']) ?></div><?php else: ?><p class="text-body-secondary">No typed answer.</p><?php endif; ?>
      <?php if ($s['file_name']): ?>
        <a class="asg-file mt-3" href="<?= url('/submissions/' . (int)$s['id'] . '/file') ?>">
          <span class="quick-ic"><?= icon('book') ?></span>
          <span class="flex-grow-1"><strong class="d-block text-break"><?= e($s['file_name']) ?></strong><span class="small text-body-secondary"><?= (int)$s['file_size'] < 1024 ? (int)$s['file_size'] . ' bytes' : ((int)$s['file_size'] < 1048576 ? number_format($s['file_size'] / 1024, 0) . ' KB' : number_format($s['file_size'] / 1048576, 1) . ' MB') ?> · download</span></span>
          <?= icon('external') ?>
        </a>
      <?php endif; ?>
      <?php if ((int)$s['attempt'] === 2): ?>
        <details class="mt-4 border-top pt-3">
          <summary class="small"><?= icon('history') ?> First version (handed in <?= e(format_date($s['previous_submitted_at'])) ?><?= $s['previous_grade'] !== null ? ', graded ' . (int)$s['previous_grade'] . '/' . (int)$a['max_points'] : '' ?>)</summary>
          <div class="mt-2">
            <?php if ($s['previous_body']): ?><div class="xp-prose small"><?= rich_text($s['previous_body']) ?></div><?php endif; ?>
            <?php if ($s['previous_file_name']): ?><a class="small" href="<?= url('/submissions/' . (int)$s['id'] . '/file?v=1') ?>"><?= icon('book') ?> <?= e($s['previous_file_name']) ?></a><?php endif; ?>
            <?php if ($s['previous_feedback']): ?><h3 class="h6 mt-3">Feedback on the first version</h3><div class="xp-prose small"><?= rich_text($s['previous_feedback']) ?></div><?php endif; ?>
          </div>
        </details>
      <?php endif; ?>
      <details class="mt-4"><summary class="small text-body-secondary">Show the assignment instructions</summary><div class="xp-prose small mt-2"><?= rich_text($a['instructions']) ?></div></details>
    </div></section>
  </div>

  <div class="col-lg-5">
    <?php $rep = $s['ai_report'] ?: []; ?>
    <section class="card ai-report mb-3" aria-labelledby="air-h"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 text-body-secondary text-uppercase mb-0" id="air-h"><?= icon('sparkles') ?> AI check</h2>
        <?php if ($s['ai_status'] === 'graded'): ?><span class="asg-status is-graded">AI score <?= (int)$s['ai_grade'] ?>/<?= (int)$a['max_points'] ?></span>
        <?php elseif ($s['ai_status'] === 'none'): ?><span class="asg-status">Not run</span>
        <?php else: ?><span class="asg-status is-late"><?= $s['ai_status'] === 'skipped' ? 'Skipped' : 'Failed' ?></span><?php endif; ?>
      </div>
      <?php if (!empty($rep['flags'])): ?>
        <div class="ai-flags mb-2"><?php foreach ($rep['flags'] as $f): ?><div><?= icon('target') ?> <?= e($f) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <?php if (!empty($rep['reason'])): ?><p class="small mb-2"><?= e($rep['reason']) ?></p><?php endif; ?>
      <?php if (!empty($rep['file_summary'])): ?><p class="small mb-2"><?= icon('book') ?> <strong>What the AI saw in the file:</strong> <?= e($rep['file_summary']) ?></p><?php endif; ?>
      <?php foreach ($rep['criteria'] ?? [] as $row): ?>
        <div class="ai-crit">
          <div class="d-flex justify-content-between gap-2"><strong class="small"><?= e($row['label']) ?></strong><span class="small"><?= (int)$row['score'] ?> / <?= (int)$row['points'] ?></span></div>
          <?php if ($row['evidence']): ?><div class="small text-body-secondary">Evidence<?= !empty($row['source']) ? ' (from ' . e($row['source']) . ')' : '' ?>: "<?= e($row['evidence']) ?>"</div><?php endif; ?>
          <?php if ($row['comment']): ?><div class="small"><?= e($row['comment']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!empty($rep['steps'])): ?><p class="small text-body-secondary mt-2 mb-0"><?= e(implode(' -> ', $rep['steps'])) ?><?= !empty($rep['file_read']) ? ' · file read by AI' : ($s['file_name'] ? ' · file not readable by AI' : '') ?></p><?php endif; ?>
      <?php if ($s['review_requested_at']): ?>
        <div class="ai-flags mb-2"><?= icon('history') ?> <strong>The student asked you to review this score</strong> (<?= e(format_date($s['review_requested_at'])) ?>)<?= $s['review_note'] ? ': "' . e($s['review_note']) . '"' : '.' ?></div>
      <?php endif; ?>
      <p class="small mt-2 mb-2"><?= $s['graded_source'] === 'teacher' ? 'You graded this yourself; the student sees your grade.' : ($s['graded_source'] === 'ai' ? 'The student sees this AI score marked as provisional. Check it, then press Save below to confirm it (or change it first).' : 'The student has no score yet. Grade it below.') ?></p>
      <?php $aiOk = Auth::canUseAi(User::find((int)$s['user_id'])); ?>
      <?php if (!$aiOk): ?>
        <p class="small text-body-secondary mb-0"><?= icon('shield') ?> AI is off for this student (under 18 or no date of birth), so their work is never sent to the AI.</p>
      <?php elseif ($s['graded_source'] !== 'teacher'): ?>
        <form method="post" action="<?= url('/teacher/submissions/' . (int)$s['id'] . '/ai-recheck') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-secondary" type="submit"><?= icon('history') ?> Re-run AI check</button></form>
      <?php endif; ?>
    </div></section>

    <form class="card" method="post" action="<?= url('/teacher/submissions/' . (int)$s['id'] . '/grade') ?>" data-grade-form
          data-ai-url="<?= url('/api/teacher/submissions/' . (int)$s['id'] . '/ai-feedback') ?>" data-lang="<?= e($lang) ?>"><div class="card-body">
      <?= Csrf::field() ?>
      <h2 class="h6 text-body-secondary text-uppercase mb-3">Grade</h2>
      <?php if ($a['rubric']): ?>
        <table class="rubric-table w-100 mb-2">
          <tbody>
            <?php foreach ($a['rubric'] as $i => $row): $v = $old['rubric_scores'][$i] ?? $scores[$i] ?? ''; ?>
              <tr>
                <td><label for="rs-<?= $i ?>"><?= e($row['label']) ?></label></td>
                <td class="text-end text-nowrap"><input class="form-control form-control-sm d-inline-block" style="width:5rem" type="number" id="rs-<?= $i ?>" name="rubric_scores[<?= $i ?>]" min="0" max="<?= (int)$row['points'] ?>" value="<?= e($v) ?>" data-rubric-score> <span class="small text-body-secondary">/ <?= (int)$row['points'] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr><th>Total</th><th class="text-end"><span data-rubric-total>0</span> / <?= (int)$a['max_points'] ?></th></tr></tfoot>
        </table>
      <?php else: ?>
        <label class="form-label" for="grade">Grade (0 to <?= (int)$a['max_points'] ?>)</label>
        <input class="form-control mb-2" type="number" id="grade" name="grade" min="0" max="<?= (int)$a['max_points'] ?>" required value="<?= e($old['grade'] ?? $s['grade'] ?? '') ?>">
        <?= err($errors, 'grade') ?>
      <?php endif; ?>

      <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
        <label class="form-label mb-0" for="feedback">Feedback for the student</label>
        <?php if ($aiOk): ?>
        <button class="btn btn-sm btn-outline-primary" type="button" data-ai-draft <?= $s['body'] ? '' : 'disabled title="The AI can only read typed answers"' ?>>
          <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
          <span class="btn-label"><?= icon('sparkles') ?> Draft with AI</span>
        </button>
        <?php endif; ?>
      </div>
      <?php if (!empty($s['feedback_draft']) && !isset($old['feedback'])): ?>
        <div class="alert alert-info small py-2 mb-2"><?= icon('sparkles') ?> <strong>Draft from your AI assistant.</strong> Read and edit it below. The student sees nothing until you save the grade.</div>
      <?php endif; ?>
      <textarea class="form-control" id="feedback" name="feedback" rows="8" maxlength="5000" placeholder="What did they do well? What should they improve?"><?= e($old['feedback'] ?? ($s['feedback_draft'] ?: null) ?? $s['feedback'] ?? '') ?></textarea>
      <?= err($errors, 'feedback') ?>
      <p class="small mt-1 mb-0" data-ai-note aria-live="polite"></p>
      <button class="btn btn-primary w-100 mt-3" type="submit"><?= icon('check') ?> Save grade<?= $nextId ? ' and open the next one' : '' ?></button>
    </div></form>
  </div>
</div>
<script src="<?= asset('js/assignments.js') ?>" defer></script>
