<?php
// Default configuration. Override anything in config/config.local.php (not committed to Git).
// On a host such as Railway the settings come from environment variables (see docs/DEPLOY_RAILWAY.md);
// locally, with none set, the XAMPP defaults below are used.
$env = fn(string $k, string $default = ''): string => ($v = getenv($k)) !== false && $v !== '' ? $v : $default;
// One connection URL (Railway's MYSQL_URL, mysql://user:pass@host:port/db) wins over the separate MYSQL* variables.
$url = parse_url($env('MYSQL_URL', $env('DATABASE_URL'))) ?: [];
$url = !empty($url['host']) ? $url : [];
return [
    'app_name' => 'ShikkhaBridge AI',
    'db' => [
        'host' => $url['host'] ?? $env('MYSQLHOST', '127.0.0.1'),
        'port' => (int)($url['port'] ?? $env('MYSQLPORT', '3306')),
        'name' => isset($url['path']) && trim($url['path'], '/') !== '' ? trim($url['path'], '/') : $env('MYSQLDATABASE', 'shikkhabridge'),
        'user' => isset($url['user']) ? urldecode($url['user']) : $env('MYSQLUSER', 'root'),
        'pass' => isset($url['pass']) ? urldecode($url['pass']) : $env('MYSQLPASSWORD'),
        'charset' => 'utf8mb4',
    ],
    'gemini' => [
        'api_key' => $env('GEMINI_API_KEY'),   // leave empty to use mock AI answers
        'model' => 'gemini-3.5-flash',   // 2.0 / 2.5 are closed to new API keys; 3.8 was overloaded when tested
        'fallback_model' => 'gemini-3.5-flash-lite',   // used automatically when the main model is overloaded
        'question_model' => 'gemini-3.5-flash-lite',   // quiz drafts: fast (seconds), with the main model as backup
    ],
    // "Sign in with Google": create an OAuth client in the Google Cloud console (see docs/DEPLOY_RAILWAY.md); empty = button hidden
    'google' => [
        'client_id' => $env('GOOGLE_CLIENT_ID'),
        'client_secret' => $env('GOOGLE_CLIENT_SECRET'),
    ],
    'upload' => [
        'max_size' => 2 * 1024 * 1024,
        'types' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    ],
    // assignment submissions: stored in storage/submissions (never under public/), checked by real content type
    'assignments' => [
        'max_size' => 10 * 1024 * 1024,
        'types' => [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'text/plain' => 'txt',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/zip' => 'zip',
        ],
    ],
    'contact_email' => $env('CONTACT_EMAIL', 'hello@example.com'),   // shown in the Contact section of the landing page
    'per_page' => 10,
    'max_login_attempts' => 5,
    'lockout_minutes' => 15,
    'ai_requests_per_hour' => (int)$env('AI_REQUESTS_PER_HOUR', '30'),
    // No mail server: locally the reset link is shown on screen. On a public host (MYSQLHOST set) that would let anyone
    // reset anyone's password, so it is off there unless SHOW_RESET_LINK=true is set on purpose (a private demo).
    'show_reset_link' => $env('SHOW_RESET_LINK', ($env('MYSQLHOST') || $url) ? 'false' : 'true') === 'true',
];
