<?php
function config(string $key, $default = null)
{
    $val = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) return $default;
        $val = $val[$part];
    }
    return $val;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function base_path(): string
{
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }

/** True on HTTPS, also behind a proxy (e.g. Railway) that ends TLS and says so in X-Forwarded-Proto. */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}
/** Public asset URL with ?v=<modified time>, so browsers fetch a new copy as soon as the file changes. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $mtime = @filemtime(APP_ROOT . '/public/assets/' . $path);
    return url('assets/' . $path) . ($mtime ? '?v=' . $mtime : '');
}

function flash(?string $type = null, ?string $msg = null): array
{
    if ($type !== null && $msg !== null) {
        $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
        return [];
    }
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function old(string $key, $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function paginate(int $total, ?int $perPage = null): array
{
    $perPage = $perPage ?: (int)config('per_page', 10);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'perPage' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $q = $_GET;
    $html = '<nav aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $q['page'] = $i;
        $active = $i === $p['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}

/** Where each role lands after logging in. */
function portal_home(?array $user): string
{
    return match ($user['role'] ?? '') {
        'admin' => '/admin',
        'teacher' => '/teacher',
        'student' => '/student',
        default => '/',
    };
}

function format_date(?string $d): string { return $d ? date('d M Y, H:i', strtotime($d)) : ''; }

function option_letters(): array { return ['A', 'B', 'C', 'D']; }

/** Renders a server-side validation message under a form field. */
function err(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}

/** Inline SVG icon from the sprite in views/partials/icons.php. */
function icon(string $name, string $class = ''): string
{
    return '<svg class="ic' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"/></svg>';
}

/** Brand mark: a bridge arc joining two learners, under an AI spark. */
function logo_svg(int $size = 34): string
{
    return '<svg class="sb-logo" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" aria-hidden="true" focusable="false">'
        . '<rect width="32" height="32" rx="9" fill="url(#sb-grad)"/>'
        . '<rect x=".5" y=".5" width="31" height="31" rx="8.5" fill="none" stroke="rgba(255,255,255,.28)"/>'
        . '<path d="M6.5 22.5c3.2-7.4 15.8-7.4 19 0" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
        . '<path d="M11 22.5v-3.2M16 22.5v-5.1M21 22.5v-3.2" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".85"/>'
        . '<path d="M16 5.5l1.1 2.6 2.6 1.1-2.6 1.1L16 12.9l-1.1-2.6-2.6-1.1 2.6-1.1z" fill="#fff"/>'
        . '</svg>';
}

function avatar_url(?array $user): string
{
    return !empty($user['avatar']) ? url('uploads/avatars/' . rawurlencode($user['avatar'])) : asset('img/avatar.svg');
}

// ---------- Exploration helpers ----------

/**
 * Teacher-written text to safe HTML. Everything is escaped first, then a small Markdown subset is applied:
 * ```code fences```, ## / ### headings, "- " lists, `inline code` and **bold**. Blank lines split paragraphs.
 */
function rich_text(?string $text): string
{
    $text = str_replace("\r\n", "\n", (string)$text);
    $blocks = [];
    // pull code fences out first so nothing inside them is formatted
    // (random marker per call, so text typed by a user can never pose as a placeholder)
    $tok = 'XP' . bin2hex(random_bytes(6));
    $text = preg_replace_callback('/```([a-z0-9+#-]*)\n(.*?)```/is', function ($m) use (&$blocks, $tok) {
        $lang = $m[1] !== '' ? ' data-lang="' . e($m[1]) . '"' : '';
        $blocks[] = '<pre class="xp-code"' . $lang . '><code>' . e(rtrim($m[2], "\n")) . '</code></pre>';
        return "\n\n$tok" . (count($blocks) - 1) . "\n\n";
    }, $text);
    $ph = '/^' . $tok . '(\d+)$/';

    $inline = function (string $s): string {
        $s = e($s);
        $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
        return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    };

    $html = '';
    foreach (preg_split('/\n{2,}/', trim($text)) as $para) {
        $lines = explode("\n", trim($para));
        $buf = [];
        $list = [];
        $flush = function () use (&$buf, &$list, &$html) {
            if ($buf) { $html .= '<p>' . implode('<br>', $buf) . '</p>'; $buf = []; }
            if ($list) { $html .= '<ul>' . implode('', $list) . '</ul>'; $list = []; }
        };
        foreach ($lines as $line) {
            if (preg_match($ph, $line, $m)) { $flush(); $html .= $blocks[(int)$m[1]]; }
            elseif (preg_match('/^(#{2,3})\s+(.+)$/', $line, $m)) { $flush(); $tag = strlen($m[1]) === 2 ? 'h3' : 'h4'; $html .= "<$tag>" . $inline($m[2]) . "</$tag>"; }
            elseif (preg_match('/^\s*[-*]\s+(.+)$/', $line, $m)) { if ($buf) { $html .= '<p>' . implode('<br>', $buf) . '</p>'; $buf = []; } $list[] = '<li>' . $inline($m[1]) . '</li>'; }
            else { if ($list) { $html .= '<ul>' . implode('', $list) . '</ul>'; $list = []; } $buf[] = $inline($line); }
        }
        $flush();
    }
    return $html;
}

/** Plain-text excerpt of teacher text (markdown markers stripped). */
function excerpt(?string $text, int $len = 160): string
{
    $t = preg_replace(['/```.*?```/s', '/[`*#>-]+/', '/\s+/'], [' ', '', ' '], (string)$text);
    $t = trim($t);
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len)) . '…' : $t;
}

/** Lines of a textarea field as a clean list. */
function lines_of(?string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string)$text)), 'strlen'));
}

/** Inline style that hands the discipline colour to the explore CSS (validated hex only). */
function accent_style(?string $hex): string
{
    $hex = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$hex) ? $hex : '#4a6fb5';
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return "--xp-accent: $hex; --xp-accent-rgb: $r, $g, $b;";
}

function difficulty_badge(?string $d): string
{
    if (!$d) return '';
    $tone = ['beginner' => 'easy', 'easy' => 'easy', 'intermediate' => 'medium', 'medium' => 'medium', 'advanced' => 'hard', 'hard' => 'hard'][$d] ?? 'easy';
    return '<span class="xp-diff xp-diff-' . $tone . '">' . e(ucfirst($d)) . '</span>';
}

/** Estimated reading time for a block of text. */
function read_minutes(?string $text): int
{
    return max(1, (int)round(str_word_count(strip_tags((string)$text)) / 200));
}

/** Escapes a short line of text and shows `backticked` parts as inline code (quiz questions, options). */
function inline_code(?string $text): string
{
    return preg_replace('/`([^`]+)`/', '<code>$1</code>', e($text));
}

/** "Due in 2 days", "Due in 5 hours", "Overdue by 3 days", "No deadline" (Asia/Dhaka, like everything else). */
function due_label(?string $due): string
{
    if (!$due) return 'No deadline';
    $diff = strtotime($due) - time();
    $abs = abs($diff);
    $span = $abs >= 86400 ? (int)round($abs / 86400) . ' day' . ((int)round($abs / 86400) === 1 ? '' : 's')
          : ($abs >= 3600 ? (int)round($abs / 3600) . ' hour' . ((int)round($abs / 3600) === 1 ? '' : 's')
          : max(1, (int)round($abs / 60)) . ' min');
    return $diff >= 0 ? 'Due in ' . $span : 'Overdue by ' . $span;
}

/** A student's status on one assignment row (Assignment::forCourse with a user id): [label, css modifier]. */
function assignment_status(array $a): array
{
    if ($a['my_grade'] !== null) return ['Graded ' . (int)$a['my_grade'] . '/' . (int)$a['max_points'], 'graded'];
    if ($a['my_submission_id']) return [(int)$a['my_is_late'] ? 'Submitted late' : 'Submitted', (int)$a['my_is_late'] ? 'late' : 'submitted'];
    if ($a['due_at'] && strtotime($a['due_at']) < time()) return [(int)$a['allow_late'] ? 'Overdue' : 'Missed', 'missing'];
    if ($a['due_at'] && strtotime($a['due_at']) - time() < 2 * 86400) return [due_label($a['due_at']), 'due-soon'];
    return [$a['due_at'] ? due_label($a['due_at']) : 'Open', 'open'];
}
