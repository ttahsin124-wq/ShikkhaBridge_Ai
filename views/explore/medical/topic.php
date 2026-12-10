<?php
/* Clinical knowledge & research — topic as a clinical reference article with key points, sections and cases. */
$meta = $t['meta'];
$keyPoints = lines_of($meta['key_points'] ?? '');
$sections = [];
foreach ($tpl['sections'] as [$label, $types]) {
    $items = [];
    foreach ($types as $ty) foreach ($byType[$ty] ?? [] as $m) $items[] = $m;
    if ($items) $sections[] = [$label, $items, 'sec-' . preg_replace('/[^a-z]+/', '-', strtolower($label))];
}
?>
<div class="xp-medical" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/topics/' . (int)$t['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
    <a href="<?= url('/explore/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a><span>/</span><span aria-current="page"><?= e($t['title']) ?></span>
  </nav>

  <div class="xp-med-article-layout">
    <nav class="xp-toc" aria-label="On this page">
      <div class="xp-rail-title">On this page</div>
      <ul class="list-unstyled mb-0">
        <?php if ($keyPoints): ?><li><a href="#key-points">Key points</a></li><?php endif; ?>
        <?php foreach ($sections as [$label, $items, $anchor]): ?><li><a href="#<?= $anchor ?>"><?= e($label) ?> <span>(<?= count($items) ?>)</span></a></li><?php endforeach; ?>
        <li><a href="#discussion">Clinical discussion</a></li>
      </ul>
    </nav>

    <article class="xp-med-article">
      <header>
        <div class="xp-mast-kicker"><?= icon('pulse') ?>
          <?= e($meta['specialty'] ?? $s['title']) ?><?php if (!empty($meta['system'])): ?> · <?= e($meta['system']) ?><?php endif; ?>
          <?php if (!(int)$t['is_published']): ?><span class="badge text-bg-secondary ms-1">Hidden</span><?php endif; ?>
        </div>
        <h1 class="xp-serif"><?= e($t['title']) ?></h1>
        <?php if ($t['summary']): ?><p class="xp-mast-dek"><?= e($t['summary']) ?></p><?php endif; ?>
        <div class="xp-byline d-flex flex-wrap align-items-center gap-2">
          <span>Prepared by <?= e($s['teacher_name']) ?> · <?= e(ucfirst($t['difficulty'])) ?> level · <?= count($materials) ?> resources</span>
          <span class="ms-auto"><?php require APP_ROOT . '/views/explore/_shared/progress.php'; ?></span>
        </div>
      </header>

      <?php foreach (array_filter(explode(',', $meta['visualizer'] ?? '')) as $viz): ?>
        <section class="xp-viz" data-visualizer="<?= e($viz) ?>" data-drug="<?= e($meta['pk_drug'] ?? '') ?>" aria-label="Interactive visual">
          <div class="xp-viz-head">
            <span class="xp-kicker"><?= icon('play') ?> Interactive visual</span>
            <span class="xp-viz-status" data-viz-status aria-live="polite"></span>
          </div>
          <div class="xp-med-viz" data-viz-stage></div>
          <div class="xp-viz-controls" data-viz-controls></div>
          <p class="xp-med-viz-note">Simplified teaching model with approximate values. Not for real dosing decisions.</p>
        </section>
      <?php endforeach; ?>

      <?php if ($keyPoints): ?>
        <section class="xp-keypoints" id="key-points">
          <h2>Key points</h2>
          <ul><?php foreach ($keyPoints as $kp): ?><li><?= e($kp) ?></li><?php endforeach; ?></ul>
        </section>
      <?php endif; ?>

      <?php if (!$sections): ?>
        <p class="text-body-secondary">No resources have been added to this topic yet.</p>
      <?php endif; ?>
      <?php foreach ($sections as [$label, $items, $anchor]): ?>
        <section class="xp-med-section" id="<?= $anchor ?>">
          <h2 class="xp-med-section-title"><?= e($label) ?></h2>
          <?php foreach ($items as $m) { $variant = 'article'; require APP_ROOT . '/views/explore/_shared/material.php'; } ?>
        </section>
      <?php endforeach; ?>

      <?php require APP_ROOT . '/views/explore/_shared/checkpoint.php'; ?>

      <?php $discussionTitle = 'Clinical discussion'; require APP_ROOT . '/views/explore/_shared/discussion.php'; ?>
    </article>

    <aside class="xp-med-rail">
      <section class="xp-rail-box">
        <h2 class="xp-rail-title">More in <?= e($s['title']) ?></h2>
        <ul class="xp-az list-unstyled mb-0">
          <?php foreach ($topics as $tp): if ((int)$tp['id'] === (int)$t['id']) continue; ?>
            <li><a href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$tp['id']) ?>" class="<?= (int)$tp['is_published'] ? '' : 'is-hidden' ?>">
              <span><?= e($tp['title']) ?><?php if (!empty($tp['meta']['specialty'])): ?><small><?= e($tp['meta']['specialty']) ?></small><?php endif; ?></span>
              <?php if ((int)$tp['is_done']): ?><span class="xp-done-mark is-on"><?= icon('check') ?></span><?php endif; ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php if ($next): ?>
        <a class="xp-rail-box xp-next-box" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$next['id']) ?>">
          <span class="xp-rail-title">Up next</span>
          <strong class="xp-serif"><?= e($next['title']) ?></strong>
        </a>
      <?php endif; ?>
    </aside>
  </div>
</div>
