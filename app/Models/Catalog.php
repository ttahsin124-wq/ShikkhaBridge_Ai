<?php
class Catalog
{
    public const SUBJECT_MAX = 100;

    /** All subjects, or only those with quiz topics (so the quiz menu has no empty subjects). */
    public static function subjects(bool $withTopics = false): array
    {
        return Database::all('SELECT * FROM subjects s' . ($withTopics ? ' WHERE EXISTS (SELECT 1 FROM topics t WHERE t.subject_id = s.id)' : '') . ' ORDER BY name');
    }

    /** Subjects that have at least one study group (the group list's filter). */
    public static function groupSubjects(): array
    {
        return Database::all('SELECT s.* FROM subjects s WHERE EXISTS (SELECT 1 FROM study_groups g WHERE g.subject_id = s.id) ORDER BY s.name');
    }

    /** Names to suggest when creating a group: every subject, plus the subjects of the teacher's own courses. */
    public static function suggestions(int $userId): array
    {
        $names = array_merge(array_column(self::subjects(), 'name'), array_column(Database::all(
            'SELECT DISTINCT cs.title FROM course_subjects cs JOIN courses c ON c.id = cs.course_id WHERE c.teacher_id = ?', [$userId]), 'title'));
        $names = array_values(array_unique(array_map(fn($n) => mb_substr(trim($n), 0, self::SUBJECT_MAX), $names)));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return $names;
    }

    /** Subject by name (case-insensitive, extra spaces ignored); created when $create is true and it does not exist yet. */
    public static function subjectByName(string $name, bool $create): ?array
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '') return null;
        $s = Database::one('SELECT * FROM subjects WHERE name = ?', [$name]);   // the column's collation ignores case
        if ($s || !$create) return $s;
        Database::execute('INSERT IGNORE INTO subjects (name) VALUES (?)', [$name]);   // IGNORE: two teachers adding it at once
        return Database::one('SELECT * FROM subjects WHERE name = ?', [$name]);
    }

    public static function topics(): array
    {
        return Database::all('SELECT t.*, s.name AS subject_name FROM topics t JOIN subjects s ON s.id = t.subject_id ORDER BY s.name, t.name');
    }

    public static function subject(int $id): ?array
    {
        return Database::one('SELECT * FROM subjects WHERE id=?', [$id]);
    }
}
