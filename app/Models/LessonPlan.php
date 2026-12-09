<?php
/**
 * Teacher-only lesson plan for one topic (students never see it). The AI only drafts;
 * a plan is stored when the teacher saves it after reading and editing.
 */
class LessonPlan
{
    public const MINUTES = [35, 40, 45, 60, 90];
    public const MAX_LEN = 20000;

    public static function forTopic(int $topicId): ?array
    {
        return Database::one('SELECT * FROM lesson_plans WHERE topic_id = ?', [$topicId]);
    }

    /** Saves (or replaces) the topic's plan; an empty body deletes it. */
    public static function save(int $topicId, int $teacherId, string $body, int $minutes, string $lang, string $source): void
    {
        $body = trim(str_replace("\r\n", "\n", mb_substr($body, 0, self::MAX_LEN)));
        if ($body === '') {
            Database::execute('DELETE FROM lesson_plans WHERE topic_id = ?', [$topicId]);
            return;
        }
        Database::execute(
            'INSERT INTO lesson_plans (topic_id, teacher_id, minutes, lang, body, source) VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), minutes = VALUES(minutes), lang = VALUES(lang), body = VALUES(body), source = VALUES(source)',
            [$topicId, $teacherId, in_array($minutes, self::MINUTES, true) ? $minutes : 40, $lang === 'bn' ? 'bn' : 'en', $body, $source === 'ai' ? 'ai' : 'manual']
        );
    }
}
