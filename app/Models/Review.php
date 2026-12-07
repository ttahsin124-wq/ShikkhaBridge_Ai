<?php
/**
 * Spaced review queue (retrieval practice). A wrong checkpoint answer is due again tomorrow;
 * each right answer moves it to a longer gap; right after the last gap it leaves the queue.
 * shortcut: fixed 1-3-7-21 day boxes, upgrade to FSRS if we get enough review data.
 */
class Review
{
    public const GAPS = [1, 3, 7, 21];   // days until the next review, per box
    public const PER_SESSION = 10;

    /** Questions the student got wrong come back tomorrow (again from the first box if already queued). */
    public static function addWrong(int $userId, array $questionIds): void
    {
        foreach ($questionIds as $qid) {
            Database::execute(
                'INSERT INTO review_items (user_id, question_id, box, due_on) VALUES (?, ?, 0, CURDATE() + INTERVAL 1 DAY)
                 ON DUPLICATE KEY UPDATE box = 0, due_on = CURDATE() + INTERVAL 1 DAY',
                [$userId, (int)$qid]
            );
        }
    }

    /** Due questions the student can still see (enrolled course, everything published). */
    public static function due(int $userId, int $limit = self::PER_SESSION): array
    {
        return Database::all(
            'SELECT q.*, r.box, t.title AS topic_title, c.title AS course_title
             FROM review_items r
             JOIN topic_questions q ON q.id = r.question_id AND q.is_published = 1
             JOIN course_topics t ON t.id = q.topic_id AND t.is_published = 1
             JOIN course_subjects s ON s.id = t.subject_id AND s.is_published = 1
             JOIN courses c ON c.id = s.course_id AND c.is_published = 1
             JOIN course_enrollments e ON e.course_id = c.id AND e.user_id = r.user_id
             WHERE r.user_id = ? AND r.due_on <= CURDATE()
             ORDER BY r.due_on, r.question_id LIMIT ' . (int)$limit,
            [$userId]
        );
    }

    public static function dueCount(int $userId): int
    {
        return count(self::due($userId, 100));
    }

    /**
     * Grades answers to due questions only and reschedules them.
     * @return array question rows with 'picked', 'correct', 'mastered' and 'next_days' added
     */
    public static function answer(int $userId, array $picks): array
    {
        $out = [];
        foreach (self::due($userId) as $q) {
            $pick = strtoupper((string)($picks[$q['id']] ?? ''));
            if (!in_array($pick, ['A', 'B', 'C', 'D'], true)) continue;
            $ok = $pick === $q['correct_option'];
            $box = $ok ? (int)$q['box'] + 1 : 0;
            $mastered = $box >= count(self::GAPS);
            if ($mastered) {
                Database::execute('DELETE FROM review_items WHERE user_id = ? AND question_id = ?', [$userId, $q['id']]);
            } else {
                Database::execute(
                    'UPDATE review_items SET box = ?, due_on = CURDATE() + INTERVAL ' . self::GAPS[$box] . ' DAY WHERE user_id = ? AND question_id = ?',
                    [$box, $userId, $q['id']]
                );
            }
            $out[] = $q + ['picked' => $pick, 'correct' => $ok, 'mastered' => $mastered, 'next_days' => $mastered ? null : self::GAPS[$box]];
        }
        return $out;
    }
}
