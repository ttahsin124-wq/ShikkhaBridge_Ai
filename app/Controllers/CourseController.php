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
        $this->view('courses/form', ['title' => 'New course', 'c' => null, 'disciplines' => Discipline::all(true), 'errors' => $this->errors(), 'useExplore' => true]);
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
            'toGrade' => Assignment::toGradeCount($id),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function edit(int $id): void
    {
        $c = $this->managed($id);
        $this->view('courses/form', ['title' => 'Edit course', 'c' => $c, 'disciplines' => Discipline::all(), 'errors' => $this->errors(), 'useExplore' => true]);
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
        if (($d['level'] ?? '') !== '' && !isset(Course::LEVELS[$d['level']])) $errors['level'] = 'Please choose a level from the list.';
        if (($d['stream'] ?? '') !== '' && !isset(Course::STREAMS[$d['stream']])) $errors['stream'] = 'Please choose a group from the list.';
        return $errors;
    }

    // ---- class progress ----
    public function insights(int $id): void
    {
        $c = $this->managed($id);
        $this->view('courses/insights', [
            'title' => 'Class progress · ' . $c['title'],
            'c' => $c,
            'tpl' => ExploreTemplates::get($c['template']),
            'in' => Insights::forCourse($id),
            'followups' => Followup::openByStudent($id),
            'levels' => Level::groups($id),
            'followupResults' => Followup::results($id),
            'useExplore' => true,
        ]);
    }

    /** The teacher records what they did for a flagged student; the reasons are taken from today's flags, not the form. */
    public function logFollowup(int $id): void
    {
        $this->managed($id);
        $studentId = (int)($_POST['user_id'] ?? 0);
        $reasons = '';
        foreach (Insights::forCourse($id)['flagged'] as $s) {
            if ((int)$s['id'] === $studentId) $reasons = implode('; ', array_column($s['flags'], 0));
        }
        $ok = Followup::log($id, $studentId, (int)Auth::id(), (string)($_POST['action'] ?? ''), trim((string)($_POST['note'] ?? '')), $reasons);
        flash($ok ? 'success' : 'danger', $ok
            ? 'Follow-up saved. In ' . Followup::CHECK_DAYS . ' days this page will ask you to check whether it helped.'
            : 'Could not save the follow-up. Choose what you did for a student of this course.');
        $this->redirect("/teacher/courses/$id/insights#att-h");
    }

    /** Two weeks later: close the follow-up; it counts as "improved" if the student is no longer flagged. */
    public function closeFollowup(int $id, int $followupId): void
    {
        $this->managed($id);
        $open = array_column(Followup::openByStudent($id), null, 'id');
        $f = $open[$followupId] ?? null;
        $still = $f && in_array((int)$f['user_id'], array_map('intval', array_column(Insights::forCourse($id)['flagged'], 'id')), true);
        if ($f && Followup::close($followupId, $id, $still)) {
            flash('success', $still ? 'Closed. The student still needs help, so you may want to try another step.' : 'Closed. The student is no longer on the list.');
        }
        $this->redirect("/teacher/courses/$id/insights#att-h");
    }

    /** One row per student, ready for a spreadsheet. */
    public function insightsCsv(int $id): void
    {
        $c = $this->managed($id);
        $in = Insights::forCourse($id);
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $c['code'] ?: $c['title']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="class-progress-' . trim($name, '-') . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel shows Bangla names correctly
        fputcsv($out, ['Student', 'Email', 'Enrolled', 'Last active', 'Days inactive', 'Topics done', 'Topics total', 'Completion %', 'Check average %', 'Topics checked', 'Needs attention']);
        foreach ($in['students'] as $s) {
            fputcsv($out, [
                self::csvSafe($s['name']), self::csvSafe($s['email']), substr($s['enrolled_at'], 0, 10),
                $s['last_active'] ? date('Y-m-d H:i', $s['last_active']) : 'never',
                $s['idle_days'] ?? '', $s['done'], $in['kpi']['topics'], $s['completion'],
                $s['avg_score'] ?? '', $s['checks'], self::csvSafe(implode('; ', array_column($s['flags'], 0))),
            ]);
        }
        fclose($out);
        exit;
    }

    /** Stops spreadsheet formula injection: a cell starting with = + - @ is kept as text. */
    private static function csvSafe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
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
    /** Enrolled student: short placement check that finds where to start. */
    private function placementCourse(int $id): array
    {
        $this->requirePortal('student');
        $c = Course::find($id) ?? $this->abort(404);
        if (!Course::canView($c) || Course::canManage($c)) $this->abort(403, 'Join this course with its code first.');
        return $c;
    }

    public function placement(int $id): void
    {
        $c = $this->placementCourse($id);
        $this->view('courses/placement', ['title' => 'Find your level · ' . $c['title'], 'c' => $c, 'questions' => Level::placementQuestions($id), 'result' => null, 'useExplore' => true]);
    }

    public function placementSubmit(int $id): void
    {
        $c = $this->placementCourse($id);
        $answers = $_POST['answers'] ?? [];
        Level::recordPlacement(Auth::id(), $id, is_array($answers) ? $answers : []);
        $this->view('courses/placement', ['title' => 'Your level · ' . $c['title'], 'c' => $c, 'questions' => [], 'result' => Level::forStudent($id, Auth::id()), 'useExplore' => true]);
    }

    public function show(int $id): void
    {
        $this->requireLogin();
        $c = Course::find($id) ?? $this->abort(404);
        if (!Course::canView($c)) $this->abort(403, 'Join this course with its code to see it.');
        $canManage = Course::canManage($c);
        if (!$canManage) Insights::touch(Auth::id(), $id);
        $this->view('courses/show', [
            'title' => $c['title'],
            'c' => $c,
            'tpl' => ExploreTemplates::get($c['template']),
            'subjects' => Explore::subjects($id, $canManage, Auth::id()),
            'assignments' => Assignment::forCourse($id, $canManage, Auth::id()),
            'level' => $canManage ? null : Level::forStudent($id, Auth::id()),
            'canManage' => $canManage,
            'useExplore' => true,
        ]);
    }
}
