<?php
$editing = $c !== null;
$selDisc = (int)($_SESSION['old']['discipline_id'] ?? $c['discipline_id'] ?? 0);
$published = !empty($_SESSION['old']) ?!empty($_SESSION['old']['is_published']) : (!$editing || (int)$c['is_published']);
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <a class="small" href="<?= url($editing ? '/teacher/courses/' . (int)$c['id'] : '/teacher/courses') ?>">&larr; Back</a>
    <div class="card mt-2"><div class="card-body p-4">
      <h1 class="h3 mb-1"><?= $editing ? 'Edit course' : 'Create a course' ?></h1>
      <p class="text-body-secondary">The department decides which learning space your subjects open in.</p>
      <form method="post" action="<?= $editing ? url('/teacher/courses/' . (int)$c['id'] . '/update') : url('/teacher/courses') ?>" data-validate novalidate>
        <?= Csrf::field() ?>

        <fieldset class="mb-4">
          <legend class="form-label">Department / academic category</legend>
          <div class="row g-2 xp-disc-picker">
            <?php foreach ($disciplines as $d): $tpl = ExploreTemplates::get($d['template']); ?>
              <div class="col-sm-6">
                <input class="btn-check" type="radio" name="discipline_id" id="disc-<?= (int)$d['id'] ?>" value="<?= (int)$d['id'] ?>"
                       <?= $selDisc === (int)$d['id'] ? 'checked' : '' ?> required>
                <label class="xp-disc-option" for="disc-<?= (int)$d['id'] ?>" style="<?= accent_style($d['accent']) ?>">
                  <span class="xp-disc-dot"></span>
                  <span>
                    <strong><?= e($d['name']) ?></strong>
                    <span class="d-block small text-body-secondary"><?= e($tpl['label']) ?></span>
                  </span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <?= err($errors, 'discipline_id') ?>
        </fieldset>

        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="title">Course title</label>
            <input class="form-control" id="title" name="title" required maxlength="150" value="<?= old('title', $c['title'] ?? '') ?>" placeholder="e.g. Data Structures I">
            <?= err($errors, 'title') ?>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="code">Course code (optional)</label>
            <input class="form-control" id="code" name="code" maxlength="30" value="<?= old('code', $c['code'] ?? '') ?>" placeholder="e.g. CSE-221">
            <?= err($errors, 'code') ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="level">Level</label>
            <?php $selLevel = (string)($_SESSION['old']['level'] ?? $c['level'] ?? ''); ?>
            <select class="form-select" id="level" name="level" aria-describedby="level-help">
              <option value="">Not set</option>
              <?php foreach (Course::LEVELS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $selLevel === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text" id="level-help">Classes 6–12 follow the NCTB national curriculum. AI lesson plans and questions are written for this level.</div>
            <?= err($errors, 'level') ?>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="stream">Group (Class 9–12 only)</label>
            <?php $selStream = (string)($_SESSION['old']['stream'] ?? $c['stream'] ?? ''); ?>
            <select class="form-select" id="stream" name="stream" aria-describedby="stream-help">
              <option value="">None</option>
              <?php foreach (Course::STREAMS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $selStream === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text" id="stream-help">Science, Business Studies or Humanities. Ignored for other levels.</div>
            <?= err($errors, 'stream') ?>
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Description (optional)</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="1000"><?= old('description', $c['description'] ?? '') ?></textarea>
            <?= err($errors, 'description') ?>
          </div>
          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" <?= $published ? 'checked' : '' ?>>
              <label class="form-check-label" for="is_published">Open to students (enrolled students can see it)</label>
            </div>
            <?php if ($editing): ?>
              <div class="form-check form-switch mt-2">
                <input class="form-check-input" type="checkbox" role="switch" id="mastery_gate" name="mastery_gate" value="1" <?= (!empty($_SESSION['old']) ? !empty($_SESSION['old']['mastery_gate']) : (int)($c['mastery_gate'] ?? 0)) ? 'checked' : '' ?>>
                <label class="form-check-label" for="mastery_gate">Unlock topics in order: a student opens the next topic after <?= Level::MASTERY ?>%+ on the previous "Check yourself"</label>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <div class="d-flex gap-2 mt-4">
          <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create course' ?></button>
          <a class="btn btn-outline-secondary" href="<?= url($editing ? '/teacher/courses/' . (int)$c['id'] : '/teacher/courses') ?>">Cancel</a>
        </div>
      </form>
    </div></div>
  </div>
</div>
