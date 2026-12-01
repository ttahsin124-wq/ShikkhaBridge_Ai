<?php /* Shown to the course teacher/admin while browsing the learning space. Expects $canManage, $manageUrl. */ ?>
<?php if ($canManage): ?>
  <div class="xp-preview-bar">
    <?= icon('eye') ?> <span>Teacher preview: hidden items are shown faded and are not visible to students.</span>
    <a class="ms-auto" href="<?= url($manageUrl) ?>"><?= icon('edit') ?> Manage</a>
  </div>
<?php endif; ?>
