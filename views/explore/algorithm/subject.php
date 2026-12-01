<?php
/* Programming & algorithms lab — subject overview: searchable, filterable topic grid. */
$total = count($topics);
$pct = $total ? (int)round($done / $total * 100) : 0;
$problems = array_sum(array_column($topics, 'problem_count'));
$allTags = [];
foreach ($topics as $tp) foreach (array_filter(array_map('trim', explode(',', $tp['meta']['tags'] ?? ''))) as $tag) $allTags[mb_strtolower($tag)] = $tag;
ksort($allTags);
$slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $s['discipline_short'] ?: 'cs'));
?>
<div class="xp-algorithm" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/subjects/' . (int)$s['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span><span aria-current="page"><?= e($s['title']) ?></span>
  </nav>

  <header class="xp-lab-hero">
    <div class="xp-lab-hero-main">
      <div class="xp-prompt"><span>~/<?= e($slug) ?>/<?= e(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $s['title']))) ?></span> $ explore<i class="xp-caret" aria-hidden="true"></i></div>
      <h1><?= e($s['title']) ?></h1>
      <p><?= e($s['summary'] ?: 'Visualise how each algorithm works, read the explanation, study the code, then practise.') ?></p>
    </div>
    <dl class="xp-lab-stats">
      <div><dt>Topics</dt><dd><?= $total ?></dd></div>
      <div><dt>Problems</dt><dd><?= (int)$problems ?></dd></div>
      <?php if (!$canManage): ?>
        <div class="xp-ring-wrap"><dt>Progress</dt>
          <dd><span class="xp-ring" style="--p: <?= $pct ?>" role="img" aria-label="<?= $pct ?>% complete"><span><?= $pct ?>%</span></span></dd></div>
      <?php endif; ?>
    </dl>
  </header>

  <?php if (!$topics): ?>
    <div class="xp-empty"><h2 class="h5">No topics yet</h2><p class="text-body-secondary mb-0"><?= $canManage ? 'Add topics from the subject manager.' : 'Your teacher is still preparing this subject.' ?></p></div>
  <?php else: ?>
  <div data-xp-filterable>
    <div class="xp-toolbar">
      <div class="xp-search">
        <?= icon('search') ?>
        <input type="search" class="form-control" placeholder="Search algorithms and data structures…" data-xp-search aria-label="Search topics">
        <kbd class="d-none d-md-inline">/</kbd>
      </div>
      <div class="xp-filter-group" role="group" aria-label="Filter by level">
        <button type="button" class="xp-filter is-active" data-xp-filter="diff" data-value="">All</button>
        <button type="button" class="xp-filter" data-xp-filter="diff" data-value="beginner">Beginner</button>
        <button type="button" class="xp-filter" data-xp-filter="diff" data-value="intermediate">Intermediate</button>
        <button type="button" class="xp-filter" data-xp-filter="diff" data-value="advanced">Advanced</button>
      </div>
    </div>
    <?php if ($allTags): ?>
      <div class="xp-tagbar" role="group" aria-label="Filter by tag">
        <button type="button" class="xp-tag is-active" data-xp-filter="tag" data-value="">#all</button>
        <?php foreach ($allTags as $k => $tag): ?><button type="button" class="xp-tag" data-xp-filter="tag" data-value="<?= e($k) ?>">#<?= e($tag) ?></button><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="xp-lab-grid">
      <?php foreach ($topics as $i => $tp):
        $tags = array_filter(array_map('trim', explode(',', $tp['meta']['tags'] ?? '')));
        $time = $tp['meta']['time_avg'] ?? ($tp['meta']['time_worst'] ?? ''); ?>
        <a class="xp-lab-card<?= (int)$tp['is_published'] ? '' : ' is-hidden' ?><?= (int)$tp['is_done'] ? ' is-done' : '' ?>"
           href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$tp['id']) ?>"
           data-xp-item data-diff="<?= e($tp['difficulty']) ?>" data-tags="<?= e(mb_strtolower(implode('|', $tags))) ?>"
           data-text="<?= e(mb_strtolower($tp['title'] . ' ' . $tp['summary'] . ' ' . implode(' ', $tags))) ?>">
          <div class="xp-lab-card-top">
            <span class="xp-index"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <?php if (!empty($tp['meta']['visualizer'])): ?><span class="xp-viz-badge"><?= icon('play') ?> Visualizer</span><?php endif; ?>
            <span class="xp-done-mark" title="Completed"><?= icon('check') ?></span>
          </div>
          <h2 class="xp-lab-card-title"><?= e($tp['title']) ?> <span class="xp-hidden-tag">Hidden</span></h2>
          <p class="xp-lab-card-text"><?= e(excerpt($tp['summary'], 120)) ?></p>
          <div class="xp-lab-card-meta">
            <?= difficulty_badge($tp['difficulty']) ?>
            <?php if ($time): ?><span class="xp-complexity" title="Average time"><?= e($time) ?></span><?php endif; ?>
            <?php if (!empty($tp['meta']['space'])): ?><span class="xp-complexity xp-complexity-alt" title="Space"><?= e($tp['meta']['space']) ?></span><?php endif; ?>
          </div>
          <?php if ($tags): ?><div class="xp-lab-card-tags"><?php foreach (array_slice($tags, 0, 4) as $tag): ?><span>#<?= e($tag) ?></span><?php endforeach; ?></div><?php endif; ?>
          <div class="xp-lab-card-foot">
            <span><?= (int)$tp['material_count'] ?> materials<?= (int)$tp['problem_count'] ? ' · ' . (int)$tp['problem_count'] . ' problems' : '' ?></span>
            <span class="xp-go"><?= icon('arrow-right') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="xp-noresults" data-xp-empty hidden>No topics match. Try another search or filter.</p>
  </div>
  <?php endif; ?>
</div>
