<?php
/** Admin: academic departments/categories and which exploration template each one opens. */
class DisciplineController extends Controller
{
    public function index(): void
    {
        $this->requireRole('admin');
        $editId = (int)($_GET['edit'] ?? 0);
        $this->view('admin/disciplines', [
            'title' => 'Disciplines',
            'items' => Discipline::all(),
            'editing' => $editId ? Discipline::find($editId) : null,
            'templates' => ExploreTemplates::options(),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function store(): void
    {
        $this->requireRole('admin');
        $this->save(null);
    }

    public function update(int $id): void
    {
        $this->requireRole('admin');
        Discipline::find($id) ?? $this->abort(404);
        $this->save($id);
    }

    private function save(?int $id): never
    {
        $d = $_POST;
        $v = new Validator($d);
        $v->required('name', 'Name')->max('name', 120, 'Name')->max('short_name', 20, 'Short name')
          ->max('description', 300, 'Description')->in('template', ExploreTemplates::keys(), 'Interface template');
        $errors = $v->errors;
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string)($d['accent'] ?? ''))) $errors['accent'] = 'Pick an accent colour.';
        $dupe = Database::value('SELECT id FROM disciplines WHERE name = ? AND id <> ?', [trim($d['name'] ?? ''), (int)$id]);
        if ($dupe) $errors['name'] = 'A discipline with this name already exists.';
        if ($errors) $this->withErrors($errors, $d, '/admin/disciplines' . ($id ? "?edit=$id" : ''));
        Discipline::save($id, $d);
        flash('success', $id ? 'Discipline updated.' : 'Discipline added. Teachers can now pick it when creating a course.');
        $this->redirect('/admin/disciplines');
    }

    public function delete(int $id): void
    {
        $this->requireRole('admin');
        if (!Discipline::delete($id)) {
            $msg = 'Courses still use this discipline. Deactivate it instead.';
            if ($this->isAjax()) $this->json(['ok' => false, 'message' => $msg], 409);
            flash('danger', $msg);
        } elseif ($this->isAjax()) {
            $this->json(['ok' => true, 'message' => 'Discipline deleted.']);
        }
        $this->redirect('/admin/disciplines');
    }
}
