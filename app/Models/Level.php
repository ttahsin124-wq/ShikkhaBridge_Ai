<?php
/**
 * Teaching at the right level. A course's published topics, in teacher order, form a path.
 * A topic is mastered at MASTERY% or more on its best "Check yourself" try (or, if it has no
 * questions, when the student marked it done). A student's working level is the first topic
 * on the path they have not mastered yet.
 */
class Level
{
    public const MASTERY = 80;
    public const PLACEMENT_PER_TOPIC = 2;
    public const PLACEMENT_MAX = 30;

    /** Published topics of a course in path order, with their number of published questions. */
    public static function path(int $courseId): array
    {
        return Database::all(
            'SELECT t.id, t.title, t.subject_id, s.title AS subject_title,
                (SELECT COUNT(*) FROM topic_questions q WHERE q.topic_id = t.id AND q.is_published = 1) AS questions
             FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id
             WHERE s.course_id = ? AND s.is_published = 1 AND t.is_published = 1
             ORDER BY s.sort_order, s.id, t.sort_order, t.id',
            [$courseId]
        );
    }

    /**
     * Working level of each student: [user_id => index into $path] (count($path) = everything mastered).
     * @param int[] $userIds
     */
    public static function working(array $path, array $userIds): array
    {
        $out = array_fill_keys($userIds, 0);
        if (!$path || !$userIds) return array_map(fn() => count($path), $out);
        $tin = implode(',', array_map('intval', array_column($path, 'id')));
        $uin = implode(',', array_map('intval', $userIds));
        $mastered = [];
        foreach (Database::all("SELECT user_id, topic_id FROM checkpoint_attempts WHERE topic_id IN ($tin) AND user_id IN ($uin)
                                GROUP BY user_id, topic_id HAVING MAX(score * 100 / total) >= " . self::MASTERY) as $r) {
            $mastered[(int)$r['user_id']][(int)$r['topic_id']] = true;
        }
        $noQuestions = array_flip(array_map('intval', array_column(array_filter($path, fn($t) => !(int)$t['questions']), 'id')));
        if ($noQuestions) {
            $nin = implode(',', array_keys($noQuestions));
            foreach (Database::all("SELECT user_id, topic_id FROM topic_progress WHERE topic_id IN ($nin) AND user_id IN ($uin)") as $r) {
                $mastered[(int)$r['user_id']][(int)$r['topic_id']] = true;
            }
        }
        foreach ($userIds as $uid) {
            $i = 0;
            while ($i < count($path) && isset($mastered[$uid][(int)$path[$i]['id']])) $i++;
            $out[$uid] = $i;
        }
        return $out;
    }

    /** One student's level in a course: ['path', 'index', 'topic' (null when all mastered)]. */
    public static function forStudent(int $courseId, int $userId): array
    {
        $path = self::path($courseId);
        $i = self::working($path, [$userId])[$userId];
        return ['path' => $path, 'index' => $i, 'topic' => $path[$i] ?? null];
    }

    /** With the course's mastery gate on, a topic past the student's working level is locked. */
    public static function lockedFor(array $course, int $userId, int $topicId): ?array
    {
        if (!(int)($course['mastery_gate'] ?? 0)) return null;
        $l = self::forStudent((int)$course['id'], $userId);
        $pos = array_search($topicId, array_map('intval', array_column($l['path'], 'id')), true);
        return $pos !== false && $pos > $l['index'] ? $l['topic'] : null;
    }

    /** Students grouped by working topic, lowest level first: [['topic' => ?row, 'index' => i, 'students' => [...]]]. */
    public static function groups(int $courseId): array
    {
        $students = Database::all('SELECT u.id, u.name FROM course_enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? ORDER BY u.name', [$courseId]);
        $path = self::path($courseId);
        $level = self::working($path, array_map('intval', array_column($students, 'id')));
        $groups = [];
        foreach ($students as $s) {
            $i = $level[(int)$s['id']];
            $groups[$i] ??= ['topic' => $path[$i] ?? null, 'index' => $i, 'students' => []];
            $groups[$i]['students'][] = $s;
        }
        ksort($groups);
        return array_values($groups);
    }

    /** Up to PLACEMENT_PER_TOPIC published questions from each topic, in path order, PLACEMENT_MAX in total. */
    public static function placementQuestions(int $courseId): array
    {
        $out = [];
        foreach (self::path($courseId) as $t) {
            foreach (array_slice(TopicQuestion::forTopic((int)$t['id']), 0, self::PLACEMENT_PER_TOPIC) as $q) {
                if (count($out) >= self::PLACEMENT_MAX) break 2;
                $out[] = $q + ['topic_title' => $t['title']];
            }
        }
        return $out;
    }

    /**
     * Grades a placement check through the normal checkpoint code (so misses also go to the review queue).
     * A topic counts only when all its placement questions were answered: 1 right + 1 skipped must not read as 100%.
     */
    public static function recordPlacement(int $userId, int $courseId, array $picks): int
    {
        $byTopic = $asked = [];
        foreach (self::placementQuestions($courseId) as $q) {
            $asked[(int)$q['topic_id']] = ($asked[(int)$q['topic_id']] ?? 0) + 1;
            if (in_array(strtoupper((string)($picks[$q['id']] ?? '')), ['A', 'B', 'C', 'D'], true)) $byTopic[(int)$q['topic_id']][$q['id']] = $picks[$q['id']];
        }
        $answered = 0;
        foreach ($byTopic as $topicId => $sel) {
            if (count($sel) < $asked[$topicId]) continue;
            if ($r = Insights::recordCheckpoint($userId, $topicId, $sel)) $answered += $r['total'];
        }
        return $answered;
    }
}
