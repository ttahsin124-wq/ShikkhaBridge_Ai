<?php
/* Programming & algorithms lab — topic page: complexity, visualizer, explanation / code / practice / resources tabs. */
$meta = $t['meta'];
$tags = array_filter(array_map('trim', explode(',', $meta['tags'] ?? '')));
$cx = array_filter(['Best' => $meta['time_best'] ?? '', 'Average' => $meta['time_avg'] ?? '', 'Worst' => $meta['time_worst'] ?? '', 'Space' => $meta['space'] ?? '']);
// keep only template sections that have content
$sections = [];
foreach ($tpl['sections'] as [$label, $types]) {
    $items = [];
    foreach ($types as $ty) foreach ($byType[$ty] ?? [] as $m) $items[] = $m;
    if ($items) $sections[] = [$label, $items, $types];
}
?>
<div class="xp-algorithm" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/topics/' . (int)$t['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <div class="xp-topic-layout">
    <aside class="xp-side" aria-label="Topics in <?= e($s['title']) ?>">
      <a class="xp-side-back" href="<?= url('/explore/' . (int)$s['id']) ?>"><?= icon('arrow-left') ?> <?= e($s['title']) ?></a>
      <ol class="xp-side-list">
        <?php foreach ($topics as $i => $tp): ?>
          <li>
            <a href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$tp['id']) ?>"
               class="<?= (int)$tp['id'] === (int)$t['id'] ? 'is-current' : '' ?><?= (int)$tp['is_done'] ? ' is-done' : '' ?><?= (int)$tp['is_published'] ? '' : ' is-hidden' ?>"
               <?= (int)$tp['id'] === (int)$t['id'] ? 'aria-current="page"' : '' ?>>
              <span class="xp-index"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <span class="flex-grow-1"><?= e($tp['title']) ?></span>
              <span class="xp-done-mark"><?= icon('check') ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    </aside>

    <div class="xp-topic-main">
      <header class="xp-topic-head">
        <div class="xp-prompt small"><span><?= e($c['title']) ?> / <?= e($s['title']) ?></span></div>
        <h1><?= e($t['title']) ?> <?php if (!(int)$t['is_published']): ?><span class="badge text-bg-secondary fs-6 align-middle">Hidden</span><?php endif; ?></h1>
        <?php if ($t['summary']): ?><p class="xp-topic-lead"><?= e($t['summary']) ?></p><?php endif; ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <?= difficulty_badge($t['difficulty']) ?>
          <?php foreach ($tags as $tag): ?><span class="xp-tag is-static">#<?= e($tag) ?></span><?php endforeach; ?>
          <span class="ms-auto"><?php require APP_ROOT . '/views/explore/_shared/progress.php'; ?></span>
        </div>
      </header>

      <?php if ($cx): ?>
        <div class="xp-cx-table" role="table" aria-label="Complexity">
          <?php foreach ($cx as $k => $v): ?>
            <div role="row"><span role="rowheader"><?= $k === 'Space' ? 'Space' : 'Time · ' . e($k) ?></span><code role="cell"><?= e($v) ?></code></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($meta['visualizer'])): ?>
        <section class="xp-viz" data-visualizer="<?= e($meta['visualizer']) ?>" aria-label="Interactive visualizer"
                 <?php if (!empty($meta['graph']) && is_array($meta['graph'])): ?>data-graph="<?= e(json_encode($meta['graph'])) ?>"<?php endif; ?>>
          <div class="xp-viz-head">
            <span class="xp-kicker"><?= icon('play') ?> Interactive visualizer</span>
            <span class="xp-viz-status" data-viz-status aria-live="polite">Press play to start.</span>
          </div>
          <div class="xp-viz-stage" data-viz-stage></div>
          <div class="xp-viz-controls" data-viz-controls></div>
        </section>
      <?php endif; ?>

      <?php if (!$sections): ?>
        <div class="xp-empty mt-3"><p class="text-body-secondary mb-0">No materials have been added to this topic yet.</p></div>
      <?php else: ?>
        <div class="xp-tabs" role="tablist" aria-label="Topic sections">
          <?php foreach ($sections as $i => [$label, $items]): ?>
            <button class="xp-tab<?= $i === 0 ? ' active' : '' ?>" id="tab-<?= $i ?>" data-bs-toggle="tab" data-bs-target="#pane-<?= $i ?>" type="button" role="tab"
                    aria-controls="pane-<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($label) ?> <span class="xp-count"><?= count($items) ?></span></button>
          <?php endforeach; ?>
        </div>
        <div class="tab-content">
          <?php foreach ($sections as $i => [$label, $items, $types]): ?>
            <div class="tab-pane fade<?= $i === 0 ? ' show active' : '' ?>" id="pane-<?= $i ?>" role="tabpanel" aria-labelledby="tab-<?= $i ?>" tabindex="0">
              <div class="xp-pane-stack">
                <?php foreach ($items as $m) { $variant = $m['type'] === 'problem' ? 'problem' : 'card'; require APP_ROOT . '/views/explore/_shared/material.php'; } ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php require APP_ROOT . '/views/explore/_shared/checkpoint.php'; ?>

      <nav class="xp-pager" aria-label="Previous and next topic">
        <?php if ($prev): ?><a href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$prev['id']) ?>"><span><?= icon('arrow-left') ?> Previous</span><strong><?= e($prev['title']) ?></strong></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($next): ?><a class="text-end" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$next['id']) ?>"><span>Next <?= icon('arrow-right') ?></span><strong><?= e($next['title']) ?></strong></a><?php endif; ?>
      </nav>

      <?php require APP_ROOT . '/views/explore/_shared/discussion.php'; ?>
    </div>
  </div>
</div>
