<h1 class="h3 mb-1">Today's review</h1>
<p class="text-body-secondary mb-4">Questions you missed in "Check yourself" come back after 1, 3, 7 and 21 days. Remembering them from memory, spaced out, is what makes learning stick.</p>

<?php if ($results !== null): ?>
  <?php $right = count(array_filter($results, fn($r) => $r['correct'])); ?>
  <div class="alert alert-info"><strong><?= $right ?> of <?= count($results) ?> right.</strong> <?= $right === count($results) && $results ? 'Great memory!' : 'The ones you missed will come back tomorrow.' ?></div>
  <?php foreach ($results as $i => $q): ?>
    <div class="card mb-3"><div class="card-body">
      <div class="small text-body-secondary mb-1"><?= e($q['course_title']) ?> · <?= e($q['topic_title']) ?></div>
      <div class="fw-semibold mb-2"><?= $i + 1 ?>. <?= e($q['question_text']) ?></div>
      <?php if ($q['correct']): ?>
        <div class="text-success">Right: <?= e($q['correct_option']) ?>. <?= e($q['option_' . strtolower($q['correct_option'])]) ?></div>
        <div class="small text-body-secondary"><?= $q['mastered'] ? 'Learned! This question leaves your review list.' : 'Next review in ' . (int)$q['next_days'] . ' days.' ?></div>
      <?php else: ?>
        <div class="text-danger">Your answer: <?= e($q['picked']) ?>. <?= e($q['option_' . strtolower($q['picked'])]) ?></div>
        <div>Correct: <?= e($q['correct_option']) ?>. <?= e($q['option_' . strtolower($q['correct_option'])]) ?></div>
        <div class="small text-body-secondary">It will come back tomorrow.</div>
      <?php endif; ?>
      <?php if (!empty($q['explanation'])): ?><div class="small mt-2"><?= e($q['explanation']) ?></div><?php endif; ?>
    </div></div>
  <?php endforeach; ?>
  <a class="btn btn-primary" href="<?= url('/student') ?>">Back to dashboard</a>
  <?php if ($left > 0): ?><a class="btn btn-ghost" href="<?= url('/student/review') ?>">Review <?= $left ?> more</a><?php endif; ?>

<?php elseif (!$questions): ?>
  <div class="card"><div class="card-body">
    <p class="mb-2"><strong>Nothing to review today.</strong></p>
    <p class="mb-0 text-body-secondary">When you miss a question in a topic's "Check yourself", it will come back here on the right day.</p>
  </div></div>

<?php else: ?>
  <form method="post" action="<?= url('/student/review') ?>">
    <?= Csrf::field() ?>
    <?php foreach ($questions as $i => $q): ?>
      <div class="card mb-3"><div class="card-body">
        <div class="small text-body-secondary mb-1"><?= e($q['course_title']) ?> · <?= e($q['topic_title']) ?></div>
        <div class="fw-semibold mb-2"><?= $i + 1 ?>. <?= e($q['question_text']) ?></div>
        <?php foreach (option_letters() as $L): ?>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="answers[<?= (int)$q['id'] ?>]" id="r<?= (int)$q['id'] . $L ?>" value="<?= $L ?>">
            <label class="form-check-label" for="r<?= (int)$q['id'] . $L ?>"><?= $L ?>. <?= e($q['option_' . strtolower($L)]) ?></label>
          </div>
        <?php endforeach; ?>
      </div></div>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-lg" type="submit" data-confirm-unanswered>Check my answers</button>
  </form>
<?php endif; ?>
