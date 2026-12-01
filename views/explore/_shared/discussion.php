<?php /* Topic discussion thread. Expects $t, $comments, $canManage; optional $discussionTitle. */ ?>
<section class="xp-discussion" id="discussion" aria-labelledby="discussion-title">
  <h2 class="h5" id="discussion-title"><?= e($discussionTitle ?? 'Discussion') ?> <span class="text-body-secondary fs-6">(<?= count($comments) ?>)</span></h2>
  <div id="delete-alert"></div>
  <?php if (!$comments): ?>
    <p class="text-body-secondary small">No questions yet. Ask one, your teacher and classmates can reply here.</p>
  <?php else: ?>
    <ul class="list-unstyled xp-comments">
      <?php foreach ($comments as $cm): $mine = (int)$cm['user_id'] === Auth::id(); ?>
        <li data-row>
          <img src="<?= e(avatar_url($cm)) ?>" alt="" class="nav-avatar">
          <div class="flex-grow-1">
            <div class="small"><strong><?= e($cm['name']) ?></strong>
              <?php if ($cm['role'] !== 'student'): ?><span class="badge xp-role-badge"><?= e(ucfirst($cm['role'])) ?></span><?php endif; ?>
              <span class="text-body-secondary">· <?= e(format_date($cm['created_at'])) ?></span></div>
            <div class="xp-comment-body"><?= nl2br(e($cm['body'])) ?></div>
          </div>
          <?php if ($mine || $canManage): ?>
            <button class="btn btn-sm btn-ghost text-danger align-self-start" type="button" aria-label="Delete comment"
                    data-delete-url="<?= url('/explore/comments/' . (int)$cm['id'] . '/delete') ?>" data-confirm="Delete this comment?"><?= icon('trash') ?></button>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="post" action="<?= url('/explore/topics/' . (int)$t['id'] . '/comments') ?>" class="xp-comment-form" data-validate novalidate>
    <?= Csrf::field() ?>
    <label class="visually-hidden" for="comment-body">Your comment</label>
    <textarea class="form-control" id="comment-body" name="body" rows="2" maxlength="1000" required placeholder="Ask a question or share an insight…"></textarea>
    <button class="btn btn-primary" type="submit">Post</button>
  </form>
</section>
