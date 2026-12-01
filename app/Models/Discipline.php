<?php
/** Academic categories (CSE, Medical, ...). Each one points at an exploration template. */
class Discipline
{
    public static function all(bool $activeOnly = false): array
    {
        return Database::all(
            'SELECT d.*, (SELECT COUNT(*) FROM courses c WHERE c.discipline_id = d.id) AS course_count FROM disciplines d'
            . ($activeOnly ? ' WHERE d.is_active = 1' : '') . ' ORDER BY d.sort_order, d.name'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM disciplines WHERE id = ?', [$id]);
    }

    public static function save(?int $id, array $d): int
    {
        $p = [trim($d['name']), trim($d['short_name'] ?? '') ?: null, $d['template'], strtolower($d['accent']),
              trim($d['description'] ?? '') ?: null, (int)($d['sort_order'] ?? 0), !empty($d['is_active']) ? 1 : 0];
        if ($id) {
            Database::execute('UPDATE disciplines SET name=?, short_name=?, template=?, accent=?, description=?, sort_order=?, is_active=? WHERE id=?', [...$p, $id]);
            return $id;
        }
        return Database::insert('INSERT INTO disciplines (name, short_name, template, accent, description, sort_order, is_active) VALUES (?,?,?,?,?,?,?)', $p);
    }

    /** Disciplines still used by a course cannot be deleted (deactivate them instead). */
    public static function delete(int $id): bool
    {
        if ((int)Database::value('SELECT COUNT(*) FROM courses WHERE discipline_id = ?', [$id]) > 0) return false;
        Database::execute('DELETE FROM disciplines WHERE id = ?', [$id]);
        return true;
    }
}
