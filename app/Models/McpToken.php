<?php
/**
 * Personal tokens that let a teacher's own AI assistant call the MCP endpoint as that teacher.
 * Only the SHA-256 hash is stored; the plain token is shown once when it is created.
 */
class McpToken
{
    public const CALLS_PER_HOUR = 300;

    /** @return string the plain token, to show the teacher once */
    public static function create(int $userId, string $name, bool $shareNames = false): string
    {
        $plain = 'sbmcp_' . bin2hex(random_bytes(24));
        Database::insert('INSERT INTO mcp_tokens (user_id, name, token_hash, share_names) VALUES (?, ?, ?, ?)',
            [$userId, $name, hash('sha256', $plain), $shareNames ? 1 : 0]);
        return $plain;
    }

    public static function forUser(int $userId): array
    {
        return Database::all(
            'SELECT t.id, t.name, t.created_at, t.last_used_at, t.share_names,
                (SELECT COUNT(*) FROM mcp_calls c WHERE c.token_id = t.id) AS calls
             FROM mcp_tokens t WHERE t.user_id = ? AND t.revoked_at IS NULL ORDER BY t.id DESC',
            [$userId]
        );
    }

    public static function revoke(int $id, int $userId): void
    {
        Database::execute('UPDATE mcp_tokens SET revoked_at = NOW() WHERE id = ? AND user_id = ? AND revoked_at IS NULL', [$id, $userId]);
    }

    /** The live token row joined with its active teacher/admin owner, or null. */
    public static function findActive(string $plain): ?array
    {
        if (!preg_match('/^sbmcp_[a-f0-9]{48}$/', $plain)) return null;
        return Database::one(
            "SELECT t.id AS token_id, t.share_names, u.* FROM mcp_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.revoked_at IS NULL AND u.status = 'active' AND u.role IN ('teacher', 'admin')",
            [hash('sha256', $plain)]
        );
    }

    /** Logs the call; false when the token went over its hourly limit. */
    public static function logCall(int $tokenId, string $tool): bool
    {
        $recent = (int)Database::value('SELECT COUNT(*) FROM mcp_calls WHERE token_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$tokenId]);
        if ($recent >= self::CALLS_PER_HOUR) return false;
        Database::insert('INSERT INTO mcp_calls (token_id, tool) VALUES (?, ?)', [$tokenId, mb_substr($tool, 0, 60)]);
        Database::execute('UPDATE mcp_tokens SET last_used_at = NOW() WHERE id = ?', [$tokenId]);
        return true;
    }
}
