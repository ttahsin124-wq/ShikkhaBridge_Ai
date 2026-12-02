<?php
/**
 * AI question studio: generate drafts -> review/edit -> save the ones you keep. Driven by ai-questions.js.
 * Expects $studio = [
 *   'mode' => 'topic' | 'bank',
 *   'generate' => url, 'save' => url,
 *   'materials' => int (topic mode: how many materials the AI will read),
 *   'topics' => catalog topics, 'resources' => library resources (bank mode),
 * ]
 */
$bank = $studio['mode'] === 'bank';
$lang = Auth::user()['language_pref'] ?? 'en';
$sid = 'aiq-' . $studio['mode'];
?>
<section class="aiq" data-aiq data-mode="<?= e($studio['mode']) ?>" data-generate-url="<?= e($studio['generate']) ?>" data-save-url="<?= e($studio['save']) ?>" aria-labelledby="<?= $sid ?>-h">
  <div class="aiq-head">
    <span class="quick-ic"><?= icon('sparkles') ?></span>
    <div>
      <h2 class="h5 mb-0" id="<?= $sid ?>-h">Generate questions with AI</h2>
      <p class="small text-body-secondary mb-0">
        <?php if ($bank): ?>
          The AI writes multiple-choice drafts from your notes or a library resource. You review and edit them; only the ones you keep are added to the question bank.
        <?php else: ?>
          The AI reads this topic's <?= (int)$studio['materials'] ?> material<?= (int)$studio['materials'] === 1 ? '' : 's' ?> and writes multiple-choice drafts. You review and edit them; only the ones you keep are saved.
        <?php endif; ?>
      </p>
    </div>
  </div>

  <form class="aiq-form" data-aiq-form novalidate>
    <?php if ($bank): ?>
      <div class="row g-2 mb-2">
        <div class="col-md-6">
          <label class="form-label" for="<?= $sid ?>-topic">Save to topic</label>
          <select class="form-select" id="<?= $sid ?>-topic" name="topic_id" required>
            <option value="">Choose a topic</option>
            <?php foreach ($studio['topics'] as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['subject_name']) ?>: <?= e($t['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="<?= $sid ?>-res">Use a library resource (optional)</label>
          <select class="form-select" id="<?= $sid ?>-res" name="resource_id">
            <option value="0">None</option>
            <?php foreach ($studio['resources'] as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['title']) ?> (<?= e($r['subject_name']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="<?= $sid ?>-notes">Your notes (optional)</label>
          <textarea class="form-control" id="<?= $sid ?>-notes" name="notes" rows="3" maxlength="12000" placeholder="Paste lecture notes or a textbook section. Without notes or a resource, the AI uses general knowledge of the topic."></textarea>
        </div>
      </div>
    <?php endif; ?>
    <div class="aiq-options">
      <div>
        <label class="form-label" for="<?= $sid ?>-count">Questions</label>
        <select class="form-select" id="<?= $sid ?>-count" name="count"><?php foreach ([3, 5, 8, 10] as $n): ?><option <?= $n === 5 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
      </div>
      <div>
        <label class="form-label" for="<?= $sid ?>-diff">Difficulty</label>
        <select class="form-select" id="<?= $sid ?>-diff" name="difficulty">
          <option value="mixed">Mixed</option><option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option>
        </select>
      </div>
      <div>
        <label class="form-label" for="<?= $sid ?>-lang">Language</label>
        <select class="form-select" id="<?= $sid ?>-lang" name="lang">
          <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>English</option><option value="bn" <?= $lang === 'bn' ? 'selected' : '' ?>>বাংলা (Bangla)</option>
        </select>
      </div>
      <div class="aiq-focus">
        <label class="form-label" for="<?= $sid ?>-focus">Focus on (optional)</label>
        <input class="form-control" id="<?= $sid ?>-focus" name="focus" maxlength="500" placeholder="<?= $bank ? 'e.g. definitions and units' : 'e.g. tracing the code, common mistakes' ?>">
      </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
      <button class="btn btn-primary" type="submit" data-aiq-generate>
        <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
        <span class="btn-label"><?= icon('sparkles') ?> Generate drafts</span>
      </button>
      <span class="small text-body-secondary" data-aiq-status aria-live="polite">Usually ready in under 10 seconds.</span>
    </div>
  </form>

  <div class="aiq-review" data-aiq-review hidden>
    <div class="aiq-review-head">
      <div>
        <h3 class="h6 mb-0">Review the drafts</h3>
        <p class="small text-body-secondary mb-0">Edit anything, pick the correct answer, and untick questions you don't want. Nothing is saved until you press Save.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-ghost" type="button" data-aiq-all>Select all</button>
        <button class="btn btn-sm btn-ghost" type="button" data-aiq-none>Select none</button>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-aiq-blank><?= icon('plus') ?> Write one myself</button>
      </div>
    </div>
    <div class="aiq-demo alert alert-warning small" data-aiq-demo hidden>Demo mode: no Gemini API key is configured, so these are placeholder drafts. Add a key in config/config.local.php for real questions.</div>
    <ol class="aiq-drafts list-unstyled" data-aiq-drafts></ol>
    <div class="aiq-savebar">
      <span class="small" data-aiq-selected>0 selected</span>
      <div class="d-flex gap-2">
        <button class="btn btn-ghost" type="button" data-aiq-discard>Discard drafts</button>
        <button class="btn btn-primary" type="button" data-aiq-save>
          <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
          <span class="btn-label">Save selected</span>
        </button>
      </div>
    </div>
  </div>

  <template data-aiq-template>
    <li class="aiq-draft">
      <div class="aiq-draft-top">
        <label class="aiq-keep"><input class="form-check-input" type="checkbox" data-f="keep" checked> <span>Keep</span></label>
        <span class="aiq-num"></span>
        <span class="aiq-badge"></span>
        <button class="btn btn-sm btn-ghost ms-auto" type="button" data-aiq-remove aria-label="Remove this draft"><?= icon('trash') ?></button>
      </div>
      <label class="visually-hidden">Question</label>
      <textarea class="form-control aiq-q" data-f="question_text" rows="2" maxlength="500" placeholder="Question"></textarea>
      <div class="aiq-opts" role="radiogroup" aria-label="Options; choose the correct one">
        <?php foreach (['A', 'B', 'C', 'D'] as $L): ?>
          <label class="aiq-opt">
            <input class="form-check-input" type="radio" value="<?= $L ?>" data-f="correct_option" aria-label="Option <?= $L ?> is correct">
            <span class="aiq-letter"><?= $L ?></span>
            <input class="form-control form-control-sm" data-f="option_<?= strtolower($L) ?>" maxlength="255" placeholder="Option <?= $L ?>" aria-label="Option <?= $L ?>">
          </label>
        <?php endforeach; ?>
      </div>
      <input class="form-control form-control-sm aiq-exp" data-f="explanation" maxlength="500" placeholder="Explanation shown after answering (optional)" aria-label="Explanation">
      <div class="aiq-error small" data-aiq-error hidden></div>
    </li>
  </template>
</section>
<script src="<?= asset('js/ai-questions.js') ?>" defer></script>
