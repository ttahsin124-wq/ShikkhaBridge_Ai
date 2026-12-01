<?php
$d = $editing;
$old = $_SESSION['old'] ?? [];
$v = fn($k, $def = '') => e($old[$k] ?? $d[$k] ?? $def);
$tplSel = $old['template'] ?? $d['template'] ?? 'general';
$active = $old ? !empty($old['is_active']) : ($d === null || (int)$d['is_active']);
?>
<div class="mb-3">
  <h1 class="h3 mb-0">Disciplines</h1>
  <p class="text-body-secondary mb-0">Academic departments teachers choose when creating a course. The interface template decides which learning space their subjects open in.</p>
</div>

<div id="delete-alert"></div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Discipline</th><th>Interface</th><th class="text-end">Courses</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr data-row>
            <td>
              <span class="xp-swatch" style="background: <?= e($it['accent']) ?>"></span>
              <strong><?= e($it['name']) ?></strong> <?php if ($it['short_name']): ?><span class="text-body-secondary small">(<?= e($it['short_name']) ?>)</span><?php endif; ?>
              <?php if (!(int)$it['is_active']): ?><span class="badge text-bg-secondary ms-1">Inactive</span><?php endif; ?>
            </td>
            <td class="small"><?= e(ExploreTemplates::get($it['template'])['label']) ?></td>
            <td class="text-end"><?= (int)$it['course_count'] ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/disciplines?edit=' . (int)$it['id']) ?>">Edit</a>
              <?php if (!(int)$it['course_count']): ?>
                <button class="btn btn-sm btn-ghost text-danger" type="button" aria-label="Delete <?= e($it['name']) ?>"
                        data-delete-url="<?= url('/admin/disciplines/' . (int)$it['id'] . '/delete') ?>" data-confirm="Delete this discipline?"><?= icon('trash') ?></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card"><div class="card-body">
      <h2 class="h5"><?= $d ? 'Edit ' . e($d['name']) : 'Add a discipline' ?></h2>
      <form method="post" action="<?= url($d ? '/admin/disciplines/' . (int)$d['id'] . '/update' : '/admin/disciplines') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <div class="row g-2">
          <div class="col-8">
            <label class="form-label" for="name">Name</label>
            <input class="form-control" id="name" name="name" required maxlength="120" value="<?= $v('name') ?>" placeholder="e.g. Civil Engineering">
            <?= err($errors, 'name') ?>
          </div>
          <div class="col-4">
            <label class="form-label" for="short_name">Short</label>
            <input class="form-control" id="short_name" name="short_name" maxlength="20" value="<?= $v('short_name') ?>" placeholder="CE">
          </div>
          <div class="col-12">
            <label class="form-label" for="template">Interface template</label>
            <select class="form-select" id="template" name="template">
              <?php foreach ($templates as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $tplSel === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?= err($errors, 'template') ?>
          </div>
          <div class="col-4">
            <label class="form-label" for="accent">Accent</label>
            <input class="form-control form-control-color w-100" type="color" id="accent" name="accent" value="<?= $v('accent', '#4a6fb5') ?>">
            <?= err($errors, 'accent') ?>
          </div>
          <div class="col-8">
            <label class="form-label" for="sort_order">Order</label>
            <input class="form-control" type="number" id="sort_order" name="sort_order" value="<?= $v('sort_order', 0) ?>">
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <input class="form-control" id="description" name="description" maxlength="300" value="<?= $v('description') ?>">
          </div>
          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
              <label class="form-check-label" for="is_active">Available for new courses</label>
            </div>
          </div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary" type="submit"><?= $d ? 'Save' : 'Add discipline' ?></button>
          <?php if ($d): ?><a class="btn btn-outline-secondary" href="<?= url('/admin/disciplines') ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div></div>
  </div>
</div>
