<?php
/**
 * "Where am I / what next" tracker for building a course.
 * Expects: $c (course), $stepHere ('subjects' | 'topics' | 'materials' | 'students').
 * Optional: $stepCounts ['subjects','topics','materials','students'] and $stepNext [text, url] (course page only).
 */
$tw = strtolower($tpl['topic_word'] ?? 'Topic');
$defs = [
    'subjects' => ['Subjects', 'Big areas of the course'],
    'topics' => [ucfirst($tw) . 's', 'Lessons inside a subject'],
    'materials' => ['Materials', 'What students read and practise'],
    'students' => ['Students', 'Who can see the course'],
];
$keys = array_keys($defs);
$hereIdx = array_search($stepHere, $keys, true);
?>
<nav class="course-steps" aria-label="Course building steps">
  <ol>
    <?php foreach ($keys as $i => $k): [$label, $help] = $defs[$k];
      $n = isset($stepCounts) ? (int)($stepCounts[$k] ?? 0) : null;
      $state = $i === $hereIdx ? 'here' : ($n !== null ? ($n > 0 ? 'done' : 'todo') : ($i < $hereIdx ? 'done' : 'todo')); ?>
      <li class="is-<?= $state ?>"<?= $state === 'here' ? ' aria-current="step"' : '' ?>>
        <span class="course-step-dot" aria-hidden="true"><?= $state === 'done' ? icon('check') : $i + 1 ?></span>
        <span class="course-step-text">
          <strong><?= e($label) ?><?php if ($n !== null): ?> <span class="course-step-n"><?= $n ?></span><?php endif; ?></strong>
          <small><?= e($help) ?></small>
        </span>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php if (!empty($stepNext)): ?>
    <div class="course-next">
      <span><?= icon('arrow-right') ?> <strong>Next step:</strong> <?= e($stepNext[0]) ?></span>
      <?php if (!empty($stepNext[1])): ?><a class="btn btn-sm btn-primary" href="<?= e($stepNext[1]) ?>"><?= e($stepNext[2] ?? 'Go') ?></a><?php endif; ?>
    </div>
  <?php endif; ?>
</nav>
