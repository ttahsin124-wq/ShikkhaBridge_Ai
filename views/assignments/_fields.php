<?php
/** Assignment form fields (create + edit). Expects $a (assignment or null) and $errors. */
$old = $_SESSION['old'] ?? [];
$val = fn($k, $def = '') => e($old[$k] ?? $a[$k] ?? $def);
$dueVal = $old['due_at'] ?? (!empty($a['due_at']) ? date('Y-m-d\TH:i', strtotime($a['due_at'])) : '');
$rubricVal = $old['rubric'] ?? implode("\n", array_map(fn($r) => $r['label'] . ' | ' . $r['points'], $a['rubric'] ?? []));
$chk = fn($k, $def) => ($old ? !empty($old[$k]) : (isset($a[$k]) ? (bool)(int)$a[$k] : $def)) ? 'checked' : '';
?>
<div class="row g-3">
  <div class="col-md-8">
    <label class="form-label" for="asg-title">Title</label>
    <input class="form-control" id="asg-title" name="title" required maxlength="200" value="<?= $val('title') ?>" placeholder="e.g. Lab 3: Implement binary search">
    <?= err($errors, 'title') ?>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="asg-points">Points</label>
    <input class="form-control" type="number" id="asg-points" name="max_points" min="1" max="1000" required value="<?= $val('max_points', 20) ?>">
    <?= err($errors, 'max_points') ?>
  </div>
  <div class="col-12">
    <label class="form-label" for="asg-instructions">Instructions</label>
    <textarea class="form-control" id="asg-instructions" name="instructions" rows="7" required maxlength="20000" placeholder="What should students do, and how will you judge it?"><?= $val('instructions') ?></textarea>
    <div class="form-text">Formatting: <code>## Heading</code>, <code>- list item</code>, <code>**bold**</code>, <code>`code`</code>, and code blocks between <code>```</code> lines.</div>
    <?= err($errors, 'instructions') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="asg-due">Due date and time (optional)</label>
    <input class="form-control" type="datetime-local" id="asg-due" name="due_at" value="<?= e($dueVal) ?>">
    <div class="form-text">Bangladesh time. Leave empty for no deadline.</div>
    <?= err($errors, 'due_at') ?>
  </div>
  <div class="col-md-6">
    <label class="form-label" for="asg-rubric">Rubric (optional)</label>
    <textarea class="form-control xp-mono-input" id="asg-rubric" name="rubric" rows="3" placeholder="Correctness | 12&#10;Explanation | 8"><?= e($rubricVal) ?></textarea>
    <div class="form-text">One row per line: <code>What you check | points</code>. Rows must add up to the assignment's points.</div>
    <?= err($errors, 'rubric') ?>
  </div>
  <div class="col-12 d-flex flex-wrap gap-4">
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="asg-file" name="allow_file" value="1" <?= $chk('allow_file', true) ?>><label class="form-check-label" for="asg-file">Students can attach a file</label></div>
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="asg-late" name="allow_late" value="1" <?= $chk('allow_late', true) ?>><label class="form-check-label" for="asg-late">Accept late work (marked "late")</label></div>
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="asg-resubmit" name="allow_resubmit" value="1" <?= $chk('allow_resubmit', false) ?>><label class="form-check-label" for="asg-resubmit">Students can improve and resubmit once after feedback</label></div>
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="asg-pub" name="is_published" value="1" <?= $chk('is_published', true) ?>><label class="form-check-label" for="asg-pub">Visible to students</label></div>
  </div>
</div>
