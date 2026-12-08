<?php
/**
 * Class progress for one course: who is active, how far each student is, how they score on
 * "Check yourself", and which students need the teacher's attention (with plain-language reasons).
 */
class Insights
{
    public const INACTIVE_DAYS = 7;     // no visit for this long = inactive
    public const LOW_SCORE = 50;        // average check score below this (%) = struggling
    public const BEHIND_GAP = 30;       // this many points below the class's average completion = falling behind
    public const MIN_ANSWERS = 3;       // a question needs this many answers before it counts as "hard"
    /** What the teacher can do for each kind of flag (shown next to the reason). */
    public const SUGGEST = [
        'never'    => 'Call or message them: check they can log in and know where to find the course.',
        'inactive' => 'Check in personally and ask what is in the way (time, phone or internet, family). Agree one small next step.',
        'low'      => 'Re-teach the weakest topic in a small group, then ask them to retry its "Check yourself".',
        'behind'   => 'Agree a catch-up plan: two topics this week, and look again in 7 days.',
        'missed'   => 'Ask about the missed work and offer a new deadline or a shorter version.',
    ];

    // ---------------- recording ----------------

    /** Remember that a student opened something in this course (cheap upsert, once per request). */
    public static function touch(int $userId, int $courseId): void
    {
        Database::execute(
            'INSERT INTO course_activity (user_id, course_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE last_seen_at = CURRENT_TIMESTAMP, visits = visits + 1',
            [$userId, $courseId]
        );
    }

    /**
     * Grades a finished "Check yourself" run on the server (the browser's own score is never trusted)
     * and stores it. $selected maps question id => 'A'..'D'; unknown ids and invalid letters are ignored.
     * @return array{score:int,total:int,attempt_id:int}|null  null when nothing valid was submitted
     */
    public static function recordCheckpoint(int $userId, int $topicId, array $selected): ?array
    {
        $questions = TopicQuestion::forTopic($topicId);
        $rows = [];
        foreach ($questions as $q) {
            $pick = strtoupper((string)($selected[$q['id']] ?? ''));
            if (!in_array($pick, ['A', 'B', 'C', 'D'], true)) continue;
            $rows[] = [(int)$q['id'], $pick, $pick === $q['correct_option'] ? 1 : 0];
        }
        if (!$rows) return null;
        $score = array_sum(array_column($rows, 2));
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Database::insert('INSERT INTO checkpoint_attempts (user_id, topic_id, score, total) VALUES (?,?,?,?)', [$userId, $topicId, $score, count($rows)]);
            foreach ($rows as [$qid, $pick, $ok]) {
                Database::execute('INSERT INTO checkpoint_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?,?,?,?)', [$id, $qid, $pick, $ok]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        Review::addWrong($userId, array_column(array_filter($rows, fn($r) => !$r[2]), 0));
        return ['score' => $score, 'total' => count($rows), 'attempt_id' => $id];
    }

    // ---------------- reading ----------------

    /** Everything the class-progress page shows, computed with a handful of queries. */
    public static function forCourse(int $courseId): array
    {
        $students = Database::all(
            "SELECT u.id, u.name, u.email, e.created_at AS enrolled_at, a.last_seen_at, a.visits,
                CASE WHEN EXISTS (SELECT 1 FROM consents k WHERE k.user_id = u.id AND k.kind = 'contact' AND k.withdrawn_at IS NULL)
                     THEN u.guardian_phone END AS guardian_phone
             FROM course_enrollments e JOIN users u ON u.id = e.user_id
             LEFT JOIN course_activity a ON a.user_id = u.id AND a.course_id = e.course_id
             WHERE e.course_id = ? ORDER BY u.name",
            [$courseId]
        );
        // published topics in teacher order, grouped by subject (what students can actually see)
        $topics = Database::all(
            'SELECT t.id, t.title, s.id AS subject_id, s.title AS subject_title
             FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id
             WHERE s.course_id = ? AND s.is_published = 1 AND t.is_published = 1
             ORDER BY s.sort_order, s.id, t.sort_order, t.id',
            [$courseId]
        );
        $topicIds = array_map('intval', array_column($topics, 'id'));
        $userIds = array_map('intval', array_column($students, 'id'));

        $done = [];       // [uid][tid] => completed_at
        $checks = [];     // [uid][tid] => ['last' => %, 'best' => %, 'tries' => n, 'at' => ts]
        $hard = [];
        if ($topicIds && $userIds) {
            $tin = implode(',', $topicIds);   // integers only (cast above), safe to inline
            $uin = implode(',', $userIds);
            foreach (Database::all("SELECT user_id, topic_id, completed_at FROM topic_progress WHERE topic_id IN ($tin) AND user_id IN ($uin)") as $r) {
                $done[(int)$r['user_id']][(int)$r['topic_id']] = $r['completed_at'];
            }
            foreach (Database::all("SELECT user_id, topic_id, score, total, created_at FROM checkpoint_attempts WHERE topic_id IN ($tin) AND user_id IN ($uin) ORDER BY id") as $r) {
                $pct = $r['total'] ? (int)round($r['score'] / $r['total'] * 100) : 0;
                $prev = $checks[(int)$r['user_id']][(int)$r['topic_id']] ?? ['best' => 0, 'tries' => 0];
                $checks[(int)$r['user_id']][(int)$r['topic_id']] = ['last' => $pct, 'best' => max($pct, $prev['best']), 'tries' => $prev['tries'] + 1, 'at' => $r['created_at']];
            }
            $hard = Database::all(
                "SELECT q.id, q.question_text, q.correct_option, t.title AS topic_title, COUNT(*) AS answers,
                        ROUND(AVG(a.is_correct) * 100) AS percent
                 FROM checkpoint_answers a JOIN topic_questions q ON q.id = a.question_id
                 JOIN course_topics t ON t.id = q.topic_id
                 JOIN checkpoint_attempts ca ON ca.id = a.attempt_id
                 WHERE q.topic_id IN ($tin) AND ca.user_id IN ($uin)
                 GROUP BY q.id, q.question_text, q.correct_option, t.title
                 HAVING COUNT(*) >= " . self::MIN_ANSWERS . '
                 ORDER BY percent ASC, answers DESC LIMIT 5'
            );
        }

        // published assignments already past due (and due after the student joined) with no submission
        $missed = [];
        foreach (Database::all(
            'SELECT e.user_id, COUNT(*) AS n FROM assignments a
             JOIN course_enrollments e ON e.course_id = a.course_id
             LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.user_id = e.user_id
             WHERE a.course_id = ? AND a.is_published = 1 AND a.due_at < ? AND a.due_at > e.created_at AND s.id IS NULL
             GROUP BY e.user_id',
            [$courseId, date('Y-m-d H:i:s')]
        ) as $r) $missed[(int)$r['user_id']] = (int)$r['n'];

        $nTopics = count($topicIds);
        $now = time();
        foreach ($students as &$s) {
            $uid = (int)$s['id'];
            $s['done'] = count(array_intersect_key($done[$uid] ?? [], array_flip($topicIds)));
            $s['completion'] = $nTopics ? (int)round($s['done'] / $nTopics * 100) : 0;
            $lasts = array_column($checks[$uid] ?? [], 'last');
            $s['avg_score'] = $lasts ? (int)round(array_sum($lasts) / count($lasts)) : null;
            $s['checks'] = count($lasts);
            $s['missed'] = $missed[$uid] ?? 0;
            // last sign of life: a visit, a completed topic or a check attempt
            $stamps = array_filter(array_merge([$s['last_seen_at']], array_values($done[$uid] ?? []), array_column($checks[$uid] ?? [], 'at')));
            $s['last_active'] = $stamps ? max(array_map('strtotime', $stamps)) : null;
            $s['idle_days'] = $s['last_active'] ? max(0, (int)floor(($now - $s['last_active']) / 86400)) : null;
        }
        unset($s);

        $avgCompletion = $students ? (int)round(array_sum(array_column($students, 'completion')) / count($students)) : 0;
        $scored = array_filter(array_column($students, 'avg_score'), fn($v) => $v !== null);
        $flagged = [];
        foreach ($students as &$s) {
            $s['flags'] = self::flags($s, $avgCompletion, $nTopics);
            if ($s['flags']) $flagged[] = $s;
        }
        unset($s);
        // most reasons first, then the longest idle (never active counts as longest)
        usort($flagged, fn($a, $b) => [count($b['flags']), $b['idle_days'] ?? PHP_INT_MAX] <=> [count($a['flags']), $a['idle_days'] ?? PHP_INT_MAX]);

        // per-topic picture: how many finished it, and how the class scores on it
        $topicStats = [];
        foreach ($topics as $t) {
            $tid = (int)$t['id'];
            $finished = 0;
            $scores = [];
            foreach ($userIds as $uid) {
                if (isset($done[$uid][$tid])) $finished++;
                if (isset($checks[$uid][$tid])) $scores[] = $checks[$uid][$tid]['last'];
            }
            $topicStats[] = $t + [
                'finished' => $finished,
                'finished_pct' => $userIds ? (int)round($finished / count($userIds) * 100) : 0,
                'avg_score' => $scores ? (int)round(array_sum($scores) / count($scores)) : null,
                'attempts' => count($scores),
            ];
        }
        $hardest = array_values(array_filter($topicStats, fn($t) => $t['avg_score'] !== null));
        usort($hardest, fn($a, $b) => $a['avg_score'] <=> $b['avg_score']);

        return [
            'students' => $students,
            'flagged' => $flagged,
            'topics' => $topics,
            'topicStats' => $topicStats,
            'hardestTopics' => array_slice($hardest, 0, 5),
            'hardestQuestions' => $hard,
            'done' => $done,
            'checks' => $checks,
            'kpi' => [
                'students' => count($students),
                'active' => count(array_filter($students, fn($s) => $s['idle_days'] !== null && $s['idle_days'] < self::INACTIVE_DAYS)),
                'completion' => $avgCompletion,
                'score' => $scored ? (int)round(array_sum($scored) / count($scored)) : null,
                'flagged' => count($flagged),
                'topics' => $nTopics,
            ],
        ];
    }

    /** Plain-language reasons a student may need help: [text, severity 'high'|'medium', kind (a SUGGEST key)]. */
    private static function flags(array $s, int $avgCompletion, int $nTopics): array
    {
        $f = [];
        if ($s['last_active'] === null) {
            $f[] = ['Has not opened the course yet', 'high', 'never'];
        } elseif ($s['idle_days'] >= self::INACTIVE_DAYS) {
            $f[] = ['Inactive for ' . $s['idle_days'] . ' days', $s['idle_days'] >= 14 ? 'high' : 'medium', 'inactive'];
        }
        if ($s['avg_score'] !== null && $s['avg_score'] < self::LOW_SCORE) {
            $f[] = ['Low check scores (' . $s['avg_score'] . '%)', $s['avg_score'] < 35 ? 'high' : 'medium', 'low'];
        }
        if ($nTopics && $s['last_active'] !== null && $avgCompletion - $s['completion'] >= self::BEHIND_GAP) {
            $f[] = ['Behind the class (' . $s['completion'] . '% done vs ' . $avgCompletion . '% average)', 'medium', 'behind'];
        }
        if ($s['missed'] > 0) {
            $f[] = ['Missed ' . $s['missed'] . ' assignment' . ($s['missed'] > 1 ? 's' : ''), $s['missed'] > 1 ? 'high' : 'medium', 'missed'];
        }
        return $f;
    }

    /** Only the number of students needing attention (teacher home course cards). */
    public static function flaggedCount(int $courseId): int
    {
        return self::forCourse($courseId)['kpi']['flagged'];
    }
}
