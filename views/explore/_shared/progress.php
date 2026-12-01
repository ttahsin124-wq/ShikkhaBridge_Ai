<?php /* Mark-complete toggle for students (teachers previewing see nothing). Expects $t, $isDone, $canManage. */ ?>
<?php if (!$canManage): ?>
  <button class="btn xp-done-btn<?= $isDone ? ' is-done' : '' ?>" type="button"
          data-progress-url="<?= url('/api/explore/topics/' . (int)$t['id'] . '/progress') ?>" data-done="<?= $isDone ? '1' : '0' ?>" aria-pressed="<?= $isDone ? 'true' : 'false' ?>">
    <?= icon('check') ?> <span class="btn-label"><?= $isDone ? 'Completed' : 'Mark as complete' ?></span>
  </button>
<?php endif; ?>
