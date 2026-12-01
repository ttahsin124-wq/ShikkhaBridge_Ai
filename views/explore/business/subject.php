<?php
/* Business & management studio — subject as a module roadmap plus a board of the latest cases and frameworks. */
$total = count($topics);
$pct = $total ? (int)round($done / $total * 100) : 0;
$areas = array_values(array_unique(array_filter(array_map(fn($tp) => $tp['meta']['area'] ?? '', $topics))));
$cases = array_values(array_filter($feed, fn($f) => in_array($f['type'], ['case', 'framework'], true)));
$topicUrl = fn($id) => url('/explore/' . (int)$s['id'] . '/topics/' . (int)$id);
?>
<div class="xp-business" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/subjects/' . (int)$s['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <nav class="xp-crumbs" aria-label="Breadcrumb">
    <a href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span><span aria-current="page"><?= e($s['title']) ?></span>
  </nav>

  <header class="xp-biz-hero">
    <div>
      <div class="xp-mast-kicker"><?= icon('briefcase') ?> <?= e($s['discipline_name']) ?></div>
      <h1><?= e($s['title']) ?></h1>
      <p class="text-body-secondary mb-0"><?= e($s['summary'] ?: $tpl['tagline']) ?></p>
    </div>
    <div class="xp-kpis">
      <div><span>Modules</span><strong><?= $total ?></strong></div>
      <div><span>Cases</span><strong><?= count(array_filter($feed, fn($f) => $f['type'] === 'case')) ?></strong></div>
      <?php if (!$canManage): ?><div><span>Completed</span><strong><?= $pct ?>%</strong></div><?php endif; ?>
    </div>
  </header>

  <?php if (!$topics): ?>
    <div class="xp-empty"><h2 class="h5">No modules yet</h2><p class="text-body-secondary mb-0"><?= $canManage ? 'Add modules from the subject manager.' : 'Your teacher is still preparing this subject.' ?></p></div>
  <?php else: ?>
  <div data-xp-filterable>
    <div class="xp-toolbar">
      <div class="xp-search"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search modules and concepts…" data-xp-search aria-label="Search modules"></div>
      <?php if ($areas): ?>
        <div class="xp-filter-group" role="group" aria-label="Filter by functional area">
          <button type="button" class="xp-filter is-active" data-xp-filter="area" data-value="">All areas</button>
          <?php foreach ($areas as $a): ?><button type="button" class="xp-filter" data-xp-filter="area" data-value="<?= e(mb_strtolower($a)) ?>"><?= e($a) ?></button><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <ol class="xp-roadmap list-unstyled">
      <?php foreach ($topics as $i => $tp): $concepts = array_slice(lines_of($tp['meta']['key_points'] ?? ''), 0, 4); ?>
        <li data-xp-item data-area="<?= e(mb_strtolower($tp['meta']['area'] ?? '')) ?>"
            data-text="<?= e(mb_strtolower($tp['title'] . ' ' . $tp['summary'] . ' ' . implode(' ', $concepts))) ?>">
          <span class="xp-step<?= (int)$tp['is_done'] ? ' is-done' : '' ?>"><?= (int)$tp['is_done'] ? icon('check') : $i + 1 ?></span>
          <a class="xp-module<?= (int)$tp['is_published'] ? '' : ' is-hidden' ?>" href="<?= $topicUrl($tp['id']) ?>">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
              <span class="xp-kicker">Module <?= $i + 1 ?><?= !empty($tp['meta']['area']) ? ' · ' . e($tp['meta']['area']) : '' ?></span>
              <?= difficulty_badge($tp['difficulty']) ?> <span class="xp-hidden-tag">Hidden</span>
            </div>
            <h2 class="h5 mb-1"><?= e($tp['title']) ?></h2>
            <p class="small text-body-secondary mb-2"><?= e(excerpt($tp['summary'], 150)) ?></p>
            <?php if ($concepts): ?><div class="xp-concepts"><?php foreach ($concepts as $cc): ?><span><?= e($cc) ?></span><?php endforeach; ?></div><?php endif; ?>
            <span class="small text-body-secondary"><?= (int)$tp['material_count'] ?> materials</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="xp-noresults" data-xp-empty hidden>No modules match.</p>
  </div>

  <?php if ($cases): ?>
    <section class="mt-4">
      <h2 class="h5 mb-3">Case &amp; framework board</h2>
      <div class="xp-board">
        <?php foreach (array_slice($cases, 0, 6) as $f): ?>
          <a class="xp-board-card<?= (int)$f['is_published'] ? '' : ' is-hidden' ?>" href="<?= $topicUrl($f['topic_id']) ?>#m<?= (int)$f['id'] ?>">
            <span class="xp-kicker"><?= e(ExploreTemplates::typeLabel($tpl, $f['type'])) ?></span>
            <strong><?= e($f['title']) ?></strong>
            <span class="small text-body-secondary"><?= e(excerpt($f['body'], 110)) ?></span>
            <span class="small mt-auto"><?= e($f['topic_title']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
  <?php endif; ?>
</div>
