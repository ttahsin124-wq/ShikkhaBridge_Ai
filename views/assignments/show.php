<?php
/* Student (and teacher preview): instructions, deadline, submit form, and the result once graded. */
$graded = $sub && $sub['grade'] !== null;
$late = Assignment::isLate($a);
$again = Assignment::canResubmit($a, $sub);
$closed = $late && !(int)$a['allow_late'];
$maxMb = (int)round(config('assignments.max_size') / 1048576);
$accept = '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.zip';
?>
<script>
  // after a valid submit: show that the AI is checking (the page waits for the score)
  document.addEventListener('submit', e => {
    const f = e.target.closest('[data-submit-check]');
    if (!f) return;
    setTimeout(() => {
      if (e.defaultPrevented) return;
      const b = f.querySelector('button[type=submit]');
      b.disabled = true;
      b.querySelector('.spinner-border').classList.remove('d-none');
      b.querySelector('.btn-label').textContent = <?= json_encode(Auth::canUseAi() ? 'Submitting and checking with AI...' : 'Submitting...') ?>;
    }, 0);
  });
</script>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <span aria-current="page"><?= e($a['title']) ?></span>
</nav>

<?php if ($manage): ?>
  <div class="xp-preview-bar" style="<?= accent_style($a['accent']) ?>"><?= icon('eye') ?> <span>Teacher preview: this is what students see.</span>
    <a class="ms-auto" href="<?= url('/teacher/assignments/' . (int)$a['id']) ?>"><?= icon('edit') ?> Submissions</a></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <article class="card h-100"><div class="card-body p-4">
      <h1 class="h3 mb-2"><?= e($a['title']) ?></h1>
      <p class="small text-body-secondary"><?= (int)$a['max_points'] ?> points<?= (int)$a['allow_file'] ? ' · file upload allowed' : '' ?></p>
      <div class="xp-prose"><?= rich_text($a['instructions']) ?></div>
      <?php if ($a['rubric']): ?>
        <h2 class="h6 mt-4">How it will be graded</h2>
        <ul class="list-unstyled link-list mb-0">
          <?php foreach ($a['rubric'] as $r): ?><li class="d-flex justify-content-between"><span><?= e($r['label']) ?></span><span class="text-body-secondary"><?= (int)$r['points'] ?> pts</span></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div></article>
  </div>

  <div class="col-lg-5 d-grid gap-3 align-content-start">
    <section class="card due-card<?= $late ? ' is-late' : '' ?>"><div class="card-body">
      <div class="small text-body-secondary">Deadline</div>
      <div class="h5 mb-0"><?= $a['due_at'] ? e(format_date($a['due_at'])) : 'No deadline' ?></div>
      <?php if ($a['due_at']): ?><div class="small due-rel"><?= e(due_label($a['due_at'])) ?><?= $late && (int)$a['allow_late'] ? ' · late work is still accepted' : '' ?></div><?php endif; ?>
    </div></section>

    <?php if ($graded): ?>
      <section class="card" aria-labelledby="res-h"><div class="card-body">
        <?php $byAi = $sub['graded_source'] === 'ai'; $aiRows = $byAi ? ($sub['ai_report']['criteria'] ?? []) : []; ?>
        <h2 class="h6 text-body-secondary text-uppercase" id="res-h"><?= $byAi ? 'Your provisional grade' : 'Your grade' ?></h2>
        <div class="grade-big"><?= (int)$sub['grade'] ?><span> / <?= (int)$a['max_points'] ?></span><?php if ($byAi): ?> <span class="asg-status is-submitted align-middle">Provisional</span><?php endif; ?></div>
        <p class="small mb-2 <?= $byAi ? 'ai-draft-note' : 'text-body-secondary' ?>"><?= $byAi ? icon('sparkles') . ' Checked by AI right after you submitted' . (!empty($sub['ai_report']['file_read']) ? ' (it read your typed answer and your file)' : '') . '. AI can make mistakes, so this score is provisional until your teacher confirms or changes it.' : icon('check') . ' Confirmed by your teacher.' ?></p>
        <?php if ($byAi && !empty($sub['ai_report']['file_summary'])): ?><p class="small text-body-secondary mb-2"><?= icon('book') ?> What the AI saw in your file: <?= e($sub['ai_report']['file_summary']) ?></p><?php endif; ?>
        <?php if ($a['rubric'] && $sub['rubric_scores']): ?>
          <ul class="list-unstyled link-list mt-2">
            <?php foreach ($a['rubric'] as $i => $r): ?>
              <li>
                <div class="d-flex justify-content-between"><span><?= e($r['label']) ?></span><span><?= (int)($sub['rubric_scores'][$i] ?? 0) ?> / <?= (int)$r['points'] ?></span></div>
                <?php if (!empty($aiRows[$i]['comment'])): ?><div class="small text-body-secondary"><?= e($aiRows[$i]['comment']) ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($sub['feedback']): ?><h3 class="h6 mt-3">Feedback</h3><div class="xp-prose"><?= rich_text($sub['feedback']) ?></div><?php endif; ?>
        <?php if ($byAi && !$manage): ?>
          <?php if ($sub['review_requested_at']): ?>
            <p class="small mt-3 mb-0"><?= icon('history') ?> You asked your teacher to review this score on <?= e(format_date($sub['review_requested_at'])) ?>. They will confirm or change it.</p>
          <?php else: ?>
            <details class="mt-3">
              <summary class="small">Think the AI got something wrong? Ask your teacher to review it</summary>
              <form method="post" action="<?= url('/assignments/' . (int)$a['id'] . '/review-request') ?>" class="mt-2">
                <?= Csrf::field() ?>
                <label class="form-label small" for="review-note">What should your teacher look at? (optional)</label>
                <textarea class="form-control mb-2" id="review-note" name="note" rows="3" maxlength="500" placeholder="e.g. My file shows the full BFS order on page 2."></textarea>
                <button class="btn btn-sm btn-outline-primary" type="submit">Request a review</button>
              </form>
            </details>
          <?php endif; ?>
        <?php endif; ?>
      </div></section>
    <?php endif; ?>

    <?php if (!$manage): ?>
      <section class="card" aria-labelledby="sub-h"><div class="card-body">
        <h2 class="h6 text-body-secondary text-uppercase" id="sub-h"><?= $sub ? 'Your submission' : 'Submit your work' ?></h2>
        <?php if ($sub): ?>
          <p class="small mb-2">
            Handed in <?= e(format_date($sub['submitted_at'])) ?>
            <?php if ((int)$sub['is_late']): ?><span class="asg-status is-late ms-1">Late</span><?php endif; ?>
          </p>
          <?php if ($sub['file_name']): ?><a class="asg-file mb-2" href="<?= url('/submissions/' . (int)$sub['id'] . '/file') ?>"><span class="quick-ic"><?= icon('book') ?></span><span class="flex-grow-1 text-break"><?= e($sub['file_name']) ?></span><?= icon('external') ?></a><?php endif; ?>
        <?php endif; ?>

        <?php if ($sub && (int)$sub['attempt'] === 2): ?>
          <p class="small mb-2"><?= icon('history') ?> This is your improved version. Your first version<?= $sub['previous_grade'] !== null ? ' got ' . (int)$sub['previous_grade'] . ' / ' . (int)$a['max_points'] : '' ?>; your teacher can see both.</p>
        <?php endif; ?>
        <?php if ($graded && !$again): ?>
          <p class="small text-body-secondary mb-0"><?= (int)$a['allow_resubmit'] ? 'You have already used your one resubmission.' : "Graded work can't be changed. Ask your teacher if you need to resubmit." ?></p>
        <?php elseif ($closed && !$again): ?>
          <p class="small text-body-secondary mb-0">The deadline has passed and this assignment does not accept late work.</p>
        <?php else: ?>
          <?php if ($again): ?>
            <h3 class="h6 mt-2">Improve and resubmit</h3>
            <p class="small text-body-secondary">Use the feedback above to fix your work, then hand it in once more. Your first version and its grade are kept for your teacher.</p>
          <?php endif; ?>
          <form method="post" action="<?= url('/assignments/' . (int)$a['id'] . '/submit') ?>" enctype="multipart/form-data" data-validate novalidate data-submit-check>
            <?= Csrf::field() ?>
            <label class="form-label" for="body">Your answer<?= (int)$a['allow_file'] ? ' (optional if you attach a file)' : '' ?></label>
            <textarea class="form-control" id="body" name="body" rows="7" maxlength="20000"><?= e($_SESSION['old']['body'] ?? $sub['body'] ?? '') ?></textarea>
            <?= err($errors, 'body') ?>
            <?php if ((int)$a['allow_file']): ?>
              <label class="form-label mt-3" for="file"><?= $sub && $sub['file_name'] ? 'Replace your file (optional)' : 'Attach a file (optional)' ?></label>
              <input class="form-control" type="file" id="file" name="file" accept="<?= e($accept) ?>" data-max-size="<?= (int)config('assignments.max_size') ?>">
              <div class="form-text">PDF, Word, PowerPoint, Excel, text, image or zip. Max <?= $maxMb ?> MB.</div>
              <?= err($errors, 'file') ?>
            <?php endif; ?>
            <button class="btn btn-primary w-100 mt-3" type="submit">
              <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
              <span class="btn-label"><?= $again ? 'Resubmit improved work' : ($sub ? 'Update submission' : 'Submit') ?></span>
            </button>
            <p class="small text-body-secondary mt-2 mb-0"><?= icon('sparkles') ?> When you submit, an AI checks your work against the rubric and shows your score right away. Your teacher can adjust it.</p>
            <?php if ($late): ?><p class="small text-body-secondary mt-2 mb-0">This will be marked late.</p><?php endif; ?>
          </form>
        <?php endif; ?>
      </div></section>
    <?php endif; ?>
  </div>
</div>
