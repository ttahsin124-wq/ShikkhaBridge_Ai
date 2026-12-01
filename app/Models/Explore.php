<?php
/**
 * Course content tree: course -> subjects -> topics -> materials, plus per-student progress and topic discussion.
 * $all = true includes hidden items (for the course owner / admin); students only ever get published ones.
 */
class Explore
{
    // ---------- subjects ----------
    public static function subjects(int $courseId, bool $all = false, ?int $userId = null): array
    {
        $pub = $all ? '' : ' AND t.is_published = 1';
        return Database::all(
            'SELECT s.*,
                (SELECT COUNT(*) FROM course_topics t WHERE t.subject_id = s.id' . $pub . ') AS topic_count,
                (SELECT COUNT(*) FROM topic_progress p JOIN course_topics t ON t.id = p.topic_id
                   WHERE t.subject_id = s.id AND p.user_id = ?' . $pub . ') AS done_count
             FROM course_subjects s WHERE s.course_id = ?' . ($all ? '' : ' AND s.is_published = 1') . ' ORDER BY s.sort_order, s.id',
            [(int)$userId, $courseId]
        );
    }

    /** Subject together with its course and discipline/template info. */
    public static function subject(int $id): ?array
    {
        return Database::one(
            'SELECT s.*, c.teacher_id, c.title AS course_title, c.is_published AS course_published, c.id AS course_id,
                    d.name AS discipline_name, d.short_name AS discipline_short, d.template, d.accent, u.name AS teacher_name
             FROM course_subjects s JOIN courses c ON c.id = s.course_id JOIN disciplines d ON d.id = c.discipline_id
             JOIN users u ON u.id = c.teacher_id WHERE s.id = ?',
            [$id]
        );
    }

    public static function createSubject(int $courseId, string $title, string $summary, bool $published): int
    {
        $order = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_subjects WHERE course_id = ?', [$courseId]);
        return Database::insert(
            'INSERT INTO course_subjects (course_id, title, summary, sort_order, is_published) VALUES (?,?,?,?,?)',
            [$courseId, $title, $summary ?: null, $order, $published ? 1 : 0]
        );
    }

    public static function updateSubject(int $id, string $title, string $summary, int $order, bool $published): void
    {
        Database::execute('UPDATE course_subjects SET title=?, summary=?, sort_order=?, is_published=? WHERE id=?',
            [$title, $summary ?: null, $order, $published ? 1 : 0, $id]);
    }

    // ---------- topics ----------
    public static function topics(int $subjectId, bool $all = false, ?int $userId = null): array
    {
        $pubM = $all ? '' : ' AND m.is_published = 1';
        $rows = Database::all(
            'SELECT t.*,
                (SELECT COUNT(*) FROM course_materials m WHERE m.topic_id = t.id' . $pubM . ') AS material_count,
                (SELECT COUNT(*) FROM course_materials m WHERE m.topic_id = t.id AND m.type = "problem"' . $pubM . ') AS problem_count,
                (SELECT COUNT(*) FROM topic_progress p WHERE p.topic_id = t.id AND p.user_id = ?) AS is_done
             FROM course_topics t WHERE t.subject_id = ?' . ($all ? '' : ' AND t.is_published = 1') . ' ORDER BY t.sort_order, t.id',
            [(int)$userId, $subjectId]
        );
        return array_map([self::class, 'decodeMeta'], $rows);
    }

    public static function topic(int $id): ?array
    {
        $t = Database::one('SELECT * FROM course_topics WHERE id = ?', [$id]);
        return $t ? self::decodeMeta($t) : null;
    }

    private static function decodeMeta(array $t): array
    {
        $t['meta'] = json_decode((string)($t['meta'] ?? ''), true) ?: [];
        return $t;
    }

    public static function saveTopic(?int $id, int $subjectId, array $d, array $meta): int
    {
        $diff = in_array($d['difficulty'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $d['difficulty'] : 'beginner';
        $metaJson = $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null;
        $published = !empty($d['is_published']) ? 1 : 0;
        if ($id) {
            Database::execute(
                'UPDATE course_topics SET title=?, summary=?, difficulty=?, meta=?, sort_order=?, is_published=? WHERE id=?',
                [trim($d['title']), trim($d['summary'] ?? '') ?: null, $diff, $metaJson, (int)($d['sort_order'] ?? 0), $published, $id]
            );
            return $id;
        }
        $order = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_topics WHERE subject_id = ?', [$subjectId]);
        return Database::insert(
            'INSERT INTO course_topics (subject_id, title, summary, difficulty, meta, sort_order, is_published) VALUES (?,?,?,?,?,?,?)',
            [$subjectId, trim($d['title']), trim($d['summary'] ?? '') ?: null, $diff, $metaJson, $order, $published]
        );
    }

    // ---------- materials ----------
    public static function materials(int $topicId, bool $all = false): array
    {
        return Database::all(
            'SELECT m.*, u.name AS author FROM course_materials m LEFT JOIN users u ON u.id = m.created_by
             WHERE m.topic_id = ?' . ($all ? '' : ' AND m.is_published = 1') . ' ORDER BY m.sort_order, m.id',
            [$topicId]
        );
    }

    /** Latest materials across a whole subject (medical feed / business board). */
    public static function subjectFeed(int $subjectId, bool $all = false, int $limit = 30): array
    {
        $pub = $all ? '' : ' AND m.is_published = 1 AND t.is_published = 1';
        return Database::all(
            'SELECT m.*, t.title AS topic_title, t.id AS topic_id, t.meta AS topic_meta, u.name AS author
             FROM course_materials m JOIN course_topics t ON t.id = m.topic_id LEFT JOIN users u ON u.id = m.created_by
             WHERE t.subject_id = ?' . $pub . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int)$limit,
            [$subjectId]
        );
    }

    public static function material(int $id): ?array
    {
        return Database::one('SELECT * FROM course_materials WHERE id = ?', [$id]);
    }

    public static function saveMaterial(?int $id, int $topicId, int $userId, array $d): int
    {
        $diff = in_array($d['difficulty'] ?? '', ['easy', 'medium', 'hard'], true) ? $d['difficulty'] : null;
        $p = [trim($d['type']), trim($d['title']), trim($d['body'] ?? '') ?: null, trim($d['url'] ?? '') ?: null,
              trim($d['language'] ?? '') ?: null, $diff, (int)($d['sort_order'] ?? 0), !empty($d['is_published']) ? 1 : 0];
        if ($id) {
            Database::execute('UPDATE course_materials SET type=?, title=?, body=?, url=?, language=?, difficulty=?, sort_order=?, is_published=? WHERE id=?', [...$p, $id]);
            return $id;
        }
        return Database::insert(
            'INSERT INTO course_materials (type, title, body, url, language, difficulty, sort_order, is_published, topic_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [...$p, $topicId, $userId]
        );
    }

    // ---------- shared helpers ----------
    private const TABLES = ['subject' => 'course_subjects', 'topic' => 'course_topics', 'material' => 'course_materials'];

    public static function delete(string $kind, int $id): void
    {
        Database::execute('DELETE FROM ' . self::TABLES[$kind] . ' WHERE id = ?', [$id]);
    }

    /** Flip visibility; returns the new state. */
    public static function toggle(string $kind, int $id): bool
    {
        $t = self::TABLES[$kind];
        Database::execute("UPDATE $t SET is_published = 1 - is_published WHERE id = ?", [$id]);
        return (bool)Database::value("SELECT is_published FROM $t WHERE id = ?", [$id]);
    }

    /** Owning course id for a subject/topic/material, so every write can be permission-checked. */
    public static function courseIdOf(string $kind, int $id): ?int
    {
        $sql = match ($kind) {
            'subject' => 'SELECT course_id FROM course_subjects WHERE id = ?',
            'topic' => 'SELECT s.course_id FROM course_topics t JOIN course_subjects s ON s.id = t.subject_id WHERE t.id = ?',
            'material' => 'SELECT s.course_id FROM course_materials m JOIN course_topics t ON t.id = m.topic_id JOIN course_subjects s ON s.id = t.subject_id WHERE m.id = ?',
        };
        $v = Database::value($sql, [$id]);
        return $v === null ? null : (int)$v;
    }

    // ---------- progress ----------
    public static function setDone(int $userId, int $topicId, bool $done): void
    {
        if ($done) Database::execute('INSERT IGNORE INTO topic_progress (user_id, topic_id) VALUES (?, ?)', [$userId, $topicId]);
        else Database::execute('DELETE FROM topic_progress WHERE user_id = ? AND topic_id = ?', [$userId, $topicId]);
    }

    // ---------- discussion ----------
    public static function comments(int $topicId): array
    {
        return Database::all(
            'SELECT c.*, u.name, u.role, u.avatar FROM topic_comments c JOIN users u ON u.id = c.user_id
             WHERE c.topic_id = ? ORDER BY c.id ASC LIMIT 200',
            [$topicId]
        );
    }

    public static function addComment(int $topicId, int $userId, string $body): void
    {
        Database::insert('INSERT INTO topic_comments (topic_id, user_id, body) VALUES (?, ?, ?)', [$topicId, $userId, $body]);
    }

    public static function comment(int $id): ?array
    {
        return Database::one('SELECT * FROM topic_comments WHERE id = ?', [$id]);
    }

    public static function deleteComment(int $id): void
    {
        Database::execute('DELETE FROM topic_comments WHERE id = ?', [$id]);
    }
}
