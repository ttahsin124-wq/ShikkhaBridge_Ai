<?php
/** Material form fields. Expects $tpl, $m (material or null), $errors, $prefix. Types come from the template. */
$formKey = $formKey ?? 'material';
// old input / errors only belong to this form when it was the one submitted (pages can hold two forms)
$old = (($_SESSION['old']['_form'] ?? '') === $formKey) ? $_SESSION['old'] : [];
$fErrors = $old ? $errors : [];
$val = fn($k, $def = '') => e($old[$k] ?? $m[$k] ?? $def);
$type = $old['type'] ?? $m['type'] ?? array_key_first($tpl['material_types']);
$published = $old ? !empty($old['is_published']) : ($m === null || (int)$m['is_published']);
$hasCode = isset($tpl['material_types']['code']);
$hasProblems = isset($tpl['material_types']['problem']) || isset($tpl['material_types']['exercise']);
?>
<input type="hidden" name="_form" value="<?= e($formKey) ?>">
<div class="row g-3" data-material-form>
  <div class="col-md-4">
    <label class="form-label" for="<?= $prefix ?>type">Type</label>
    <select class="form-select" id="<?= $prefix ?>type" name="type" data-material-type>
      <?php foreach ($tpl['material_types'] as $k => [$label]): ?>
        <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= err($fErrors, 'type') ?>
  </div>
  <div class="col-md-8">
    <label class="form-label" for="<?= $prefix ?>title">Title</label>
    <input class="form-control" id="<?= $prefix ?>title" name="title" required maxlength="200" value="<?= $val('title') ?>">
    <?= err($fErrors, 'title') ?>
  </div>
  <?php if ($hasCode): ?>
    <div class="col-md-4" data-show-for="code">
      <label class="form-label" for="<?= $prefix ?>language">Language</label>
      <input class="form-control" id="<?= $prefix ?>language" name="language" maxlength="30" list="<?= $prefix ?>langs" value="<?= $val('language') ?>" placeholder="e.g. python">
      <datalist id="<?= $prefix ?>langs"><option value="python"><option value="cpp"><option value="java"><option value="javascript"><option value="c"><option value="pseudocode"></datalist>
    </div>
  <?php endif; ?>
  <?php if ($hasProblems): $cur = $old['difficulty'] ?? $m['difficulty'] ?? ''; ?>
    <div class="col-md-4" data-show-for="problem exercise">
      <label class="form-label" for="<?= $prefix ?>difficulty">Difficulty</label>
      <select class="form-select" id="<?= $prefix ?>difficulty" name="difficulty">
        <option value="">Not set</option>
        <?php foreach (['easy', 'medium', 'hard'] as $d): ?><option value="<?= $d ?>" <?= $cur === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option><?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>
  <div class="col-12">
    <label class="form-label" for="<?= $prefix ?>body">Content</label>
    <textarea class="form-control xp-mono-input" id="<?= $prefix ?>body" name="body" rows="8"><?= $val('body') ?></textarea>
    <div class="form-text">Formatting: <code>## Heading</code>, <code>- list item</code>, <code>**bold**</code>, <code>`code`</code>, and code blocks between <code>```</code> lines. For a code example, paste the code itself.</div>
    <?= err($fErrors, 'body') ?>
  </div>
  <div class="col-md-8">
    <label class="form-label" for="<?= $prefix ?>url">Link (optional)</label>
    <input class="form-control" type="url" id="<?= $prefix ?>url" name="url" maxlength="255" value="<?= $val('url') ?>" placeholder="https://">
    <?= err($fErrors, 'url') ?>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="<?= $prefix ?>sort">Order</label>
    <input class="form-control" type="number" id="<?= $prefix ?>sort" name="sort_order" value="<?= $val('sort_order', 0) ?>">
  </div>
  <div class="col-12">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" role="switch" id="<?= $prefix ?>pub" name="is_published" value="1" <?= $published ? 'checked' : '' ?>>
      <label class="form-check-label" for="<?= $prefix ?>pub">Visible to students</label>
    </div>
  </div>
</div>
