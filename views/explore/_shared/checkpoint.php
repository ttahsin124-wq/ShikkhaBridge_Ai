<?php
/* "Check yourself": the topic's quiz questions, answered right on the page (practice only, not graded).
   Expects $quiz (topic questions), $t, $isDone, $canManage. */
if (!$quiz) return;
?>
<section class="checkpoint" id="check-yourself" data-checkpoint data-cp-url="<?= $canManage ? '' : e(url('/api/explore/topics/' . (int)$t['id'] . '/checkpoint')) ?>" aria-labelledby="cp-h">
  <div class="checkpoint-head">
    <div>
      <span class="xp-kicker"><?= icon('target') ?> Check yourself</span>
      <h2 class="h5 mb-0 mt-1" id="cp-h"><?= count($quiz) ?> question<?= count($quiz) === 1 ? '' : 's' ?> on <?= e($t['title']) ?></h2>
      <p class="small text-body-secondary mb-0">Pick an answer to see if you are right and why. When you finish, your score is saved so your teacher can see where the class needs help.</p>
    </div>
    <div class="checkpoint-score" aria-live="polite"><strong data-cp-score>0</strong> / <?= count($quiz) ?> correct</div>
  </div>
  <ol class="checkpoint-list list-unstyled mb-0">
    <?php foreach ($quiz as $i => $q): ?>
      <li class="cp-q" data-cp-q data-qid="<?= (int)$q['id'] ?>" data-answer="<?= e($q['correct_option']) ?>">
        <p class="cp-text"><span class="cp-n"><?= $i + 1 ?>.</span> <?= inline_code($q['question_text']) ?></p>
        <div class="cp-opts" role="group" aria-label="Answers for question <?= $i + 1 ?>">
          <?php foreach (['A', 'B', 'C', 'D'] as $L): ?>
            <button type="button" class="cp-opt" data-cp-opt="<?= $L ?>"><span class="cp-letter"><?= $L ?></span><span><?= inline_code($q['option_' . strtolower($L)]) ?></span></button>
          <?php endforeach; ?>
        </div>
        <div class="cp-feedback" data-cp-feedback hidden>
          <strong data-cp-verdict></strong>
          <?php if ($q['explanation']): ?><span> <?= inline_code($q['explanation']) ?></span><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <div class="checkpoint-end" data-cp-end hidden>
    <span><span data-cp-summary></span> <span class="small text-body-secondary fw-normal" data-cp-saved aria-live="polite"></span></span>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-sm btn-ghost" data-cp-retry>Try again</button>
      <?php if (!$canManage && !$isDone): ?><button type="button" class="btn btn-sm btn-primary" data-cp-complete hidden><?= icon('check') ?> Mark topic as complete</button><?php endif; ?>
    </div>
  </div>
</section>
