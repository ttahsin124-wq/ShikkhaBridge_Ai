<?php
/* General learning space — default interface for any discipline without a specialised template. */
$total = count($topics);
$pct = $total ? (int)round($done / $total * 100) : 0;
$theme = 'xp-' . $tpl['key'];
?>
<div class="xp-general <?= e($theme) ?>" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/subjects/' . (int)$s['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span><span aria-current="page"><?= e($s['title']) ?></span>
  </nav>

  <header class="xp-gen-hero">
    <div>
      <span class="xp-chip"><?= e($s['discipline_name']) ?></span>
      <h1 class="mt-2"><?= e($s['title']) ?></h1>
      <p class="text-body-secondary mb-0"><?= e($s['summary'] ?: $tpl['tagline']) ?></p>
    </div>
    <?php if (!$canManage && $total): ?>
      <div class="xp-gen-progress">
        <span class="xp-ring" style="--p: <?= $pct ?>" role="img" aria-label="<?= $pct ?>% complete"><span><?= $pct ?>%</span></span>
        <span class="small text-body-secondary"><?= (int)$done ?> / <?= $total ?> topics</span>
      </div>
    <?php endif; ?>
  </header>

  <?php if (!$topics): ?>
    <div class="xp-empty"><h2 class="h5">No topics yet</h2><p class="text-body-secondary mb-0"><?= $canManage ? 'Add topics from the subject manager.' : 'Your teacher is still preparing this subject.' ?></p></div>
  <?php else: ?>
  <div data-xp-filterable>
    <div class="xp-toolbar">
      <div class="xp-search"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search topics…" data-xp-search aria-label="Search topics"></div>
      <div class="xp-filter-group" role="group" aria-label="Filter by level">
        <button type="button" class="xp-filter is-active" data-xp-filter="diff" data-value="">All</button>
        <?php foreach (['beginner', 'intermediate', 'advanced'] as $d): ?><button type="button" class="xp-filter" data-xp-filter="diff" data-value="<?= $d ?>"><?= ucfirst($d) ?></button><?php endforeach; ?>
      </div>
    </div>
    <div class="row g-3">
      <?php foreach ($topics as $i => $tp): ?>
        <div class="col-md-6 col-xl-4" data-xp-item data-diff="<?= e($tp['difficulty']) ?>" data-text="<?= e(mb_strtolower($tp['title'] . ' ' . $tp['summary'] . ' ' . ($tp['meta']['tags'] ?? ''))) ?>">
          <a class="xp-subject-card<?= (int)$tp['is_published'] ? '' : ' is-hidden' ?><?= (int)$tp['is_done'] ? ' is-done' : '' ?>" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$tp['id']) ?>">
            <span class="xp-subject-index"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <h2 class="h5 mb-1"><?= e($tp['title']) ?> <span class="xp-hidden-tag">Hidden</span></h2>
            <p class="small text-body-secondary mb-3"><?= e(excerpt($tp['summary'], 120)) ?></p>
            <div class="d-flex flex-wrap gap-2 align-items-center small">
              <?= difficulty_badge($tp['difficulty']) ?> <span><?= (int)$tp['material_count'] ?> materials</span>
              <span class="xp-done-mark ms-auto" title="Completed"><?= icon('check') ?></span>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="xp-noresults" data-xp-empty hidden>No topics match.</p>
  </div>
  <?php endif; ?>
</div>
