<?php
/* Clinical knowledge & research — subject front page: specialty strip, content-type tabs, lead story, feed, A–Z rail. */
$lead = $feed[0] ?? null;
$rest = array_slice($feed, 1);
$types = array_values(array_unique(array_column($feed, 'type')));
$latestCase = null;
foreach ($feed as $f) if ($f['type'] === 'case') { $latestCase = $f; break; }
$topicUrl = fn($id) => url('/explore/' . (int)$s['id'] . '/topics/' . (int)$id);
$az = $topics;
usort($az, fn($a, $b) => strcasecmp($a['title'], $b['title']));
?>
<div class="xp-medical" style="<?= accent_style($s['accent']) ?>">
  <?php $manageUrl = '/teacher/subjects/' . (int)$s['id']; require APP_ROOT . '/views/explore/_shared/preview_bar.php'; ?>

  <header class="xp-mast">
    <div class="xp-mast-top">
      <a class="xp-mast-course" href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a>
      <span class="xp-mast-date"><?= e(date('l, j F Y')) ?></span>
    </div>
    <div class="xp-mast-main">
      <div>
        <div class="xp-mast-kicker"><?= icon('pulse') ?> <?= e($s['discipline_name']) ?></div>
        <h1 class="xp-serif"><?= e($s['title']) ?></h1>
        <?php if ($s['summary']): ?><p class="xp-mast-dek"><?= e($s['summary']) ?></p><?php endif; ?>
      </div>
      <div class="xp-search xp-search-light">
        <?= icon('search') ?>
        <input type="search" class="form-control" placeholder="Search conditions, cases, research…" data-xp-search aria-label="Search this subject">
      </div>
    </div>
    <?php if ($topics): ?>
      <nav class="xp-specialties" aria-label="Topics">
        <?php foreach ($topics as $tp): ?>
          <a href="<?= $topicUrl($tp['id']) ?>" class="<?= (int)$tp['is_published'] ? '' : 'is-hidden' ?>"><?= e($tp['meta']['specialty'] ?? $tp['title']) ?><?= isset($tp['meta']['specialty']) && $tp['meta']['specialty'] !== $tp['title'] ? ': ' . e($tp['title']) : '' ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </header>

  <?php if (!$topics): ?>
    <div class="xp-empty"><h2 class="h5">Nothing published yet</h2><p class="text-body-secondary mb-0"><?= $canManage ? 'Add topics from the subject manager.' : 'Your teacher is still preparing this subject.' ?></p></div>
  <?php else: ?>
  <div class="xp-med-layout" data-xp-filterable>
    <main class="xp-med-main">
      <?php if ($types): ?>
        <div class="xp-typetabs" role="group" aria-label="Filter by content type">
          <button type="button" class="is-active" data-xp-filter="type" data-value="">Latest</button>
          <?php foreach ($types as $ty): ?><button type="button" data-xp-filter="type" data-value="<?= e($ty) ?>"><?= e(ExploreTemplates::typeLabel($tpl, $ty, true)) ?></button><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!$feed): ?>
        <p class="text-body-secondary">No articles yet. Browse the topics on the right.</p>
      <?php else: ?>
        <a class="xp-lead<?= (int)$lead['is_published'] ? '' : ' is-hidden' ?>" href="<?= $topicUrl($lead['topic_id']) ?>#m<?= (int)$lead['id'] ?>"
           data-xp-item data-type="<?= e($lead['type']) ?>" data-text="<?= e(mb_strtolower($lead['title'] . ' ' . $lead['topic_title'] . ' ' . excerpt($lead['body'], 400))) ?>">
          <div class="xp-kicker"><?= e(ExploreTemplates::typeLabel($tpl, $lead['type'])) ?> · <?= e($lead['topic_title']) ?></div>
          <h2 class="xp-serif"><?= e($lead['title']) ?></h2>
          <p><?= e(excerpt($lead['body'], 260)) ?></p>
          <div class="xp-byline"><?= e($lead['author'] ?? '') ?> · <?= e(date('d M Y', strtotime($lead['created_at']))) ?> · <?= read_minutes($lead['body']) ?> min read</div>
        </a>

        <ul class="xp-feed list-unstyled">
          <?php foreach ($rest as $f): ?>
            <li data-xp-item data-type="<?= e($f['type']) ?>" data-text="<?= e(mb_strtolower($f['title'] . ' ' . $f['topic_title'] . ' ' . excerpt($f['body'], 300))) ?>">
              <a href="<?= $f['body'] || !$f['url'] ? $topicUrl($f['topic_id']) . '#m' . (int)$f['id'] : e($f['url']) ?>" class="<?= (int)$f['is_published'] ? '' : 'is-hidden' ?>"
                 <?= !$f['body'] && $f['url'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                <div class="xp-kicker"><?= e(ExploreTemplates::typeLabel($tpl, $f['type'])) ?></div>
                <h3 class="xp-serif"><?= e($f['title']) ?></h3>
                <?php if ($f['body']): ?><p><?= e(excerpt($f['body'], 170)) ?></p><?php endif; ?>
                <div class="xp-byline"><?= e($f['topic_title']) ?> · <?= e(date('d M Y', strtotime($f['created_at']))) ?></div>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
        <p class="xp-noresults" data-xp-empty hidden>Nothing matches. Try another search or content type.</p>
      <?php endif; ?>
    </main>

    <aside class="xp-med-rail">
      <?php if (!$canManage && $topics): $pct = (int)round($done / count($topics) * 100); ?>
        <section class="xp-rail-box">
          <h2 class="xp-rail-title">Your progress</h2>
          <div class="d-flex justify-content-between small mb-1"><span><?= (int)$done ?> of <?= count($topics) ?> topics reviewed</span><span><?= $pct ?>%</span></div>
          <div class="progress" role="progressbar" aria-label="Subject progress" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar xp-bar" style="width: <?= $pct ?>%"></div></div>
        </section>
      <?php endif; ?>

      <section class="xp-rail-box">
        <h2 class="xp-rail-title">Clinical topics A–Z</h2>
        <ul class="xp-az list-unstyled mb-0">
          <?php $letter = ''; foreach ($az as $tp): $l = mb_strtoupper(mb_substr($tp['title'], 0, 1)); ?>
            <?php if ($l !== $letter): $letter = $l; ?><li class="xp-az-letter"><?= e($l) ?></li><?php endif; ?>
            <li><a href="<?= $topicUrl($tp['id']) ?>" class="<?= (int)$tp['is_published'] ? '' : 'is-hidden' ?>">
              <span><?= e($tp['title']) ?><?php if (!empty($tp['meta']['system'])): ?><small><?= e($tp['meta']['system']) ?></small><?php endif; ?></span>
              <?php if ((int)$tp['is_done']): ?><span class="xp-done-mark is-on" title="Reviewed"><?= icon('check') ?></span><?php endif; ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <?php if ($latestCase): ?>
        <section class="xp-rail-box xp-case-box">
          <h2 class="xp-rail-title">Case of the week</h2>
          <a href="<?= $topicUrl($latestCase['topic_id']) ?>#m<?= (int)$latestCase['id'] ?>">
            <h3 class="xp-serif h6 mb-1"><?= e($latestCase['title']) ?></h3>
            <p class="small mb-0"><?= e(excerpt($latestCase['body'], 140)) ?></p>
          </a>
        </section>
      <?php endif; ?>
    </aside>
  </div>
  <?php endif; ?>
</div>
