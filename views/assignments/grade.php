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
      <details class="mt-4"><summary class="small text-body-secondary">Show the assignment instructions</summary><div class="xp-prose small mt-2"><?= rich_text($a['instructions']) ?></div></details>
    </div></section>
  </div>

  <div class="col-lg-5">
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
        <button class="btn btn-sm btn-outline-primary" type="button" data-ai-draft <?= $s['body'] ? '' : 'disabled title="The AI can only read typed answers"' ?>>
          <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
          <span class="btn-label"><?= icon('sparkles') ?> Draft with AI</span>
        </button>
      </div>
      <textarea class="form-control" id="feedback" name="feedback" rows="8" maxlength="5000" placeholder="What did they do well? What should they improve?"><?= e($old['feedback'] ?? $s['feedback'] ?? '') ?></textarea>
      <?= err($errors, 'feedback') ?>
      <p class="small mt-1 mb-0" data-ai-note aria-live="polite"></p>
      <button class="btn btn-primary w-100 mt-3" type="submit"><?= icon('check') ?> Save grade<?= $nextId ? ' and open the next one' : '' ?></button>
    </div></form>
  </div>
</div>
<script src="<?= asset('js/assignments.js') ?>" defer></script>
