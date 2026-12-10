<?php
/* General topic page (also used by the business template): key points, sections from the template, discussion. */
$meta = $t['meta'];
$keyPoints = lines_of($meta['key_points'] ?? '');
$sections = [];
foreach ($tpl['sections'] as [$label, $types]) {
    $items = [];
    foreach ($types as $ty) foreach ($byType[$ty] ?? [] as $m) $items[] = $m;
    if ($items) $sections[] = [$label, $items, 'sec-' . preg_replace('/[^a-z]+/', '-', strtolower($label))];
}
$wrap = $tpl['key'] === 'business' ? 'xp-business' : 'xp-general xp-' . $tpl['key'];
$kpTitle = $tpl['key'] === 'business' ? 'Key concepts' : 'Key points';
?>
<div class="<?= e($wrap) ?>" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/topics/' . (int)$t['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
    <a href="<?= url('/explore/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a><span>/</span><span aria-current="page"><?= e($t['title']) ?></span>
  </nav>

  <div class="xp-topic-layout">
    <aside class="xp-side" aria-label="<?= e($tpl['topic_word']) ?>s in <?= e($s['title']) ?>">
      <a class="xp-side-back" href="<?= url('/explore/' . (int)$s['id']) ?>"><?= icon('arrow-left') ?> All <?= strtolower(e($tpl['topic_word'])) ?>s</a>
      <ol class="xp-side-list">
        <?php foreach ($topics as $i => $tp): ?>
          <li><a href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$tp['id']) ?>"
                 class="<?= (int)$tp['id'] === (int)$t['id'] ? 'is-current' : '' ?><?= (int)$tp['is_done'] ? ' is-done' : '' ?><?= (int)$tp['is_published'] ? '' : ' is-hidden' ?>"
                 <?= (int)$tp['id'] === (int)$t['id'] ? 'aria-current="page"' : '' ?>>
            <span class="xp-index"><?= $i + 1 ?></span><span class="flex-grow-1"><?= e($tp['title']) ?></span><span class="xp-done-mark"><?= icon('check') ?></span>
          </a></li>
        <?php endforeach; ?>
      </ol>
    </aside>

    <div class="xp-topic-main">
      <header class="xp-topic-head">
        <span class="xp-kicker"><?= e($tpl['topic_word']) ?><?= !empty($meta['area']) ? ' · ' . e($meta['area']) : '' ?></span>
        <h1><?= e($t['title']) ?> <?php if (!(int)$t['is_published']): ?><span class="badge text-bg-secondary fs-6 align-middle">Hidden</span><?php endif; ?></h1>
        <?php if ($t['summary']): ?><p class="xp-topic-lead"><?= e($t['summary']) ?></p><?php endif; ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <?= difficulty_badge($t['difficulty']) ?>
          <?php foreach (array_filter(array_map('trim', explode(',', $meta['tags'] ?? ''))) as $tag): ?><span class="xp-tag is-static">#<?= e($tag) ?></span><?php endforeach; ?>
          <span class="ms-auto"><?php require APP_ROOT . '/views/explore/_shared/progress.php'; ?></span>
        </div>
      </header>

      <?php foreach (array_filter(explode(',', $meta['visualizer'] ?? '')) as $viz): ?>
        <section class="xp-viz" data-visualizer="<?= e($viz) ?>" aria-label="Interactive visual">
          <div class="xp-viz-head">
            <span class="xp-kicker"><?= icon('play') ?> Interactive visual</span>
            <span class="xp-viz-status" data-viz-status aria-live="polite"></span>
          </div>
          <div class="xp-med-viz" data-viz-stage></div>
          <div class="xp-viz-controls" data-viz-controls></div>
          <p class="xp-med-viz-note">Simplified teaching model. Move the sliders to see how each value changes the result.</p>
        </section>
      <?php endforeach; ?>

      <?php if ($keyPoints): ?>
        <section class="xp-keypoints"><h2><?= e($kpTitle) ?></h2><ul><?php foreach ($keyPoints as $kp): ?><li><?= e($kp) ?></li><?php endforeach; ?></ul></section>
      <?php endif; ?>

      <?php if (!$sections): ?>
        <div class="xp-empty mt-3"><p class="text-body-secondary mb-0">No materials have been added yet.</p></div>
      <?php else: ?>
        <nav class="xp-jump" aria-label="Sections">
          <?php foreach ($sections as [$label, $items, $anchor]): ?><a href="#<?= $anchor ?>"><?= e($label) ?> <span class="xp-count"><?= count($items) ?></span></a><?php endforeach; ?>
        </nav>
        <?php foreach ($sections as [$label, $items, $anchor]): ?>
          <section class="xp-section" id="<?= $anchor ?>">
            <h2 class="xp-section-title"><?= e($label) ?></h2>
            <div class="xp-pane-stack">
              <?php foreach ($items as $m) { $variant = in_array($m['type'], ['exercise', 'problem'], true) ? 'problem' : 'card'; require APP_ROOT . '/views/explore/_shared/material.php'; } ?>
            </div>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php require APP_ROOT . '/views/explore/_shared/checkpoint.php'; ?>

      <nav class="xp-pager" aria-label="Previous and next">
        <?php if ($prev): ?><a href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$prev['id']) ?>"><span><?= icon('arrow-left') ?> Previous</span><strong><?= e($prev['title']) ?></strong></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($next): ?><a class="text-end" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$next['id']) ?>"><span>Next <?= icon('arrow-right') ?></span><strong><?= e($next['title']) ?></strong></a><?php endif; ?>
      </nav>

      <?php require APP_ROOT . '/views/explore/_shared/discussion.php'; ?>
    </div>
  </div>
</div>
