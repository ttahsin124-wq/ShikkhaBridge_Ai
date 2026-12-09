<?php
/** Teacher-owned courses, their enrollment, and the access rules every course page uses. */
class Course
{
    /** Who the course is for; the AI writes plans and questions at this level. Classes 6-12 follow the NCTB national curriculum. */
    public const LEVELS = [
        'class6' => 'Class 6', 'class7' => 'Class 7', 'class8' => 'Class 8',
        'class9' => 'Class 9 (SSC)', 'class10' => 'Class 10 (SSC)',
        'class11' => 'Class 11 (HSC)', 'class12' => 'Class 12 (HSC)',
        'university' => 'University',
    ];

    /** Subject group, only for Class 9-12 (SSC/HSC). */
    public const STREAMS = ['science' => 'Science', 'business' => 'Business Studies', 'humanities' => 'Humanities'];
    private const STREAM_LEVELS = ['class9', 'class10', 'class11', 'class12'];

    /** One line for AI prompts describing the learners of a course. */
    public static function audience(array $c): string
    {
        $l = $c['level'] ?? null;
        if (!isset(self::LEVELS[$l])) return 'students in Bangladesh (judge the level from the course title)';
        if ($l === 'university') return 'university students in Bangladesh';
        $exam = str_contains(self::LEVELS[$l], 'SSC') ? ', preparing for the SSC board exam' : (str_contains(self::LEVELS[$l], 'HSC') ? ', preparing for the HSC board exam' : '');
        $group = isset(self::STREAMS[$c['stream'] ?? '']) && in_array($l, self::STREAM_LEVELS, true) ? ' (' . self::STREAMS[$c['stream']] . ' group)' : '';
        return preg_replace('/ \(.*\)/', '', self::LEVELS[$l]) . $group . ' students in Bangladesh following the NCTB national curriculum' . $exam;
    }

    /** School levels (Class 6-12) use board-style creative questions (CQ). */
    public static function isSchool(array $c): bool
    {
        return isset(self::LEVELS[$c['level'] ?? null]) && $c['level'] !== 'university';
    }

    private static function level(array $d): ?string
    {
        return isset(self::LEVELS[$d['level'] ?? '']) ? $d['level'] : null;
    }

    /** A group is kept only with a Class 9-12 level. */
    private static function stream(array $d): ?string
    {
        return isset(self::STREAMS[$d['stream'] ?? '']) && in_array($d['level'] ?? '', self::STREAM_LEVELS, true) ? $d['stream'] : null;
    }

    private const SELECT = 'SELECT c.*, d.name AS discipline_name, d.short_name AS discipline_short, d.template, d.accent,
            u.name AS teacher_name,
            (SELECT COUNT(*) FROM course_enrollments e WHERE e.course_id = c.id) AS student_count,
            (SELECT COUNT(*) FROM course_subjects s WHERE s.course_id = c.id) AS subject_count,
            (SELECT COUNT(*) FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id WHERE s.course_id = c.id) AS topic_count
        FROM courses c JOIN disciplines d ON d.id = c.discipline_id JOIN users u ON u.id = c.teacher_id';

    public static function find(int $id): ?array
    {
        return Database::one(self::SELECT . ' WHERE c.id = ?', [$id]);
    }

    /** Courses a teacher owns (null = every course, for admins). */
    public static function forTeacher(?int $teacherId, string $q = ''): array
    {
        $w = [];
        $p = [];
        if ($teacherId !== null) { $w[] = 'c.teacher_id = ?'; $p[] = $teacherId; }
        if ($q !== '') { $w[] = '(c.title LIKE ? OR c.code LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
        return Database::all(self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY c.id DESC', $p);
    }

    /** Published courses a student is enrolled in, with their topic progress. */
    public static function forStudent(int $userId): array
    {
        return Database::all(
            'SELECT c.*, d.name AS discipline_name, d.short_name AS discipline_short, d.template, d.accent, u.name AS teacher_name,
                (SELECT COUNT(*) FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id
                   WHERE s.course_id = c.id AND s.is_published = 1 AND t.is_published = 1) AS topic_total,
                (SELECT COUNT(*) FROM topic_progress p JOIN course_topics t ON t.id = p.topic_id JOIN course_subjects s ON s.id = t.subject_id
                   WHERE p.user_id = e.user_id AND s.course_id = c.id AND s.is_published = 1 AND t.is_published = 1) AS topic_done
             FROM course_enrollments e JOIN courses c ON c.id = e.course_id
             JOIN disciplines d ON d.id = c.discipline_id JOIN users u ON u.id = c.teacher_id
             WHERE e.user_id = ? AND c.is_published = 1 ORDER BY e.id DESC',
            [$userId]
        );
    }

    /**
     * The topic a student should open next: the first unfinished topic of the course they worked on
     * most recently (or joined most recently), following the teacher's subject and topic order.
     */
    public static function nextTopicFor(int $userId): ?array
    {
        return Database::one(
            'SELECT t.id AS topic_id, t.title AS topic_title, s.id AS subject_id, s.title AS subject_title,
                    c.id AS course_id, c.title AS course_title, d.accent, d.short_name AS discipline_short
             FROM course_enrollments e
             JOIN courses c ON c.id = e.course_id AND c.is_published = 1
             JOIN disciplines d ON d.id = c.discipline_id
             JOIN course_subjects s ON s.course_id = c.id AND s.is_published = 1
             JOIN course_topics t ON t.subject_id = s.id AND t.is_published = 1
             LEFT JOIN topic_progress p ON p.topic_id = t.id AND p.user_id = e.user_id
             WHERE e.user_id = ? AND p.id IS NULL
             ORDER BY (SELECT MAX(p2.completed_at) FROM topic_progress p2
                         JOIN course_topics t2 ON t2.id = p2.topic_id JOIN course_subjects s2 ON s2.id = t2.subject_id
                        WHERE s2.course_id = c.id AND p2.user_id = e.user_id) DESC,
                      e.id DESC, s.sort_order, s.id, t.sort_order, t.id
             LIMIT 1',
            [$userId]
        );
    }

    /** How far a teacher (null = everyone, for admins) is with setting up courses: one number per step. */
    public static function setupCounts(?int $teacherId): array
    {
        $w = $teacherId === null ? '' : ' WHERE c.teacher_id = ' . (int)$teacherId;
        return Database::one(
            'SELECT
               (SELECT COUNT(*) FROM courses c' . $w . ') AS courses,
               (SELECT COUNT(*) FROM course_subjects s JOIN courses c ON c.id = s.course_id' . $w . ') AS subjects,
               (SELECT COUNT(*) FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id JOIN courses c ON c.id = s.course_id' . $w . ') AS topics,
               (SELECT COUNT(*) FROM course_materials m JOIN course_topics t ON t.id = m.topic_id JOIN course_subjects s ON s.id = t.subject_id JOIN courses c ON c.id = s.course_id' . $w . ') AS materials,
               (SELECT COUNT(*) FROM course_enrollments e JOIN courses c ON c.id = e.course_id' . $w . ') AS students'
        ) ?? [];
    }

    /** Topic and material counts for one course (for the course page step tracker). */
    public static function contentCounts(int $courseId): array
    {
        return Database::one(
            'SELECT
               (SELECT COUNT(*) FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id WHERE s.course_id = ?) AS topics,
               (SELECT COUNT(*) FROM course_materials m JOIN course_topics t ON t.id = m.topic_id JOIN course_subjects s ON s.id = t.subject_id WHERE s.course_id = ?) AS materials',
            [$courseId, $courseId]
        ) ?? ['topics' => 0, 'materials' => 0];
    }

    public static function create(int $teacherId, array $d): int
    {
        return Database::insert(
            'INSERT INTO courses (teacher_id, discipline_id, title, code, description, level, stream, join_code, is_published) VALUES (?,?,?,?,?,?,?,?,?)',
            [$teacherId, (int)$d['discipline_id'], trim($d['title']), trim($d['code'] ?? '') ?: null,
             trim($d['description'] ?? '') ?: null, self::level($d), self::stream($d), self::newJoinCode(), !empty($d['is_published']) ? 1 : 0]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            'UPDATE courses SET discipline_id=?, title=?, code=?, description=?, level=?, stream=?, is_published=?, mastery_gate=? WHERE id=?',
            [(int)$d['discipline_id'], trim($d['title']), trim($d['code'] ?? '') ?: null,
             trim($d['description'] ?? '') ?: null, self::level($d), self::stream($d), !empty($d['is_published']) ? 1 : 0, !empty($d['mastery_gate']) ? 1 : 0, $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM courses WHERE id = ?', [$id]);
    }

    public static function regenerateJoinCode(int $id): string
    {
        $code = self::newJoinCode();
        Database::execute('UPDATE courses SET join_code = ? WHERE id = ?', [$code, $id]);
        return $code;
    }

    /** 8 characters without look-alikes (0/O, 1/I/L), so codes can be read out in class. */
    private static function newJoinCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        } while (Database::value('SELECT 1 FROM courses WHERE join_code = ?', [$code]));
        return $code;
    }

    // ---- enrollment ----
    public static function findByJoinCode(string $code): ?array
    {
        return Database::one('SELECT * FROM courses WHERE join_code = ?', [strtoupper(trim($code))]);
    }

    public static function isEnrolled(int $courseId, int $userId): bool
    {
        return (bool)Database::value('SELECT 1 FROM course_enrollments WHERE course_id = ? AND user_id = ?', [$courseId, $userId]);
    }

    /** Returns false when the student was already enrolled. */
    public static function enroll(int $courseId, int $userId): bool
    {
        return Database::execute('INSERT IGNORE INTO course_enrollments (course_id, user_id) VALUES (?, ?)', [$courseId, $userId]) > 0;
    }

    public static function unenroll(int $courseId, int $userId): void
    {
        Database::execute('DELETE FROM course_enrollments WHERE course_id = ? AND user_id = ?', [$courseId, $userId]);
    }

    public static function students(int $courseId): array
    {
        return Database::all(
            'SELECT u.id, u.name, u.email, e.created_at AS enrolled_at,
                (SELECT COUNT(*) FROM topic_progress p JOIN course_topics t ON t.id = p.topic_id JOIN course_subjects s ON s.id = t.subject_id
                   WHERE p.user_id = u.id AND s.course_id = e.course_id) AS topics_done
             FROM course_enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? ORDER BY u.name',
            [$courseId]
        );
    }

    // ---- access rules (used by controllers and views) ----
    public static function canManage(array $course): bool
    {
        return Auth::hasRole('admin') || (Auth::hasRole('teacher') && (int)$course['teacher_id'] === Auth::id());
    }

    /** Owners and admins always; students only when enrolled in a published course. */
    public static function canView(array $course): bool
    {
        if (self::canManage($course)) return true;
        return Auth::hasRole('student') && (int)$course['is_published'] === 1 && self::isEnrolled((int)$course['id'], (int)Auth::id());
    }
}
