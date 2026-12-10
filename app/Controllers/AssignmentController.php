<?php
/**
 * Assignments: teachers create and grade (/teacher/...), students view and submit (/assignments/{id}),
 * and files are downloaded through /submissions/{id}/file with a permission check on every request.
 */
class AssignmentController extends Controller
{
    private const MAX_INSTRUCTIONS = 20000;
    private const MAX_ANSWER = 20000;
    private const MAX_FEEDBACK = 5000;

    // ---------------- guards ----------------

    private function courseManaged(int $courseId): array
    {
        $this->requirePortal('teacher');
        $c = Course::find($courseId) ?? $this->abort(404, 'Course not found.');
        if (!Course::canManage($c)) $this->abort(403, 'Only the course teacher or an admin can change this course.');
        return $c;
    }

    /** @return array{0: array, 1: array} assignment, course */
    private function assignmentManaged(int $id): array
    {
        $this->requirePortal('teacher');
        $a = Assignment::find($id) ?? $this->abort(404, 'Assignment not found.');
        $c = Course::find((int)$a['course_id']);
        if (!$c || !Course::canManage($c)) $this->abort(403, 'Only the course teacher or an admin can do this.');
        return [$a, $c];
    }

    /** @return array{0: array, 1: array, 2: array} submission, assignment, course */
    private function submissionManaged(int $id): array
    {
        $this->requirePortal('teacher');
        $s = Assignment::submission($id) ?? $this->abort(404, 'Submission not found.');
        [$a, $c] = $this->assignmentManaged((int)$s['assignment_id']);
        return [$s, $a, $c];
    }

    /** Course members (students enrolled in a published course, or its managers) may see published assignments. */
    private function assignmentForMember(int $id): array
    {
        $this->requireLogin();
        $a = Assignment::find($id) ?? $this->abort(404);
        $c = Course::find((int)$a['course_id']) ?? $this->abort(404);
        if (!Course::canView($c)) $this->abort(403, 'Join this course with its code to see its assignments.');
        $manage = Course::canManage($c);
        if (!$manage && !(int)$a['is_published']) $this->abort(404);
        return [$a, $c, $manage];
    }

    // ---------------- teacher: list, create, edit ----------------

    public function index(int $courseId): void
    {
        $c = $this->courseManaged($courseId);
        $this->view('assignments/teacher_index', [
            'title' => 'Assignments · ' . $c['title'],
            'c' => $c,
            'items' => Assignment::forCourse($courseId, true),
            'students' => (int)$c['student_count'],
            'a' => null,
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function store(int $courseId): void
    {
        $this->courseManaged($courseId);
        [$d, $rubric, $errors] = $this->validated($_POST);
        if ($errors) $this->withErrors($errors, $_POST, "/teacher/courses/$courseId/assignments#new");
        Assignment::save(null, $courseId, Auth::id(), $d, $rubric);
        flash('success', 'Assignment created.' . ($d['is_published'] ? ' Enrolled students can see it now.' : ' It is hidden until you make it visible.'));
        $this->redirect("/teacher/courses/$courseId/assignments");
    }

    public function edit(int $id): void
    {
        [$a, $c] = $this->assignmentManaged($id);
        $this->view('assignments/form', ['title' => 'Edit assignment', 'a' => $a, 'c' => $c, 'errors' => $this->errors(), 'useExplore' => true]);
    }

    public function update(int $id): void
    {
        [$a] = $this->assignmentManaged($id);
        [$d, $rubric, $errors] = $this->validated($_POST);
        if ($errors) $this->withErrors($errors, $_POST, "/teacher/assignments/$id/edit");
        Assignment::save($id, (int)$a['course_id'], Auth::id(), $d, $rubric);
        flash('success', 'Assignment saved.');
        $this->redirect("/teacher/assignments/$id");
    }

    public function delete(int $id): void
    {
        [$a] = $this->assignmentManaged($id);
        Assignment::delete($id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Assignment and its submissions deleted.']);
        flash('success', 'Assignment deleted.');
        $this->redirectBack('/teacher/courses/' . (int)$a['course_id'] . '/assignments');
    }

    public function toggle(int $id): void
    {
        [$a] = $this->assignmentManaged($id);
        // publish=1 (drafts inbox) never hides an assignment that a stale page still shows as a draft
        $on = !empty($_POST['publish']) && (int)$a['is_published'] ? true : Assignment::toggle($id);
        if ($this->isAjax()) $this->json(['ok' => true, 'published' => $on, 'message' => $on ? 'Visible to students.' : 'Hidden from students.']);
        flash('success', $on ? 'Assignment published. Students can see it now.' : 'Assignment hidden from students.');
        $this->redirectBack('/teacher/courses/' . (int)$a['course_id'] . '/assignments');
    }

    /** @return array{0: array, 1: array, 2: array} cleaned data, rubric rows, errors (also used by the MCP create_assignment tool) */
    public static function validated(array $in): array
    {
        $v = new Validator($in);
        $v->required('title', 'Title')->max('title', 200, 'Title')
          ->required('instructions', 'Instructions')->max('instructions', self::MAX_INSTRUCTIONS, 'Instructions');
        $errors = $v->errors;
        $points = filter_var($in['max_points'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        if ($points === false) $errors['max_points'] = 'Points must be a whole number from 1 to 1000.';

        $due = null;
        $rawDue = trim((string)($in['due_at'] ?? ''));
        if ($rawDue !== '') {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $rawDue) ?: DateTime::createFromFormat('Y-m-d H:i:s', $rawDue);
            if (!$dt) $errors['due_at'] = 'Choose a valid due date and time.';
            else $due = $dt->format('Y-m-d H:i:s');
        }

        $rubric = [];
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($in['rubric'] ?? ''))), 'strlen'));
        if (count($lines) > Assignment::MAX_RUBRIC_ROWS) {
            $errors['rubric'] = 'Use at most ' . Assignment::MAX_RUBRIC_ROWS . ' rubric rows.';
        } else {
            foreach ($lines as $n => $line) {
                if (!preg_match('/^(.{1,100}?)\s*\|\s*(\d{1,4})$/u', $line, $m) || (int)$m[2] < 1) {
                    $errors['rubric'] = 'Rubric row ' . ($n + 1) . ' must look like "Correctness | 10".';
                    break;
                }
                $rubric[] = ['label' => trim($m[1]), 'points' => (int)$m[2]];
            }
        }
        if ($rubric && $points !== false && !isset($errors['rubric'])) {
            $sum = array_sum(array_column($rubric, 'points'));
            if ($sum !== $points) $errors['rubric'] = "Rubric points add up to $sum but the assignment is worth $points.";
        }
        $d = [
            'title' => trim((string)($in['title'] ?? '')), 'instructions' => trim((string)($in['instructions'] ?? '')),
            'due_at' => $due, 'max_points' => (int)$points,
            'allow_late' => !empty($in['allow_late']), 'allow_file' => !empty($in['allow_file']), 'is_published' => !empty($in['is_published']),
            'allow_resubmit' => !empty($in['allow_resubmit']),
        ];
        return [$d, $rubric, $errors];
    }

    // ---------------- teacher: submissions and grading ----------------

    public function submissions(int $id): void
    {
        [$a, $c] = $this->assignmentManaged($id);
        $this->view('assignments/submissions', [
            'title' => $a['title'],
            'a' => $a, 'c' => $c,
            'subs' => Assignment::submissions($id),
            'missing' => Assignment::notSubmitted($id, (int)$c['id']),
            'useExplore' => true,
        ]);
    }

    public function gradeForm(int $id): void
    {
        [$s, $a, $c] = $this->submissionManaged($id);
        $ungraded = array_values(array_diff(Assignment::ungradedIds((int)$a['id']), [$id]));
        $this->view('assignments/grade', [
            'title' => 'Grade · ' . $s['student_name'],
            's' => $s, 'a' => $a, 'c' => $c,
            'nextId' => $ungraded[0] ?? null,
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function grade(int $id): void
    {
        [$s, $a] = $this->submissionManaged($id);
        $feedback = trim((string)($_POST['feedback'] ?? ''));
        if (mb_strlen($feedback) > self::MAX_FEEDBACK) {
            $this->withErrors(['feedback' => 'Feedback can be at most ' . self::MAX_FEEDBACK . ' characters.'], $_POST, "/teacher/submissions/$id");
        }
        $scores = [];
        if ($a['rubric']) {
            // with a rubric the total is always the sum of the (clamped) row scores
            $posted = (array)($_POST['rubric_scores'] ?? []);
            foreach ($a['rubric'] as $i => $row) $scores[] = max(0, min((int)$row['points'], (int)($posted[$i] ?? 0)));
            $grade = array_sum($scores);
        } else {
            $grade = filter_var($_POST['grade'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => (int)$a['max_points']]]);
            if ($grade === false) $this->withErrors(['grade' => 'Enter a grade from 0 to ' . (int)$a['max_points'] . '.'], $_POST, "/teacher/submissions/$id");
        }
        Assignment::grade($id, Auth::id(), (int)$grade, $scores, $feedback);
        $next = array_values(array_diff(Assignment::ungradedIds((int)$a['id']), [$id]));
        flash('success', 'Grade saved for ' . $s['student_name'] . ': ' . (int)$grade . ' / ' . (int)$a['max_points'] . '.' . ($next ? ' Here is the next one.' : ' All submissions are graded.'));
        $this->redirect($next ? '/teacher/submissions/' . $next[0] : '/teacher/assignments/' . (int)$a['id']);
    }

    /** Fetch: AI draft of the feedback (and rubric scores). Never saves anything. */
    public function aiFeedback(int $id): void
    {
        [$s, $a] = $this->submissionManaged($id);
        if (!Auth::canUseAi(User::find((int)$s['user_id']))) {
            $this->json(['ok' => false, 'message' => 'AI is off for this student (under 18, no date of birth, or they have not switched AI on), so their work is not sent to the AI. Please write the feedback yourself.'], 403);
        }
        if (!GeminiService::takeQuota()) {
            $this->json(['ok' => false, 'message' => 'You have used many AI requests this hour. Please try again later.'], 429);
        }
        $lang = in_array($_POST['lang'] ?? '', ['en', 'bn'], true) ? $_POST['lang'] : (Auth::user()['language_pref'] ?? 'en');
        @set_time_limit(180);
        session_write_close();   // don't block the teacher's other tabs while we wait for the AI
        try {
            $res = (new FeedbackDrafter())->draft($a, $s, $lang);
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[Assignments] AI feedback: ' . $e->getMessage());
            $busy = in_array($e->getCode(), [429, 500, 502, 503, 504], true);
            $this->json(['ok' => false, 'message' => $busy
                ? "Google's AI service is very busy right now (we already retried). Please try again in a minute."
                : 'The AI could not draft feedback right now. Please try again in a moment.'], 502);
        }
        $this->json(['ok' => true] + $res);
    }

    // ---------------- student ----------------

    public function show(int $id): void
    {
        [$a, $c, $manage] = $this->assignmentForMember($id);
        $this->view('assignments/show', [
            'title' => $a['title'],
            'a' => $a, 'c' => $c, 'manage' => $manage,
            'sub' => $manage ? null : Assignment::submissionFor($id, Auth::id()),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function submit(int $id): void
    {
        $this->requireRole('student');
        [$a, $c] = $this->assignmentForMember($id);
        $back = "/assignments/$id";
        $old = Assignment::submissionFor($id, Auth::id());
        $again = Assignment::canResubmit($a, $old);
        if ($old && $old['grade'] !== null && !$again) {
            flash('danger', 'This assignment is already graded. Ask your teacher if you need to resubmit.');
            $this->redirect($back);
        }
        if (!$again && Assignment::isLate($a) && !(int)$a['allow_late']) {
            flash('danger', 'The deadline has passed and this assignment does not accept late work.');
            $this->redirect($back);
        }
        $body = trim((string)($_POST['body'] ?? ''));
        if (mb_strlen($body) > self::MAX_ANSWER) $this->withErrors(['body' => 'Your answer can be at most ' . self::MAX_ANSWER . ' characters.'], $_POST, $back);
        $file = (int)$a['allow_file'] ? ($_FILES['file'] ?? null) : null;
        try {
            $stored = Assignment::storeFile($file, (int)$c['id']);
        } catch (RuntimeException $e) {
            $this->withErrors(['file' => $e->getMessage()], $_POST, $back);
        }
        if ($body === '' && !$stored && !($old && $old['file_stored'])) {
            $this->withErrors(['body' => 'Write your answer or attach a file.'], $_POST, $back);
        }
        if ($again) Assignment::resubmit($old, $body, $stored);
        else Assignment::submit($a, Auth::id(), $body, $stored);
        // the AI grading agent checks the work right away; the student sees the score on the next page
        $sub = Assignment::submissionFor($id, Auth::id()) + ['course_id' => (int)$c['id']];
        $r = $this->runAutoGrader($a, $sub, Auth::user()['language_pref'] ?? 'en');
        $late = Assignment::isLate($a) && !$again ? ' (late)' : '';
        if ($again) $late = ' your improved work';
        flash('success', $r['status'] === 'graded'
            ? "Submitted{$late} and checked by AI: " . (int)$r['grade'] . ' / ' . (int)$a['max_points'] . ' (provisional). Your teacher will confirm or change it.'
            : "Submitted{$late}. Your teacher will grade it.");
        $this->redirect($back);
    }

    /** The student asks the teacher to re-check a provisional AI score (once per submission). */
    public function requestReview(int $id): void
    {
        $this->requireRole('student');
        $this->assignmentForMember($id);
        $sub = Assignment::submissionFor($id, Auth::id());
        $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500);
        if (!$sub || $sub['graded_source'] !== 'ai' || !Assignment::requestReview((int)$sub['id'], $note)) {
            flash('warning', 'A review can only be requested once, for a score the AI gave.');
        } else {
            flash('success', 'Review requested. Your teacher will check your work and confirm or change the score.');
        }
        $this->redirect("/assignments/$id");
    }

    /** Runs the AI grading agent and stores its result; never throws (a failure just leaves grading to the teacher). */
    private function runAutoGrader(array $a, array $sub, string $lang): array
    {
        $student = User::find((int)$sub['user_id']);
        if (!$student || !Auth::canUseAi($student)) {
            $r = ['status' => 'skipped', 'reason' => 'AI checking is off for this student (under 18, no date of birth, or AI not switched on).'];
        } elseif (!GeminiService::takeQuota(2)) {
            $r = ['status' => 'skipped', 'reason' => 'AI request limit reached for this hour.'];
        } else {
            @set_time_limit(240);
            try {
                $r = (new AutoGrader())->grade($a, $sub, Assignment::filePath($sub), in_array($lang, ['en', 'bn'], true) ? $lang : 'en');
            } catch (Throwable $e) {
                error_log('[Assignments] AI grading: ' . $e->getMessage());
                $r = ['status' => 'failed', 'reason' => in_array($e->getCode(), [429, 500, 502, 503, 504], true) ? 'The AI service was busy.' : 'The AI check could not be completed.'];
            }
        }
        $r += ['grade' => null, 'scores' => [], 'feedback' => '', 'report' => ['criteria' => [], 'flags' => [], 'file_read' => false, 'steps' => []]];
        Assignment::saveAiResult((int)$sub['id'], $r);
        return $r;
    }

    /** Teacher: run the AI check again (e.g. after it failed). Never replaces a grade the teacher saved. */
    public function aiRecheck(int $id): void
    {
        [$s, $a] = $this->submissionManaged($id);
        if ($s['graded_source'] === 'teacher') {
            flash('warning', 'You already graded this submission yourself, so the AI check was not run again.');
            $this->redirect("/teacher/submissions/$id");
        }
        $r = $this->runAutoGrader($a, $s, Auth::user()['language_pref'] ?? 'en');
        flash($r['status'] === 'graded' ? 'success' : 'warning', $r['status'] === 'graded'
            ? 'AI check done: ' . (int)$r['grade'] . ' / ' . (int)$a['max_points'] . '. The student can see this score.'
            : 'The AI could not check it: ' . ($r['reason'] ?? 'unknown reason') . ' Please grade it yourself.');
        $this->redirect("/teacher/submissions/$id");
    }

    // ---------------- files ----------------

    /** Sends a submission's file: only to the student who uploaded it, the course teacher, or an admin. */
    public function download(int $id): void
    {
        $this->requireLogin();
        $s = Assignment::submission($id) ?? $this->abort(404);
        $c = Course::find((int)$s['course_id']) ?? $this->abort(404);
        if ((int)$s['user_id'] !== Auth::id() && !Course::canManage($c)) $this->abort(403, 'You cannot open this file.');
        if (($_GET['v'] ?? '') === '1') {   // the first version of a resubmitted assignment
            $s = ['file_stored' => $s['previous_file_stored'], 'file_name' => $s['previous_file_name'], 'file_mime' => $s['previous_file_mime'], 'course_id' => $s['course_id']];
        }
        $path = Assignment::filePath($s) ?? $this->abort(404, 'The file is no longer available.');
        $name = $s['file_name'] ?: basename($path);
        header('Content-Type: ' . ($s['file_mime'] ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
