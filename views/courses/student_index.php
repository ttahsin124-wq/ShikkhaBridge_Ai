<div class="xp-student-hero glass mb-4">
  <div>
    <h1 class="h3 mb-1">My courses</h1>
    <p class="text-body-secondary mb-0">Every course opens a learning space built for its department.</p>
  </div>
  <form class="xp-join" method="post" action="<?= url('/student/courses/join') ?>">
    <?= Csrf::field() ?>
    <label class="form-label mb-1" for="join_code">Have a join code from your teacher?</label>
    <div class="d-flex gap-2">
      <input class="form-control text-uppercase xp-code-input" id="join_code" name="join_code" required maxlength="8" placeholder="e.g. K7P2QX9M" autocomplete="off">
      <button class="btn btn-primary" type="submit">Join</button>
    </div>
  </form>
</div>

<?php if (!$courses): ?>
  <div class="xp-empty">
    <div class="icon-3d tone-indigo mb-3"><?= icon('cap') ?></div>
    <h2 class="h5">You have not joined a course yet</h2>
    <p class="text-body-secondary mb-0">Ask your teacher for the course join code and enter it above.</p>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($courses as $c): $tpl = ExploreTemplates::get($c['template']);
      $pct = (int)$c['topic_total'] ? (int)round($c['topic_done'] / $c['topic_total'] * 100) : 0; ?>
      <div class="col-md-6 col-xl-4">
        <article class="card xp-course-card h-100" style="<?= accent_style($c['accent']) ?>">
          <div class="card-body d-flex flex-column">
            <span class="xp-chip align-self-start mb-2"><?= e($c['discipline_short'] ?: $c['discipline_name']) ?></span>
            <h2 class="h5 mb-1"><a class="stretched-link text-reset text-decoration-none" href="<?= url('/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a></h2>
            <div class="small text-body-secondary mb-2"><?= e($c['teacher_name']) ?><?= $c['code'] ? ' · ' . e($c['code']) : '' ?></div>
            <p class="small text-body-secondary flex-grow-1"><?= e(excerpt($c['description'], 110)) ?></p>
            <div class="d-flex justify-content-between small mb-1"><span><?= e($tpl['label']) ?></span><span><?= $pct ?>%</span></div>
            <div class="progress" role="progressbar" aria-label="Course progress" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar xp-bar" style="width: <?= $pct ?>%"></div>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
