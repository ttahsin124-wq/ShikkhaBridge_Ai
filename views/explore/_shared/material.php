<?php
/** One learning material. Expects $m, $tpl; optional $variant ('card' | 'article' | 'problem'). */
$variant = $variant ?? 'card';
$label = ExploreTemplates::typeLabel($tpl, $m['type']);
$hidden = !(int)$m['is_published'];
?>
<?php if ($m['type'] === 'code'): ?>
  <figure class="xp-codeblock<?= $hidden ? ' is-hidden' : '' ?>" id="m<?= (int)$m['id'] ?>">
    <figcaption>
      <span class="xp-dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <span class="xp-codeblock-title"><?= e($m['title']) ?></span>
      <?php if ($m['language']): ?><span class="xp-lang"><?= e($m['language']) ?></span><?php endif; ?>
      <span class="xp-hidden-tag">Hidden</span>
      <button class="btn btn-sm btn-ghost ms-auto" type="button" data-copy="#m<?= (int)$m['id'] ?> pre code" aria-label="Copy code"><?= icon('copy') ?> <span class="d-none d-sm-inline">Copy</span></button>
    </figcaption>
    <?php if (preg_match('/```/', (string)$m['body'])): ?>
      <div class="xp-prose"><?= rich_text($m['body']) ?></div>
    <?php else: ?>
      <pre class="xp-code"><code><?= e($m['body']) ?></code></pre>
    <?php endif; ?>
    <?php if ($m['url']): ?><div class="xp-codeblock-foot"><a href="<?= e($m['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external') ?> Source</a></div><?php endif; ?>
  </figure>

<?php elseif ($variant === 'problem'): ?>
  <details class="xp-problem<?= $hidden ? ' is-hidden' : '' ?>" id="m<?= (int)$m['id'] ?>">
    <summary>
      <span class="xp-type-ic"><?= icon(ExploreTemplates::typeIcon($tpl, $m['type'])) ?></span>
      <span class="flex-grow-1 fw-semibold"><?= e($m['title']) ?> <span class="xp-hidden-tag">Hidden</span></span>
      <?= difficulty_badge($m['difficulty']) ?>
    </summary>
    <div class="xp-problem-body">
      <?php if ($m['body']): ?><div class="xp-prose"><?= rich_text($m['body']) ?></div><?php endif; ?>
      <?php if ($m['url']): ?><a class="btn btn-sm btn-primary" href="<?= e($m['url']) ?>" target="_blank" rel="noopener noreferrer">Solve it <?= icon('external') ?></a><?php endif; ?>
    </div>
  </details>

<?php elseif (!$m['body'] && $m['url']): ?>
  <a class="xp-linkcard<?= $hidden ? ' is-hidden' : '' ?>" href="<?= e($m['url']) ?>" target="_blank" rel="noopener noreferrer" id="m<?= (int)$m['id'] ?>">
    <span class="xp-type-ic"><?= icon(ExploreTemplates::typeIcon($tpl, $m['type'])) ?></span>
    <span class="flex-grow-1">
      <span class="xp-kicker"><?= e($label) ?></span>
      <span class="d-block fw-semibold"><?= e($m['title']) ?> <span class="xp-hidden-tag">Hidden</span></span>
      <span class="d-block small text-body-secondary text-truncate"><?= e(parse_url($m['url'], PHP_URL_HOST)) ?></span>
    </span>
    <?= icon('external') ?>
  </a>

<?php else: ?>
  <article class="xp-material xp-material-<?= e($variant) ?> xp-type-<?= e($m['type']) ?><?= $hidden ? ' is-hidden' : '' ?>" id="m<?= (int)$m['id'] ?>">
    <div class="xp-kicker"><?= e($label) ?><?php if ($m['difficulty']): ?> · <?= e(ucfirst($m['difficulty'])) ?><?php endif; ?> <span class="xp-hidden-tag">Hidden</span></div>
    <h3 class="xp-material-title"><?= e($m['title']) ?></h3>
    <?php if ($variant === 'article'): ?>
      <div class="xp-byline"><?= e($m['author'] ?? '') ?><?= !empty($m['author']) ? ' · ' : '' ?><?= e(date('d M Y', strtotime($m['created_at']))) ?> · <?= read_minutes($m['body']) ?> min read</div>
    <?php endif; ?>
    <?php if ($m['body']): ?><div class="xp-prose"><?= rich_text($m['body']) ?></div><?php endif; ?>
    <?php if ($m['url']): ?><a class="xp-more" href="<?= e($m['url']) ?>" target="_blank" rel="noopener noreferrer"><?= $m['type'] === 'video' ? 'Watch video' : 'Open resource' ?> <?= icon('external') ?></a><?php endif; ?>
  </article>
<?php endif; ?>
