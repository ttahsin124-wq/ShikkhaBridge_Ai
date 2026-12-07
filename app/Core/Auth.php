<?php
class Auth
{
    public const ROLES = ['student', 'teacher', 'admin'];
    public const STATUSES = ['pending', 'active', 'suspended'];

    private static array|null|false $user = false;

    public static function user(): ?array
    {
        if (self::$user === false) {
            self::$user = isset($_SESSION['uid']) ? User::find((int)$_SESSION['uid']) : null;
            // a suspended (or not yet approved) account is signed out on its next request
            if (self::$user !== null && self::$user['status'] !== 'active') self::$user = null;
            if (self::$user === null) unset($_SESSION['uid']);
        }
        return self::$user;
    }

    /** Token-authenticated requests (MCP): act as this user for this request only; the session is not touched. */
    public static function actAs(array $user): void
    {
        self::$user = $user;
    }

    public const AI_MIN_AGE = 18;

    /**
     * May this user's own text or work be sent to the AI (Google Gemini)? Gemini's terms require users to be 18+.
     * Teachers and admins are adults; a student needs a date of birth showing 18 or older.
     */
    public static function canUseAi(?array $u = null): bool
    {
        $u ??= self::user();
        if ($u === null) return false;
        if ($u['role'] !== 'student') return true;
        return self::isAdult($u) && Consent::has((int)($u['id'] ?? 0), 'ai');
    }

    /** Student has a date of birth showing AI_MIN_AGE or over. */
    public static function isAdult(array $u): bool
    {
        return !empty($u['date_of_birth'])
            && (new DateTime($u['date_of_birth']))->diff(new DateTime('today'))->y >= self::AI_MIN_AGE;
    }

    public static function check(): bool { return self::user() !== null; }
    public static function id(): ?int { return self::user()['id'] ?? null; }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    /** Can the current user open this portal? Admins can open every portal. */
    public static function canUsePortal(string $portal): bool
    {
        return self::hasRole($portal, 'admin');
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // ---- login attempt limiting ----
    public static function tooManyAttempts(string $email): bool
    {
        $minutes = (int)config('lockout_minutes', 15);
        $count = (int)Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL ' . $minutes . ' MINUTE)',
            [strtolower($email)]
        );
        return $count >= (int)config('max_login_attempts', 5);
    }

    public static function recordFailure(string $email): void
    {
        Database::execute('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [strtolower($email), $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    public static function clearFailures(string $email): void
    {
        Database::execute('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]);
    }
}
