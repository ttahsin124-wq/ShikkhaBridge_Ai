<?php
/**
 * What a teacher did for a student on the "Needs attention" list, and whether it helped.
 * A follow-up stays open for CHECK_DAYS; then the class-progress page asks the teacher to look again.
 */
class Followup
{
    public const CHECK_DAYS = 14;
    public const ACTIONS = ['called' => 'Called the student', 'messaged' => 'Sent a message', 'met' => 'Talked in person',
                            'parent' => 'Contacted a parent or guardian', 'other' => 'Other'];

    /** Returns false if the student is not in this course. */
    public static function log(int $courseId, int $studentId, int $teacherId, string $action, string $note, string $reasons): bool
    {
        if (!isset(self::ACTIONS[$action])) return false;
        if (!Database::value('SELECT 1 FROM course_enrollments WHERE course_id = ? AND user_id = ?', [$courseId, $studentId])) return false;
        Database::insert(
            'INSERT INTO student_followups (course_id, user_id, teacher_id, action, note, reasons, check_on) VALUES (?, ?, ?, ?, ?, ?, CURDATE() + INTERVAL ' . self::CHECK_DAYS . ' DAY)',
            [$courseId, $studentId, $teacherId, $action, $note !== '' ? mb_substr($note, 0, 500) : null, mb_substr($reasons, 0, 500) ?: null]
        );
        return true;
    }

    /** Open follow-ups of a course, newest per student: [user_id => row]. */
    public static function openByStudent(int $courseId): array
    {
        $out = [];
        foreach (Database::all('SELECT * FROM student_followups WHERE course_id = ? AND closed_at IS NULL ORDER BY id', [$courseId]) as $f) {
            $out[(int)$f['user_id']] = $f;
        }
        return $out;
    }

    /** Closes an open follow-up of this course; the outcome is decided by the caller from today's flags. */
    public static function close(int $id, int $courseId, bool $stillFlagged): bool
    {
        return Database::execute(
            'UPDATE student_followups SET closed_at = NOW(), outcome = ? WHERE id = ? AND course_id = ? AND closed_at IS NULL',
            [$stillFlagged ? 'still' : 'improved', $id, $courseId]
        ) > 0;
    }

    /** Closed follow-ups of the last 90 days: how often the action helped. */
    public static function results(int $courseId): array
    {
        return Database::one(
            "SELECT COUNT(*) AS closed, COALESCE(SUM(outcome = 'improved'), 0) AS improved FROM student_followups
             WHERE course_id = ? AND closed_at > NOW() - INTERVAL 90 DAY",
            [$courseId]
        ) ?: ['closed' => 0, 'improved' => 0];
    }
}
