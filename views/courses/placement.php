<?php /* Student: short placement check for a course, then "your starting level". */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span><span aria-current="page">Placement check</span>
</nav>
<h1 class="h3 mb-1">Find your level</h1>

<?php if ($result !== null): ?>
  <div class="card"><div class="card-body p-4">
    <?php if ($result['topic']): ?>
      <p class="mb-1">Your starting point is topic <?= (int)$result['index'] + 1 ?> of <?= count($result['path']) ?>:</p>
      <p class="h5"><?= e($result['topic']['title']) ?> <span class="small text-body-secondary">· <?= e($result['topic']['subject_title']) ?></span></p>
      <p class="text-body-secondary small">Topics before this one are done for you. Questions you missed will come back in "Today's review".</p>
      <a class="btn btn-primary" href="<?= url('/explore/' . (int)$result['topic']['subject_id'] . '/topics/' . (int)$result['topic']['id']) ?>">Start this topic</a>
    <?php else: ?>
      <p class="h5">You already know everything in this course so far.</p>
      <p class="text-body-secondary small">Your teacher may add harder topics. Keep revising with "Today's review".</p>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= url('/courses/' . (int)$c['id']) ?>">Back to course</a>
  </div></div>

<?php elseif (!$questions): ?>
  <div class="card"><div class="card-body"><p class="mb-0">This course has no questions yet, so there is nothing to check. Start with the first topic.</p></div></div>

<?php else: ?>
  <p class="text-body-secondary">About <?= count($questions) ?> questions from easy to hard. Answer what you know and skip what you don't: this is not a test, it just finds the right place for you to start. No guessing!</p>
  <form method="post" action="<?= url('/courses/' . (int)$c['id'] . '/placement') ?>">
    <?= Csrf::field() ?>
    <?php foreach ($questions as $i => $q): ?>
      <div class="card mb-3"><div class="card-body">
        <div class="small text-body-secondary mb-1"><?= e($q['topic_title']) ?></div>
        <div class="fw-semibold mb-2"><?= $i + 1 ?>. <?= e($q['question_text']) ?></div>
        <?php foreach (option_letters() as $L): ?>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="answers[<?= (int)$q['id'] ?>]" id="p<?= (int)$q['id'] . $L ?>" value="<?= $L ?>">
            <label class="form-check-label" for="p<?= (int)$q['id'] . $L ?>"><?= $L ?>. <?= e($q['option_' . strtolower($L)]) ?></label>
          </div>
        <?php endforeach; ?>
      </div></div>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-lg" type="submit">Find my level</button>
  </form>
<?php endif; ?>
