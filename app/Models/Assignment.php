<?php
/**
 * Course assignments and student submissions.
 * Files live in storage/submissions/{course_id}/ (outside public/), under random names; the original
 * name is kept only for display and downloads. Lateness is decided in PHP (Asia/Dhaka), not MySQL.
 */
class Assignment
{
    public const MAX_RUBRIC_ROWS = 10;
    public const DUE_SOON_DAYS = 7;
    /** Work the teacher still has to look at: ungraded, or an AI score that is provisional until the teacher confirms it. */
    private const NEEDS_TEACHER = "(s.grade IS NULL OR s.graded_source = 'ai')";
    private const OFFICE_EXT = ['docx', 'pptx', 'xlsx'];   // zip-based files finfo may report as zip/octet-stream

    // ---------------- assignments ----------------

    public static function find(int $id): ?array
    {
        $a = Database::one(
            'SELECT a.*, c.teacher_id, c.title AS course_title, c.is_published AS course_published, d.accent, d.template
             FROM assignments a JOIN courses c ON c.id = a.course_id JOIN disciplines d ON d.id = c.discipline_id
             WHERE a.id = ?',
            [$id]
        );
        if ($a) $a['rubric'] = json_decode((string)$a['rubric'], true) ?: [];
        return $a;
    }

    /** Assignments of a course with submission counts; with $userId also that student's own submission. */
    public static function forCourse(int $courseId, bool $all, ?int $userId = null): array
    {
        return Database::all(
            'SELECT a.id, a.title, a.due_at, a.max_points, a.is_published, a.allow_late,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submitted,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND ' . self::NEEDS_TEACHER . ') AS to_grade,
                m.id AS my_submission_id, m.submitted_at AS my_submitted_at, m.is_late AS my_is_late, m.grade AS my_grade
             FROM assignments a
             LEFT JOIN assignment_submissions m ON m.assignment_id = a.id AND m.user_id = ?
             WHERE a.course_id = ?' . ($all ? '' : ' AND a.is_published = 1') . '
             ORDER BY a.due_at IS NULL, a.due_at, a.id',
            [(int)$userId, $courseId]
        );
    }

    public static function save(?int $id, int $courseId, int $userId, array $d, array $rubric): int
    {
        $p = [trim($d['title']), trim($d['instructions']), $d['due_at'] ?: null, (int)$d['max_points'],
              $rubric ? json_encode($rubric, JSON_UNESCAPED_UNICODE) : null,
              !empty($d['allow_late']) ? 1 : 0, !empty($d['allow_file']) ? 1 : 0, !empty($d['is_published']) ? 1 : 0, !empty($d['allow_resubmit']) ? 1 : 0];
        if ($id) {
            Database::execute('UPDATE assignments SET title=?, instructions=?, due_at=?, max_points=?, rubric=?, allow_late=?, allow_file=?, is_published=?, allow_resubmit=? WHERE id=?', [...$p, $id]);
            return $id;
        }
        return Database::insert(
            'INSERT INTO assignments (title, instructions, due_at, max_points, rubric, allow_late, allow_file, is_published, allow_resubmit, course_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [...$p, $courseId, $userId]
        );
    }

    /** Deletes the assignment (rows cascade) and then its stored files. */
    public static function delete(int $id): void
    {
        $a = self::find($id);
        if (!$a) return;
        $files = Database::all('SELECT file_stored, previous_file_stored FROM assignment_submissions WHERE assignment_id = ?', [$id]);
        Database::execute('DELETE FROM assignments WHERE id = ?', [$id]);
        foreach ($files as $f) {
            foreach (array_unique(array_filter([$f['file_stored'], $f['previous_file_stored']])) as $stored) self::removeFile((int)$a['course_id'], $stored);
        }
    }

    public static function toggle(int $id): bool
    {
        Database::execute('UPDATE assignments SET is_published = 1 - is_published WHERE id = ?', [$id]);
        return (bool)Database::value('SELECT is_published FROM assignments WHERE id = ?', [$id]);
    }

    // ---------------- submissions ----------------

    public static function submission(int $id): ?array
    {
        $s = Database::one(
            'SELECT s.*, u.name AS student_name, u.email AS student_email, a.course_id
             FROM assignment_submissions s JOIN users u ON u.id = s.user_id JOIN assignments a ON a.id = s.assignment_id
             WHERE s.id = ?',
            [$id]
        );
        return $s ? self::decode($s) : null;
    }

    public static function submissionFor(int $assignmentId, int $userId): ?array
    {
        $s = Database::one('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND user_id = ?', [$assignmentId, $userId]);
        return $s ? self::decode($s) : null;
    }

    public static function submissions(int $assignmentId): array
    {
        return Database::all(
            'SELECT s.id, s.user_id, s.submitted_at, s.is_late, s.grade, s.file_name, s.graded_at, s.graded_source, s.ai_status, s.ai_report, s.review_requested_at, s.attempt, u.name AS student_name, u.email AS student_email
             FROM assignment_submissions s JOIN users u ON u.id = s.user_id
             WHERE s.assignment_id = ? ORDER BY s.review_requested_at IS NULL, s.grade IS NOT NULL, s.graded_source = \'teacher\', s.submitted_at',
            [$assignmentId]
        );
    }

    /** Enrolled students who have not submitted yet. */
    public static function notSubmitted(int $assignmentId, int $courseId): array
    {
        return Database::all(
            'SELECT u.id, u.name, u.email FROM course_enrollments e JOIN users u ON u.id = e.user_id
             LEFT JOIN assignment_submissions s ON s.assignment_id = ? AND s.user_id = u.id
             WHERE e.course_id = ? AND s.id IS NULL ORDER BY u.name',
            [$assignmentId, $courseId]
        );
    }

    /** Ids of ungraded submissions in order, to move to the next one after grading. */
    public static function ungradedIds(int $assignmentId): array
    {
        return array_map('intval', array_column(Database::all(
            'SELECT s.id FROM assignment_submissions s WHERE s.assignment_id = ? AND ' . self::NEEDS_TEACHER . ' ORDER BY s.submitted_at, s.id', [$assignmentId]
        ), 'id'));
    }

    public static function isLate(array $assignment): bool
    {
        return $assignment['due_at'] !== null && time() > strtotime($assignment['due_at']);
    }

    /**
     * Creates or replaces the student's submission. $stored is the result of storeFile() or null (keep the old file).
     * The replaced file is removed from disk only after the database write succeeded.
     */
    public static function submit(array $assignment, int $userId, string $body, ?array $stored): void
    {
        $old = self::submissionFor((int)$assignment['id'], $userId);
        Database::execute(
            'INSERT INTO assignment_submissions (assignment_id, user_id, body, file_stored, file_name, file_size, file_mime, submitted_at, is_late)
             VALUES (?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE body = VALUES(body),
               file_stored = COALESCE(VALUES(file_stored), file_stored), file_name = COALESCE(VALUES(file_name), file_name),
               file_size = COALESCE(VALUES(file_size), file_size), file_mime = COALESCE(VALUES(file_mime), file_mime),
               submitted_at = VALUES(submitted_at), is_late = VALUES(is_late)',
            [(int)$assignment['id'], $userId, $body !== '' ? $body : null,
             $stored['stored'] ?? null, $stored['name'] ?? null, $stored['size'] ?? null, $stored['mime'] ?? null,
             date('Y-m-d H:i:s'), self::isLate($assignment) ? 1 : 0]
        );
        if ($stored && $old && $old['file_stored'] && $old['file_stored'] !== $stored['stored']) {
            self::removeFile((int)$assignment['course_id'], $old['file_stored']);
        }
    }

    /** Graded work can be improved and handed in once more when the teacher allows it. */
    public static function canResubmit(array $assignment, ?array $sub): bool
    {
        return $sub && $sub['grade'] !== null && (int)$assignment['allow_resubmit'] && (int)$sub['attempt'] === 1;
    }

    /**
     * Second attempt: the first version (answer, file, grade, feedback) moves to previous_* for the teacher,
     * and the submission is ungraded again. Lateness of the first attempt is kept.
     * MySQL applies SET left to right, so previous_* copy the old values before they are replaced.
     */
    public static function resubmit(array $sub, string $body, ?array $stored): void
    {
        Database::execute(
            "UPDATE assignment_submissions SET
               previous_body = body, previous_file_stored = file_stored, previous_file_name = file_name, previous_file_mime = file_mime,
               previous_grade = grade, previous_feedback = feedback, previous_submitted_at = submitted_at, attempt = 2,
               body = ?, file_stored = COALESCE(?, file_stored), file_name = COALESCE(?, file_name),
               file_size = COALESCE(?, file_size), file_mime = COALESCE(?, file_mime), submitted_at = ?,
               grade = NULL, rubric_scores = NULL, feedback = NULL, feedback_draft = NULL, graded_by = NULL, graded_at = NULL, graded_source = NULL,
               ai_status = 'none', ai_grade = NULL, ai_scores = NULL, ai_report = NULL, ai_graded_at = NULL,
               review_requested_at = NULL, review_note = NULL
             WHERE id = ? AND attempt = 1",
            [$body !== '' ? $body : null, $stored['stored'] ?? null, $stored['name'] ?? null, $stored['size'] ?? null, $stored['mime'] ?? null,
             date('Y-m-d H:i:s'), (int)$sub['id']]
        );
    }

    public static function grade(int $submissionId, int $teacherId, int $grade, array $scores, string $feedback): void
    {
        Database::execute(
            "UPDATE assignment_submissions SET grade = ?, rubric_scores = ?, feedback = ?, feedback_draft = NULL, graded_by = ?, graded_at = ?, graded_source = 'teacher',
               review_requested_at = NULL, review_note = NULL WHERE id = ?",
            [$grade, $scores ? json_encode(array_values($scores)) : null, $feedback !== '' ? $feedback : null, $teacherId, date('Y-m-d H:i:s'), $submissionId]
        );
    }

    /** Feedback written by the teacher's AI assistant: only fills the teacher's feedback box, never shown to the student. */
    public static function saveFeedbackDraft(int $submissionId, string $text): void
    {
        Database::execute('UPDATE assignment_submissions SET feedback_draft = ? WHERE id = ?', [$text, $submissionId]);
    }

    private static function decode(array $s): array
    {
        $s['rubric_scores'] = json_decode((string)$s['rubric_scores'], true) ?: [];
        $s['ai_report'] = json_decode((string)($s['ai_report'] ?? ''), true) ?: [];
        return $s;
    }

    /**
     * Stores the AI grading agent's result. A successful check also becomes the grade the student sees
     * (graded_source = 'ai'); a teacher's later grade replaces it. Failed/skipped checks leave the grade empty.
     */
    /** Published assignments in the student's published courses (the AI tutor won't solve these). */
    public static function publishedForStudent(int $userId): array
    {
        return Database::all(
            'SELECT a.title, a.instructions FROM assignments a
             JOIN course_enrollments e ON e.course_id = a.course_id AND e.user_id = ?
             JOIN courses c ON c.id = a.course_id
             WHERE a.is_published = 1 AND c.is_published = 1',
            [$userId]
        );
    }

    /** A student asks the teacher to look at their provisional AI score again; false if not allowed or already asked. */
    public static function requestReview(int $submissionId, string $note): bool
    {
        return Database::execute(
            "UPDATE assignment_submissions SET review_requested_at = ?, review_note = ?
             WHERE id = ? AND graded_source = 'ai' AND review_requested_at IS NULL",
            [date('Y-m-d H:i:s'), $note !== '' ? $note : null, $submissionId]
        ) > 0;
    }

    public static function saveAiResult(int $submissionId, array $r): void
    {
        $now = date('Y-m-d H:i:s');
        $report = $r['report'] + (isset($r['reason']) ? ['reason' => $r['reason']] : []);
        if ($r['status'] === 'graded') {
            Database::execute(
                "UPDATE assignment_submissions SET ai_status = 'graded', ai_grade = ?, ai_scores = ?, ai_report = ?, ai_graded_at = ?,
                   grade = ?, rubric_scores = ?, feedback = ?, graded_by = NULL, graded_at = ?, graded_source = 'ai'
                 WHERE id = ? AND (graded_source IS NULL OR graded_source = 'ai')",
                [$r['grade'], json_encode($r['scores']), json_encode($report, JSON_UNESCAPED_UNICODE), $now,
                 $r['grade'], $r['scores'] ? json_encode($r['scores']) : null, $r['feedback'], $now, $submissionId]
            );
        } else {
            Database::execute('UPDATE assignment_submissions SET ai_status = ?, ai_report = ?, ai_graded_at = ? WHERE id = ?',
                [$r['status'] === 'skipped' ? 'skipped' : 'failed', json_encode($report, JSON_UNESCAPED_UNICODE), $now, $submissionId]);
        }
    }

    // ---------------- dashboards ----------------

    /** Published assignments due within $days in the student's published courses, not submitted yet. */
    public static function dueSoonFor(int $userId, int $days = self::DUE_SOON_DAYS): array
    {
        return Database::all(
            'SELECT a.id, a.title, a.due_at, c.id AS course_id, c.title AS course_title, d.accent
             FROM course_enrollments e JOIN courses c ON c.id = e.course_id AND c.is_published = 1
             JOIN disciplines d ON d.id = c.discipline_id
             JOIN assignments a ON a.course_id = c.id AND a.is_published = 1
             LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.user_id = e.user_id
             WHERE e.user_id = ? AND s.id IS NULL AND a.due_at BETWEEN ? AND ?
             ORDER BY a.due_at LIMIT 5',
            [$userId, date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + $days * 86400)]
        );
    }

    public static function toGradeCount(int $courseId): int
    {
        return (int)Database::value(
            'SELECT COUNT(*) FROM assignment_submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id = ? AND ' . self::NEEDS_TEACHER,
            [$courseId]
        );
    }

    // ---------------- files ----------------

    private static function dir(int $courseId): string
    {
        return APP_ROOT . '/storage/submissions/' . $courseId;
    }

    /**
     * Validates and moves an uploaded file. Returns [stored, name, size, mime], or null when no file was sent.
     * @throws RuntimeException with a message that is safe to show the student
     */
    public static function storeFile(?array $file, int $courseId): ?array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $maxMb = (int)round(config('assignments.max_size') / 1048576);
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > config('assignments.max_size')) {
            throw new RuntimeException("The file is too large. The limit is {$maxMb} MB.");
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('The upload failed. Please try again.');
        }
        $types = config('assignments.types');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (isset($types[$mime]) && !($mime === 'application/zip' && in_array($ext, self::OFFICE_EXT, true))) {
            $storeExt = $types[$mime];
        } elseif (in_array($mime, ['application/zip', 'application/octet-stream'], true) && in_array($ext, self::OFFICE_EXT, true)) {
            $storeExt = $ext;   // Word/PowerPoint/Excel detected as a plain zip (no zip extension in this PHP)
        } else {
            throw new RuntimeException('This file type is not allowed. Upload a PDF, Word, PowerPoint, Excel, text, image or zip file.');
        }
        $dir = self::dir($courseId);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            error_log('[Assignments] could not create ' . $dir);
            throw new RuntimeException('Could not save the file. Please try again later.');
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $storeExt;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
            error_log('[Assignments] move_uploaded_file failed for course ' . $courseId);
            throw new RuntimeException('Could not save the file. Please try again later.');
        }
        $name = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]+/u', '_', basename((string)$file['name'])), 0, 200) ?: 'file.' . $storeExt;
        return ['stored' => $stored, 'name' => $name, 'size' => (int)$file['size'], 'mime' => $mime];
    }

    /** Absolute path of a submission's file, or null if missing or outside the storage folder. */
    public static function filePath(array $submission): ?string
    {
        if (empty($submission['file_stored'])) return null;
        $base = realpath(APP_ROOT . '/storage/submissions');
        $path = realpath(self::dir((int)$submission['course_id']) . '/' . $submission['file_stored']);
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) return null;
        return is_file($path) ? $path : null;
    }

    private static function removeFile(int $courseId, string $stored): void
    {
        $path = self::filePath(['file_stored' => $stored, 'course_id' => $courseId]);
        if ($path) @unlink($path);
    }
}
