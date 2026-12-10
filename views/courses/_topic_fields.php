<?php
/**
 * Topic form fields. Expects $tpl (template), $t (topic or null), $errors, $prefix (unique id prefix).
 * The extra fields come from the template registry, so each discipline asks for what it needs.
 */
$formKey = $formKey ?? 'topic';
// old input / errors only belong to this form when it was the one submitted (pages can hold two forms)
$old = (($_SESSION['old']['_form'] ?? '') === $formKey) ? $_SESSION['old'] : [];
$fErrors = $old ? $errors : [];
$val = fn($k, $def = '') => e($old[$k] ?? $t[$k] ?? $def);
$metaVal = fn($k) => e($old['meta'][$k] ?? $t['meta'][$k] ?? '');
$diff = $old['difficulty'] ?? $t['difficulty'] ?? 'beginner';
$published = $old ? !empty($old['is_published']) : ($t === null || (int)$t['is_published']);
?>
<input type="hidden" name="_form" value="<?= e($formKey) ?>">
<div class="row g-3">
  <div class="col-md-8">
    <label class="form-label" for="<?= $prefix ?>title"><?= e($tpl['topic_word']) ?> name</label>
    <input class="form-control" id="<?= $prefix ?>title" name="title" required maxlength="150" value="<?= $val('title') ?>">
    <?= err($fErrors, 'title') ?>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="<?= $prefix ?>difficulty">Level</label>
    <select class="form-select" id="<?= $prefix ?>difficulty" name="difficulty">
      <?php foreach (['beginner', 'intermediate', 'advanced'] as $d): ?>
        <option value="<?= $d ?>" <?= $diff === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12">
    <label class="form-label" for="<?= $prefix ?>summary">Summary</label>
    <textarea class="form-control" id="<?= $prefix ?>summary" name="summary" rows="2" maxlength="500"><?= $val('summary') ?></textarea>
    <?= err($fErrors, 'summary') ?>
  </div>
  <?php foreach ($tpl['topic_fields'] as $f): [$key, $label, $kind, $hint] = $f; $id = $prefix . 'meta-' . $key; ?>
    <?php if ($kind === 'graph'):
      // stored as an array in meta; old input (after a failed save) is the editor's JSON string
      $gv = $old['meta'][$key] ?? $t['meta'][$key] ?? '';
      $gv = is_array($gv) ? json_encode($gv) : (string)$gv; ?>
      <div class="col-12" data-graph-field>
        <span class="form-label d-block" id="<?= $id ?>-label"><?= e($label) ?></span>
        <div class="xp-graph-editor" data-graph-editor aria-labelledby="<?= $id ?>-label">
          <div class="xp-ge-toolbar">
            <div class="btn-group btn-group-sm" role="group" aria-label="Editor mode">
              <button type="button" class="btn btn-outline-primary active" data-ge-mode="build" aria-pressed="true"><?= icon('plus') ?> Add &amp; connect</button>
              <button type="button" class="btn btn-outline-primary" data-ge-mode="delete" aria-pressed="false"><?= icon('trash') ?> Delete</button>
            </div>
            <label class="xp-ge-check"><input type="checkbox" class="form-check-input" data-ge-directed> Directed</label>
            <label class="xp-ge-check">Start <select class="form-select form-select-sm" data-ge-start></select></label>
            <span class="ms-auto d-flex gap-1">
              <button type="button" class="btn btn-sm btn-ghost" data-ge-sample>Sample graph</button>
              <button type="button" class="btn btn-sm btn-ghost text-danger" data-ge-clear>Clear</button>
            </span>
          </div>
          <svg class="xp-ge-canvas" viewBox="0 0 <?= ExploreTemplates::GRAPH_W ?> <?= ExploreTemplates::GRAPH_H ?>" data-ge-canvas role="application" aria-label="Graph editor canvas"></svg>
          <div class="xp-ge-help" data-ge-help>Click empty space to add a node. Click a node, then another, to connect them (click an edge's nodes again to remove it). Drag nodes to move them.</div>
          <textarea name="meta[<?= e($key) ?>]" hidden data-ge-value><?= e($gv) ?></textarea>
        </div>
        <div class="form-text"><?= e($hint) ?></div>
      </div>
      <?php continue; endif; ?>
    <?php if ($kind === 'checks'):
      $cur = $old['meta'][$key] ?? $t['meta'][$key] ?? '';
      $cur = is_array($cur) ? $cur : explode(',', (string)$cur); ?>
      <fieldset class="col-12">
        <legend class="form-label fs-6"><?= e($label) ?></legend>
        <?php foreach ($f[4] as $ov => $ol): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="<?= $id . '-' . e($ov) ?>" name="meta[<?= e($key) ?>][]" value="<?= e($ov) ?>" <?= in_array((string)$ov, $cur, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="<?= $id . '-' . e($ov) ?>"><?= e($ol) ?></label>
          </div>
        <?php endforeach; ?>
        <div class="form-text"><?= e($hint) ?></div>
      </fieldset>
      <?php continue; endif; ?>
    <div class="<?= $kind === 'textarea' ? 'col-12' : 'col-md-6' ?>">
      <label class="form-label" for="<?= $id ?>"><?= e($label) ?></label>
      <?php if ($kind === 'select'):$cur = $old['meta'][$key] ?? $t['meta'][$key] ?? ''; ?>
        <select class="form-select" id="<?= $id ?>" name="meta[<?= e($key) ?>]">
          <?php foreach ($f[4] as $ov => $ol): ?>
            <option value="<?= e($ov) ?>" <?= (string)$cur === (string)$ov ? 'selected' : '' ?>><?= e($ol) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($kind === 'textarea'): ?>
        <textarea class="form-control" id="<?= $id ?>" name="meta[<?= e($key) ?>]" rows="3"><?= $metaVal($key) ?></textarea>
      <?php else: ?>
        <input class="form-control" id="<?= $id ?>" name="meta[<?= e($key) ?>]" maxlength="120" value="<?= $metaVal($key) ?>">
      <?php endif; ?>
      <div class="form-text"><?= e($hint) ?></div>
    </div>
  <?php endforeach; ?>
  <?php if ($t !== null): ?>
    <div class="col-md-4">
      <label class="form-label" for="<?= $prefix ?>sort">Order</label>
      <input class="form-control" type="number" id="<?= $prefix ?>sort" name="sort_order" value="<?= $val('sort_order', 0) ?>">
    </div>
  <?php endif; ?>
  <div class="col-12">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" role="switch" id="<?= $prefix ?>pub" name="is_published" value="1" <?= $published ? 'checked' : '' ?>>
      <label class="form-check-label" for="<?= $prefix ?>pub">Visible to students</label>
    </div>
  </div>
</div>
