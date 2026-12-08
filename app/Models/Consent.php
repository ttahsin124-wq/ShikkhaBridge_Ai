<?php
/** Consent history: rows are never edited except to mark them withdrawn, so we keep a record of what was agreed and when. */
class Consent
{
    public const VERSION = '2026-12.3';   // bump when the privacy notice changes

    public static function give(int $userId, string $kind): void
    {
        if (!self::has($userId, $kind)) {
            Database::insert('INSERT INTO consents (user_id, kind, version) VALUES (?, ?, ?)', [$userId, $kind, self::VERSION]);
        }
    }

    public static function withdraw(int $userId, string $kind): void
    {
        Database::execute('UPDATE consents SET withdrawn_at = NOW() WHERE user_id = ? AND kind = ? AND withdrawn_at IS NULL', [$userId, $kind]);
    }

    public static function has(int $userId, string $kind): bool
    {
        return (bool)Database::value('SELECT 1 FROM consents WHERE user_id = ? AND kind = ? AND withdrawn_at IS NULL LIMIT 1', [$userId, $kind]);
    }
}
