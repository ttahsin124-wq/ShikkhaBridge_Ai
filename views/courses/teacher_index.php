<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h3 mb-0"><?= e($title) ?></h1>
    <p class="text-body-secondary mb-0">Each course belongs to a department, and its subjects open that department's learning space.</p>
  </div>
  <a class="btn btn-primary" href="<?= url('/teacher/courses/create') ?>"><?= icon('plus') ?> New course</a>
</div>

<form class="row g-2 mb-4" method="get" action="<?= url('/teacher/courses') ?>">
  <div class="col-md-10"><input class="form-control" type="search" name="q" placeholder="Search by course title or code" value="<?= e($q) ?>" aria-label="Search courses"></div>
  <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Search</button></div>
</form>

<div id="delete-alert"></div>

<?php if (!$courses): ?>
  <div class="xp-empty">
    <div class="icon-3d tone-indigo mb-3"><?= icon('layers') ?></div>
    <h2 class="h5"><?= $q !== '' ? 'No courses match that search.' : 'No courses yet' ?></h2>
    <p class="text-body-secondary">Create a course, pick its department (CSE, Medical, Business, ...), then add subjects and topics.</p>
    <a class="btn btn-primary" href="<?= url('/teacher/courses/create') ?>">Create your first course</a>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($courses as $c): $tpl = ExploreTemplates::get($c['template']); ?>
      <div class="col-md-6 col-xl-4" data-row>
        <article class="card xp-course-card h-100" style="<?= accent_style($c['accent']) ?>">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <span class="xp-chip"><?= e($c['discipline_short'] ?: $c['discipline_name']) ?></span>
              <?php if (!(int)$c['is_published']): ?><span class="badge text-bg-secondary">Draft</span><?php endif; ?>
            </div>
            <h2 class="h5 mb-1"><a class="stretched-link text-reset text-decoration-none" href="<?= url('/teacher/courses/' . (int)$c['id']) ?>"><?= e($c['title']) ?></a></h2>
            <div class="small text-body-secondary mb-2"><?= e($c['code'] ?: $c['discipline_name']) ?><?= Auth::hasRole('admin') ? ' · ' . e($c['teacher_name']) : '' ?></div>
            <p class="small text-body-secondary flex-grow-1 mb-3"><?= e(excerpt($c['description'], 120)) ?></p>
            <div class="d-flex gap-3 small">
              <span><?= icon('layers') ?> <?= (int)$c['subject_count'] ?> subject<?= (int)$c['subject_count'] === 1 ? '' : 's' ?></span>
              <span><?= icon('users') ?> <?= (int)$c['student_count'] ?> student<?= (int)$c['student_count'] === 1 ? '' : 's' ?></span>
            </div>
            <div class="small mt-2 text-body-secondary"><?= icon('sparkles') ?> <?= e($tpl['label']) ?></div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
