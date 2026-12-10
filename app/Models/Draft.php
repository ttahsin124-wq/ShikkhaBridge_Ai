<?php
/** Everything waiting for a teacher's review in one place: hidden assignments, hidden quiz questions, feedback drafts. */
class Draft
{
    public static function forTeacher(int $teacherId): array
    {
        $assignments = Database::all(
            'SELECT a.id, a.title, a.instructions, a.max_points, a.due_at, a.rubric, a.created_at, c.title AS course
             FROM assignments a JOIN courses c ON c.id = a.course_id
             WHERE c.teacher_id = ? AND a.is_published = 0 ORDER BY a.created_at DESC', [$teacherId]);

        $questions = [];   // grouped by topic, because the existing publish action works per topic
        foreach (Database::all(
            'SELECT q.*, t.title AS topic, c.title AS course
             FROM topic_questions q JOIN course_topics t ON t.id = q.topic_id
             JOIN course_subjects s ON s.id = t.subject_id JOIN courses c ON c.id = s.course_id
             WHERE c.teacher_id = ? AND q.is_published = 0 ORDER BY q.topic_id, q.id', [$teacherId]) as $q) {
            $questions[(int)$q['topic_id']] ??= ['topic_id' => (int)$q['topic_id'], 'topic' => $q['topic'], 'course' => $q['course'], 'items' => []];
            $questions[(int)$q['topic_id']]['items'][] = $q;
        }

        $feedback = Database::all(
            'SELECT sub.id, sub.feedback_draft, sub.submitted_at, a.title AS assignment, c.title AS course, u.name AS student
             FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id
             JOIN courses c ON c.id = a.course_id JOIN users u ON u.id = sub.user_id
             WHERE c.teacher_id = ? AND sub.feedback_draft IS NOT NULL AND sub.feedback_draft <> ""
               AND (sub.graded_source IS NULL OR sub.graded_source <> "teacher")
             ORDER BY sub.submitted_at DESC', [$teacherId]);

        return ['assignments' => $assignments, 'questions' => array_values($questions), 'feedback' => $feedback];
    }

    /** Number of items in the inbox (a topic's question drafts count as one item). */
    public static function count(array $d): int
    {
        return count($d['assignments']) + count($d['questions']) + count($d['feedback']);
    }
}
