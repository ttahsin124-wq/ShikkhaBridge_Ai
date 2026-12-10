<?php
/* AI drafts inbox: review everything an AI assistant saved as hidden, in one place. Actions reuse the existing routes. */
$total = Draft::count($drafts);
$back = '<input type="hidden" name="back" value="drafts">';
?>
<a class="small" href="<?= url('/teacher') ?>">&larr; Dashboard</a>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-2 mb-3">
  <div>
    <h1 class="h3 mb-1"><?= icon('sparkles') ?> AI drafts <span class="badge text-bg-<?= $total ? 'warning' : 'secondary' ?> align-middle"><?= $total ?></span></h1>
    <p class="text-body-secondary mb-0">Drafts from your AI assistant (and anything you kept hidden). Students see nothing here until you publish it.</p>
  </div>
</div>

<?php if (!$total): ?>
  <div class="card"><div class="card-body text-center py-5">
    <h2 class="h5">Nothing to review</h2>
    <p class="text-body-secondary mb-0">When your AI assistant drafts an assignment, quiz questions or feedback, it shows up here.</p>
  </div></div>
<?php endif; ?>

<?php if ($drafts['assignments']): ?>
<section class="mb-4" aria-labelledby="d-asg">
  <h2 class="h5" id="d-asg">Assignments <span class="text-body-secondary fw-normal">(<?= count($drafts['assignments']) ?>)</span></h2>
  <?php foreach ($drafts['assignments'] as $a): $rubric = json_decode((string)$a['rubric'], true) ?: []; ?>
    <div class="card mb-2"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <div class="fw-semibold"><?= e($a['title']) ?></div>
          <div class="small text-body-secondary"><?= e($a['course']) ?> · <?= (int)$a['max_points'] ?> points<?= $a['due_at'] ? ' · due ' . e(format_date($a['due_at'])) : '' ?> · drafted <?= e(format_date($a['created_at'])) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-1">
          <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/assignments/' . (int)$a['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
          <form method="post" action="<?= url('/teacher/assignments/' . (int)$a['id'] . '/toggle') ?>">
            <?= Csrf::field() ?><?= $back ?><input type="hidden" name="publish" value="1">
            <button class="btn btn-sm btn-success" type="submit"><?= icon('check') ?> Publish</button>
          </form>
          <form method="post" action="<?= url('/teacher/assignments/' . (int)$a['id'] . '/delete') ?>" onsubmit="return confirm('Discard this assignment draft?')">
            <?= Csrf::field() ?><?= $back ?>
            <button class="btn btn-sm btn-outline-danger" type="submit"><?= icon('trash') ?> Discard</button>
          </form>
        </div>
      </div>
      <details class="mt-2">
        <summary class="small">Preview</summary>
        <div class="mt-2"><?= rich_text($a['instructions']) ?></div>
        <?php if ($rubric): ?>
          <ul class="list-unstyled small mb-0 mt-2">
            <?php foreach ($rubric as $r): ?><li class="d-flex justify-content-between border-top py-1"><span><?= e($r['label']) ?></span><span class="text-body-secondary"><?= (int)$r['points'] ?> pts</span></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </details>
    </div></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($drafts['questions']): ?>
<section class="mb-4" aria-labelledby="d-q">
  <h2 class="h5" id="d-q">Quiz questions <span class="text-body-secondary fw-normal">(<?= array_sum(array_map(fn($g) => count($g['items']), $drafts['questions'])) ?>)</span></h2>
  <?php foreach ($drafts['questions'] as $g): $n = count($g['items']); ?>
    <div class="card mb-2"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <div class="fw-semibold"><?= $n ?> draft question<?= $n === 1 ? '' : 's' ?> · <?= e($g['topic']) ?></div>
          <div class="small text-body-secondary"><?= e($g['course']) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-1">
          <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/topics/' . $g['topic_id'] . '#questions') ?>"><?= icon('external') ?> Topic page</a>
          <form method="post" action="<?= url('/teacher/topics/' . $g['topic_id'] . '/questions/publish') ?>">
            <?= Csrf::field() ?><?= $back ?>
            <button class="btn btn-sm btn-success" type="submit"><?= icon('check') ?> Publish all <?= $n ?></button>
          </form>
        </div>
      </div>
      <details class="mt-2">
        <summary class="small">Preview and remove single questions</summary>
        <ol class="mt-2 mb-0 ps-3">
          <?php foreach ($g['items'] as $q): ?>
            <li class="mb-3">
              <div class="d-flex justify-content-between gap-2">
                <span class="fw-semibold"><?= e($q['question_text']) ?></span>
                <form method="post" action="<?= url('/teacher/topic-questions/' . (int)$q['id'] . '/delete') ?>" onsubmit="return confirm('Remove this draft question?')">
                  <?= Csrf::field() ?><?= $back ?>
                  <button class="btn btn-sm btn-link text-danger p-0" type="submit" aria-label="Remove question"><?= icon('trash') ?></button>
                </form>
              </div>
              <ul class="list-unstyled small mb-1">
                <?php foreach (['a', 'b', 'c', 'd'] as $o): $right = strtolower($q['correct_option']) === $o; ?>
                  <li class="<?= $right ? 'text-success fw-semibold' : '' ?>"><?= strtoupper($o) ?>. <?= e($q['option_' . $o]) ?><?= $right ? ' ✓' : '' ?></li>
                <?php endforeach; ?>
              </ul>
              <?php if ($q['explanation']): ?><div class="small text-body-secondary"><?= e($q['explanation']) ?></div><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </details>
    </div></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($drafts['feedback']): ?>
<section class="mb-4" aria-labelledby="d-fb">
  <h2 class="h5" id="d-fb">Feedback drafts <span class="text-body-secondary fw-normal">(<?= count($drafts['feedback']) ?>)</span></h2>
  <p class="small text-body-secondary">Feedback goes out with a grade, so finish these on the grade page. The draft is already filled in there.</p>
  <?php foreach ($drafts['feedback'] as $f): ?>
    <div class="card mb-2"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <div class="fw-semibold"><?= e($f['student']) ?> · <?= e($f['assignment']) ?></div>
          <div class="small text-body-secondary"><?= e($f['course']) ?> · submitted <?= e(format_date($f['submitted_at'])) ?></div>
        </div>
        <a class="btn btn-sm btn-primary" href="<?= url('/teacher/submissions/' . (int)$f['id']) ?>">Review and grade <?= icon('arrow-right') ?></a>
      </div>
      <details class="mt-2">
        <summary class="small">Preview</summary>
        <div class="mt-2 small" style="white-space: pre-line"><?= e($f['feedback_draft']) ?></div>
      </details>
    </div></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
