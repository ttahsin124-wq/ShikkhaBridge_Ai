<?php
/** Multiple-choice questions attached to one course topic ("Check yourself" on the topic page). */
class TopicQuestion
{
    public const MAX_PER_TOPIC = 60;

    public static function forTopic(int $topicId, bool $all = false): array
    {
        return Database::all(
            'SELECT * FROM topic_questions WHERE topic_id = ?' . ($all ? '' : ' AND is_published = 1') . ' ORDER BY id',
            [$topicId]
        );
    }

    public static function count(int $topicId): int
    {
        return (int)Database::value('SELECT COUNT(*) FROM topic_questions WHERE topic_id = ?', [$topicId]);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM topic_questions WHERE id = ?', [$id]);
    }

    /** Saves already-cleaned questions in one transaction; returns how many were stored. Drafts stay hidden from students. */
    public static function createMany(int $topicId, int $userId, array $rows, bool $published = true): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($rows as $q) {
                Database::insert(
                    'INSERT INTO topic_questions (topic_id, created_by, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, source, is_published)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [$topicId, $userId, $q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'],
                     $q['correct_option'], $q['explanation'] !== '' ? $q['explanation'] : null, $q['source'] === 'ai' ? 'ai' : 'manual', $published ? 1 : 0]
                );
            }
            $pdo->commit();
            return count($rows);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Makes every draft question of a topic visible to students; returns how many. */
    public static function publishDrafts(int $topicId): int
    {
        return Database::execute('UPDATE topic_questions SET is_published = 1 WHERE topic_id = ? AND is_published = 0', [$topicId]);
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM topic_questions WHERE id = ?', [$id]);
    }

    /** Teacher material for a topic, flattened into plain text the AI can read. */
    public static function sourceText(array $topic, array $materials): string
    {
        $parts = [];
        if (!empty($topic['summary'])) $parts[] = 'Summary: ' . $topic['summary'];
        foreach (['key_points' => 'Key points', 'time_avg' => 'Average time complexity', 'time_worst' => 'Worst-case time complexity', 'space' => 'Space complexity', 'specialty' => 'Specialty', 'area' => 'Functional area'] as $k => $label) {
            if (!empty($topic['meta'][$k]) && is_string($topic['meta'][$k])) $parts[] = $label . ': ' . $topic['meta'][$k];
        }
        foreach ($materials as $m) {
            $body = trim((string)$m['body']);
            if ($body === '' && $m['type'] !== 'problem') continue;   // a bare link tells the AI nothing
            $parts[] = '## ' . $m['title'] . ($m['type'] === 'code' && $m['language'] ? ' (' . $m['language'] . ' code)' : '') . "\n" . $body;
        }
        return implode("\n\n", $parts);
    }
}
