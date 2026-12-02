<?php
/**
 * Courses: teacher management (/teacher/courses...), student enrollment (/student/courses...)
 * and the course page shared by both (/courses/{id}). Topics and materials: CourseContentController.
 */
class CourseController extends Controller
{
    /** Load a course the current user may manage, or stop with 404/403. */
    private function managed(int $id): array
    {
        $this->requirePortal('teacher');
        $c = Course::find($id) ?? $this->abort(404, 'Course not found.');
        if (!Course::canManage($c)) $this->abort(403, 'Only the course teacher or an admin can change this course.');
        return $c;
    }

    // ================= Teacher =================
    public function index(): void
    {
        $this->requirePortal('teacher');
        $q = trim($_GET['q'] ?? '');
        $this->view('courses/teacher_index', [
            'title' => Auth::hasRole('admin') ? 'All courses' : 'My courses',
            'courses' => Course::forTeacher(Auth::hasRole('admin') ? null : Auth::id(), $q),
            'q' => $q,
            'useExplore' => true,
        ]);
    }

    public function create(): void
    {
        $this->requirePortal('teacher');
        $this->view('courses/form', ['title' => 'New course', 'c' => null, 'disciplines' => Discipline::all(true), 'errors' => $this->errors()]);
    }

    public function store(): void
    {
        $this->requirePortal('teacher');
        $errors = $this->validate($_POST);
        if ($errors) $this->withErrors($errors, $_POST, '/teacher/courses/create');
        $id = Course::create(Auth::id(), $_POST);
        flash('success', 'Course created. Add your first subject below, then share the join code with your students.');
        $this->redirect("/teacher/courses/$id");
    }

    /** Course management: subjects, enrollment, join code. */
    public function manage(int $id): void
    {
        $c = $this->managed($id);
        $this->view('courses/manage', [
            'title' => $c['title'],
            'c' => $c,
            'tpl' => ExploreTemplates::get($c['template']),
            'subjects' => Explore::subjects($id, true),
            'students' => Course::students($id),
            'counts' => Course::contentCounts($id),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function edit(int $id): void
    {
        $c = $this->managed($id);
        $this->view('courses/form', ['title' => 'Edit course', 'c' => $c, 'disciplines' => Discipline::all(), 'errors' => $this->errors()]);
    }

    public function update(int $id): void
    {
        $this->managed($id);
        $errors = $this->validate($_POST);
        if ($errors) $this->withErrors($errors, $_POST, "/teacher/courses/$id/edit");
        Course::update($id, $_POST);
        flash('success', 'Course updated.');
        $this->redirect("/teacher/courses/$id");
    }

    public function delete(int $id): void
    {
        $this->managed($id);
        Course::delete($id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Course deleted.']);
        flash('success', 'Course deleted.');
        $this->redirect('/teacher/courses');
    }

    public function newCode(int $id): void
    {
        $this->managed($id);
        Course::regenerateJoinCode($id);
        flash('success', 'New join code created. The old code no longer works.');
        $this->redirect("/teacher/courses/$id#students");
    }

    public function addStudent(int $id): void
    {
        $this->managed($id);
        $email = trim($_POST['email'] ?? '');
        $u = $email !== '' ? User::findByEmail($email) : null;
        if (!$u || $u['role'] !== 'student') {
            flash('danger', 'No student account uses that email address.');
        } elseif (Course::enroll($id, (int)$u['id'])) {
            flash('success', $u['name'] . ' was added to the course.');
        } else {
            flash('info', e($u['name']) . ' is already enrolled.');
        }
        $this->redirect("/teacher/courses/$id#students");
    }

    public function removeStudent(int $id, int $uid): void
    {
        $this->managed($id);
        Course::unenroll($id, $uid);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Student removed from the course.']);
        $this->redirect("/teacher/courses/$id#students");
    }

    // ---- subjects inside a course ----
    public function storeSubject(int $id): void
    {
        $this->managed($id);
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        if ($title === '' || mb_strlen($title) > 150 || mb_strlen($summary) > 500) {
            $this->withErrors(['subject_title' => 'Subject name is required (max 150 characters, summary max 500).'], $_POST, "/teacher/courses/$id");
        }
        $sid = Explore::createSubject($id, $title, $summary, !empty($_POST['is_published']));
        flash('success', 'Subject added. Now organise it into topics.');
        $this->redirect("/teacher/subjects/$sid");
    }

    private function validate(array $d): array
    {
        $v = new Validator($d);
        $v->required('title', 'Course title')->max('title', 150, 'Course title')->max('code', 30, 'Course code')
          ->max('description', 1000, 'Description');
        $errors = $v->errors;
        $disc = Discipline::find((int)($d['discipline_id'] ?? 0));
        if (!$disc) $errors['discipline_id'] = 'Please choose a department.';
        return $errors;
    }

    // ================= Student =================
    public function studentIndex(): void
    {
        $this->requirePortal('student');
        $this->view('courses/student_index', [
            'title' => 'My courses',
            'courses' => Course::forStudent(Auth::id()),
            'useExplore' => true,
        ]);
    }

    public function join(): void
    {
        $this->requireRole('student');
        $c = Course::findByJoinCode((string)($_POST['join_code'] ?? ''));
        if (!$c || !(int)$c['is_published']) {
            flash('danger', 'That join code did not match an open course. Check it with your teacher.');
            $this->redirect('/student/courses');
        }
        flash('success', Course::enroll((int)$c['id'], Auth::id()) ? 'You joined ' . $c['title'] . '.' : 'You are already in this course.');
        $this->redirect('/courses/' . (int)$c['id']);
    }

    public function leave(int $id): void
    {
        $this->requireRole('student');
        Course::unenroll($id, Auth::id());
        flash('success', 'You left the course. Your progress is kept if you join again.');
        $this->redirect('/student/courses');
    }

    // ================= Shared course page =================
    public function show(int $id): void
    {
        $this->requireLogin();
        $c = Course::find($id) ?? $this->abort(404);
        if (!Course::canView($c)) $this->abort(403, 'Join this course with its code to see it.');
        $canManage = Course::canManage($c);
        $this->view('courses/show', [
            'title' => $c['title'],
            'c' => $c,
            'tpl' => ExploreTemplates::get($c['template']),
            'subjects' => Explore::subjects($id, $canManage, Auth::id()),
            'canManage' => $canManage,
            'useExplore' => true,
        ]);
    }
}
