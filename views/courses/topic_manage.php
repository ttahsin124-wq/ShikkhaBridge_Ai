<?php /* Teacher: one topic — its settings and its learning materials. */ ?>
<nav class="xp-crumbs" aria-label="Breadcrumb">
  <a href="<?= url('/teacher/courses') ?>">Courses</a><span>/</span>
  <a href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a><span>/</span>
  <a href="<?= url('/teacher/subjects/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a><span>/</span>
  <span aria-current="page"><?= e($t['title']) ?></span>
</nav>

<header class="xp-manage-head" style="<?= accent_style($c['accent']) ?>">
  <div>
    <span class="xp-chip"><?= e($tpl['topic_word']) ?></span> <?= difficulty_badge($t['difficulty']) ?>
    <?php if (!(int)$t['is_published']): ?><span class="badge text-bg-secondary ms-1">Hidden</span><?php endif; ?>
    <h1 class="h3 mt-2 mb-1"><?= e($t['title']) ?></h1>
    <p class="text-body-secondary mb-0"><?= e($t['summary']) ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-start">
    <a class="btn btn-primary" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$t['id']) ?>"><?= icon('eye') ?> Preview</a>
    <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/delete') ?>" onsubmit="return confirm('Delete this topic and its materials?')">
      <?= Csrf::field() ?><button class="btn btn-outline-danger" type="submit"><?= icon('trash') ?> Delete</button>
    </form>
  </div>
</header>

<?php $stepHere = 'materials'; require __DIR__ . '/_steps.php'; ?>

<div id="delete-alert"></div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card" id="materials"><div class="card-body">
      <h2 class="h5 mb-3">Learning materials <span class="text-body-secondary fs-6">(<?= count($materials) ?>)</span></h2>
      <?php if (!$materials): ?>
        <p class="text-body-secondary">Nothing here yet. Add <?= e(strtolower(implode(', ', array_map(fn($x) => $x[1], array_slice($tpl['material_types'], 0, 3))))) ?> and more below.</p>
      <?php else: ?>
        <div class="list-group list-group-flush xp-manage-list">
          <?php foreach ($materials as $m): $pub = (int)$m['is_published']; ?>
            <div class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2<?= $pub ? '' : ' is-hidden' ?>" data-row>
              <span class="xp-type-ic" title="<?= e(ExploreTemplates::typeLabel($tpl, $m['type'])) ?>"><?= icon(ExploreTemplates::typeIcon($tpl, $m['type'])) ?></span>
              <div class="flex-grow-1">
                <span class="fw-semibold"><?= e($m['title']) ?></span> <span class="xp-hidden-tag">Hidden</span>
                <div class="small text-body-secondary"><?= e(ExploreTemplates::typeLabel($tpl, $m['type'])) ?><?= $m['language'] ? ' · ' . e($m['language']) : '' ?><?= $m['difficulty'] ? ' · ' . e(ucfirst($m['difficulty'])) : '' ?></div>
              </div>
              <a class="btn btn-sm btn-outline-secondary" href="<?= url('/teacher/materials/' . (int)$m['id'] . '/edit') ?>">Edit</a>
              <button class="btn btn-sm btn-ghost" type="button" data-toggle-url="<?= url('/teacher/materials/' . (int)$m['id'] . '/toggle') ?>"
                      title="<?= $pub ? 'Hide from students' : 'Show to students' ?>" aria-label="<?= $pub ? 'Hide from students' : 'Show to students' ?>"><?= icon($pub ? 'eye' : 'eye-off') ?></button>
              <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete <?= e($m['title']) ?>"
                      data-delete-url="<?= url('/teacher/materials/' . (int)$m['id'] . '/delete') ?>" data-confirm="Delete this material?"><?= icon('trash') ?></button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div></div>

    <div class="card mt-3" id="add-material"><div class="card-body">
      <h2 class="h5 mb-3"><?= icon('plus') ?> Add material</h2>
      <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/materials') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $m = null; $formKey = 'material'; $prefix = 'mat-'; require __DIR__ . '/_material_fields.php'; ?>
        <button class="btn btn-primary mt-3" type="submit">Add material</button>
      </form>
    </div></div>
  </div>

  <div class="col-lg-5">
    <div class="card"><div class="card-body">
      <h2 class="h5 mb-3"><?= e($tpl['topic_word']) ?> settings</h2>
      <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/update') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <?php $formKey = 'topic'; $prefix = 'topic-'; require __DIR__ . '/_topic_fields.php'; ?>
        <button class="btn btn-outline-primary mt-3" type="submit">Save <?= strtolower(e($tpl['topic_word'])) ?></button>
      </form>
    </div></div>
  </div>
</div>

<!-- Quiz questions for this topic: saved list + AI studio -->
<section class="card mt-4" id="questions" aria-labelledby="tq-h"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h2 class="h5 mb-0" id="tq-h">Quiz questions <span class="text-body-secondary fs-6">(<?= count($questions) ?>)</span></h2>
      <p class="small text-body-secondary mb-0">Students answer these under "Check yourself" at the end of the topic, and see the explanation after each answer.</p>
    </div>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('/explore/' . (int)$s['id'] . '/topics/' . (int)$t['id']) ?>#check-yourself"><?= icon('eye') ?> See it as a student</a>
  </div>
  <?php $drafts = count(array_filter($questions, fn($q) => !(int)$q['is_published'])); ?>
  <?php if ($drafts): ?>
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
      <span class="small"><?= icon('sparkles') ?> <strong><?= $drafts ?> draft question<?= $drafts === 1 ? '' : 's' ?> from your AI assistant.</strong> Students can't see them yet. Delete any you don't want, then publish the rest.</span>
      <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/questions/publish') ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-sm btn-primary" type="submit"><?= icon('check') ?> Publish drafts</button>
      </form>
    </div>
  <?php endif; ?>
  <?php if ($questions): ?>
    <ol class="tq-list mb-4">
      <?php foreach ($questions as $q): ?>
        <li data-row>
          <div class="flex-grow-1">
            <div class="fw-semibold"><?= inline_code($q['question_text']) ?></div>
            <div class="small text-body-secondary">
              Answer <?= e($q['correct_option']) ?>: <?= inline_code($q['option_' . strtolower($q['correct_option'])]) ?>
              <?php if (!(int)$q['is_published']): ?><span class="badge text-bg-warning ms-1">Draft</span>
              <?php elseif ($q['source'] === 'ai'): ?><span class="aiq-badge is-ai ms-1">AI, reviewed</span><?php endif; ?>
            </div>
          </div>
          <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete question"
                  data-delete-url="<?= url('/teacher/topic-questions/' . (int)$q['id'] . '/delete') ?>" data-confirm="Delete this question?"><?= icon('trash') ?></button>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <?php $studio = ['mode' => 'topic', 'generate' => url('/api/teacher/topics/' . (int)$t['id'] . '/questions/generate'),
                   'save' => url('/teacher/topics/' . (int)$t['id'] . '/questions'), 'materials' => count($materials)];
        require APP_ROOT . '/views/partials/ai_question_studio.php'; ?>
</div></section>

<!-- Lesson plan: teacher-only, AI drafts it, the teacher edits and saves -->
<?php $lpLang = (string)($_SESSION['old']['lang'] ?? $plan['lang'] ?? (Auth::user()['language_pref'] ?? 'en'));
      $lpMin = (int)($_SESSION['old']['minutes'] ?? $plan['minutes'] ?? 40); ?>
<style>@media print { body * { visibility: hidden; } #lp-print, #lp-print * { visibility: visible; } #lp-print { position: absolute; inset: 0 auto auto 0; width: 100%; } }</style>
<section class="card mt-4" id="lesson-plan" aria-labelledby="lp-h"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
      <h2 class="h5 mb-0" id="lp-h">Lesson plan <span class="badge text-bg-light border fw-normal">Teachers only</span></h2>
      <p class="small text-body-secondary mb-0">For <?= e(Course::LEVELS[$c['level'] ?? ''] ?? 'the course level (not set: choose it in the course settings)') ?>. Students never see this plan.</p>
    </div>
    <?php if ($plan): ?><button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()"><?= icon('book') ?> Print plan</button><?php endif; ?>
  </div>

  <?php if ($plan): ?>
    <article id="lp-print" class="xp-prose border rounded p-3 mb-3">
      <h3 class="h5"><?= e($t['title']) ?> <span class="small text-body-secondary fw-normal">· <?= (int)$plan['minutes'] ?> min · <?= e($c['title']) ?></span></h3>
      <?= rich_text($plan['body']) ?>
      <p class="small text-body-secondary mb-0">Saved <?= e(date('j M Y', strtotime($plan['updated_at']))) ?><?= $plan['source'] === 'ai' ? ' · drafted with AI, reviewed by the teacher' : '' ?></p>
    </article>
  <?php endif; ?>

  <form method="post" action="<?= url('/teacher/topics/' . (int)$t['id'] . '/lesson-plan') ?>" data-lesson-plan data-ai-url="<?= url('/api/teacher/topics/' . (int)$t['id'] . '/lesson-plan/draft') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="source" value="<?= e($plan['source'] ?? 'manual') ?>" data-lp-source>
    <div class="row g-2 align-items-end mb-2">
      <div class="col-sm-3">
        <label class="form-label small" for="lp-minutes">Class length</label>
        <select class="form-select form-select-sm" id="lp-minutes" name="minutes">
          <?php foreach (LessonPlan::MINUTES as $m): ?><option value="<?= $m ?>" <?= $lpMin === $m ? 'selected' : '' ?>><?= $m ?> minutes</option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label small" for="lp-lang">Language</label>
        <select class="form-select form-select-sm" id="lp-lang" name="lang">
          <option value="en" <?= $lpLang === 'bn' ? '' : 'selected' ?>>English</option>
          <option value="bn" <?= $lpLang === 'bn' ? 'selected' : '' ?>>বাংলা</option>
        </select>
      </div>
      <div class="col-sm-6">
        <label class="form-label small" for="lp-focus">Focus (optional)</label>
        <input class="form-control form-control-sm" id="lp-focus" name="focus" maxlength="500" placeholder="e.g. students struggle with fractions; include a group game">
      </div>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button" data-lp-draft>
      <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span> <?= icon('sparkles') ?> Draft with AI
    </button>
    <p class="small mt-1 mb-2 text-body-secondary" data-lp-note role="status">The AI uses this topic's materials and the course level. Check every fact and timing before you teach; nothing is saved until you press Save.</p>
    <label class="form-label small" for="lp-plan">Plan (use "## " for headings and "- " for bullet points)</label>
    <textarea class="form-control font-monospace small" id="lp-plan" name="plan" rows="14" maxlength="<?= LessonPlan::MAX_LEN ?>"><?= e($_SESSION['old']['plan'] ?? $plan['body'] ?? '') ?></textarea>
    <?= err($errors, 'plan') ?>
    <div class="d-flex flex-wrap gap-2 mt-2">
      <button class="btn btn-primary" type="submit">Save plan</button>
      <?php if ($plan): ?><span class="small text-body-secondary align-self-center">To delete the plan, empty the box and save.</span><?php endif; ?>
    </div>
  </form>
</div></section>
<script src="<?= asset('js/lesson-plan.js') ?>" defer></script>
