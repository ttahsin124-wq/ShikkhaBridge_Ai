<?php
/** "Sign in with Google" (OAuth 2.0 authorization code flow). Off unless GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set. */
class GoogleAuth
{
    public static function enabled(): bool
    {
        return config('google.client_id') !== '' && config('google.client_secret') !== '';
    }

    /** Must match an "Authorized redirect URI" in the Google Cloud console exactly. */
    public static function redirectUri(): string
    {
        return (is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('/auth/google/callback');
    }

    public static function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);
    }

    /** Swap the code for the user's verified name and email, or null if anything is wrong. */
    public static function profile(string $code): ?array
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => config('google.client_id'),
                'client_secret' => config('google.client_secret'),
                'redirect_uri' => self::redirectUri(),
                'grant_type' => 'authorization_code',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $token = json_decode((string)$raw, true)['id_token'] ?? '';
        return self::claims($token, time());
    }

    /**
     * Read the ID token. It came straight from Google's token endpoint over TLS, so Google's docs allow
     * skipping the signature check; we still check who issued it, who it is for, expiry and a verified email.
     */
    public static function claims(string $idToken, int $now): ?array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) return null;
        $c = json_decode((string)base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (!is_array($c)
            || !in_array($c['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($c['aud'] ?? '') !== config('google.client_id')
            || (int)($c['exp'] ?? 0) < $now
            || ($c['email_verified'] ?? false) !== true
            || !filter_var($c['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return ['email' => strtolower($c['email']), 'name' => mb_substr(trim($c['name'] ?? '') ?: strstr($c['email'], '@', true), 0, 100)];
    }
}
