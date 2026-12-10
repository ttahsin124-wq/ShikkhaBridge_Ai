<?php
class ProfileController extends Controller
{
    public function show(): void
    {
        $this->requireLogin();
        $tokens = Auth::hasRole('teacher', 'admin') ? McpToken::forUser((int)Auth::id()) : null;
        $this->view('profile', ['title' => 'My profile', 'errors' => $this->errors(), 'mcpTokens' => $tokens]);
    }

    /** A personal token for the teacher's own AI assistant (MCP). Shown once; only its hash is stored. */
    public function createMcpToken(): void
    {
        $this->requireRole('teacher', 'admin');
        $name = trim((string)($_POST['name'] ?? '')) ?: 'My AI assistant';
        $token = McpToken::create((int)Auth::id(), mb_substr($name, 0, 60), !empty($_POST['share_names']));
        $cmd = 'claude mcp add --transport http shikkhabridge ' . McpController::link('/mcp') . ' --header "Authorization: Bearer ' . $token . '" --scope user';
        $pre = fn(string $id, string $t) => '<div class="d-flex gap-2 align-items-start mt-2 mb-2"><pre id="' . $id . '" class="flex-grow-1 m-0 p-2 bg-body-tertiary rounded user-select-all" style="white-space:pre-wrap;word-break:break-all">'
            . e($t) . '</pre><button class="btn btn-sm btn-primary" type="button" data-copy="#' . $id . '">' . icon('copy') . ' Copy</button></div>';
        flash('info', '<strong>Your new AI connection</strong> (copy what you need now, it will not be shown again).<br>'
            . '<strong>Easiest: connector link</strong> for Claude on the web, desktop or phone. Paste it under Settings → Connectors → Add custom connector:' . $pre('mcp-link', McpController::link('/mcp/k/' . $token))
            . '<strong>Claude Desktop settings file</strong> (steps under "How to connect" below):' . $pre('mcp-desktop', self::desktopConfig($token))
            . '<strong>Claude Code:</strong> run this in a terminal:' . $pre('mcp-code', $cmd));
        $this->redirect('/profile#ai-connect');
    }

    /**
     * claude_desktop_config.json for this token. Claude Desktop's settings file runs local programs only, so the
     * mcp-remote helper (via Node.js) carries the requests to our server; the token sits in env to avoid spaces in args on Windows.
     */
    public static function desktopConfig(string $token): string
    {
        return json_encode(['mcpServers' => ['shikkhabridge' => [
            'command' => 'npx',
            'args' => ['-y', 'mcp-remote', McpController::link('/mcp'), '--header', 'Authorization:${SHIKKHABRIDGE_AUTH}'],
            'env' => ['SHIKKHABRIDGE_AUTH' => 'Bearer ' . $token],
        ]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function revokeMcpToken(int $id): void
    {
        $this->requireRole('teacher', 'admin');
        McpToken::revoke($id, (int)Auth::id());
        flash('success', 'Connection removed. That AI assistant can no longer read your classes.');
        $this->redirect('/profile#ai-connect');
    }

    /** Students 18+ switch AI on or off at any time; switching off stops AI straight away. */
    public function aiConsent(): void
    {
        $this->requireRole('student');
        $user = Auth::user();
        if (!empty($_POST['ai'])) {
            if (!Auth::isAdult($user)) $this->redirect('/profile');
            Consent::give((int)$user['id'], 'ai');
            flash('success', 'AI features are on. You can switch them off here at any time.');
        } else {
            Consent::withdraw((int)$user['id'], 'ai');
            flash('success', 'AI features are off. Your new questions and work will not be sent to the AI.');
        }
        $this->redirect('/profile#ai-consent');
    }

    /** Student adds or removes a parent/guardian phone; it is only shown to teachers while the guardian agrees. */
    public function guardianContact(): void
    {
        $this->requireRole('student');
        $id = (int)Auth::id();
        $raw = trim((string)($_POST['guardian_phone'] ?? ''));
        if ($raw === '') {
            User::setGuardianPhone($id, null);
            Consent::withdraw($id, 'contact');
            flash('success', 'Parent contact removed. Teachers can no longer see the number.');
            $this->redirect('/profile#guardian');
        }
        $phone = ParentContact::normalize($raw);
        $errors = [];
        if ($phone === null) $errors['guardian_phone'] = 'Enter a Bangladesh mobile number, for example 01712345678.';
        if (empty($_POST['agree_contact'])) $errors['agree_contact'] = 'Your parent or guardian must agree to be contacted.';
        if ($errors) $this->withErrors($errors, ['guardian_phone' => $raw], '/profile#guardian');
        User::setGuardianPhone($id, $phone);
        Consent::give($id, 'contact');
        flash('success', 'Saved. Your teachers can now contact your parent or guardian about your progress.');
        $this->redirect('/profile#guardian');
    }

    public function update(): void
    {
        $this->requireLogin();
        $user = Auth::user();
        $v = new Validator($_POST);
        $v->required('name', 'Name')->max('name', 100, 'Name')->max('bio', 500, 'Bio')->in('language_pref', ['bn', 'en'], 'Language');
        $errors = $v->errors;

        $dob = null;
        if ($user['role'] === 'student' && empty($user['date_of_birth']) && trim((string)($_POST['date_of_birth'] ?? '')) !== '') {
            $dob = User::validDob((string)$_POST['date_of_birth']);
            if ($dob === null) $errors['date_of_birth'] = 'Enter your real date of birth.';
        }

        [$avatar, $avatarError] = $this->handleAvatar($_FILES['avatar'] ?? null);
        if ($avatarError) $errors['avatar'] = $avatarError;
        if ($errors) $this->withErrors($errors, ['name' => $_POST['name'] ?? '', 'bio' => $_POST['bio'] ?? ''], '/profile');

        User::updateProfile((int)$user['id'], trim($_POST['name']), trim($_POST['bio'] ?? ''), $_POST['language_pref'], $avatar);
        if ($dob !== null) User::setDob((int)$user['id'], $dob);
        if ($avatar !== null && $user['avatar']) {
            $oldFile = APP_ROOT . '/public/uploads/avatars/' . basename($user['avatar']);
            if (is_file($oldFile)) @unlink($oldFile);
        }
        flash('success', 'Profile updated.');
        $this->redirect('/profile');
    }

    /** Returns [filename|null, error|null]. Checks size and real MIME type (not just the file extension). */
    private function handleAvatar(?array $file): array
    {
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed, please try again.'];
        if ($file['size'] > config('upload.max_size')) return [null, 'Photo must be 2 MB or smaller.'];

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = config('upload.types');
        if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return [null, 'Only JPG, PNG or WebP images are allowed.'];
        }
        $dir = APP_ROOT . '/public/uploads/avatars';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'Could not save the photo.'];
        return [$name, null];
    }

    public function changePassword(): void
    {
        $this->requireLogin();
        $user = Auth::user();
        $v = new Validator($_POST);
        $v->required('current_password', 'Current password')->required('new_password', 'New password')
          ->min('new_password', 8, 'New password')->password('new_password', 'New password')->matches('new_password_confirm', 'new_password', 'Password confirmation');
        $errors = $v->errors;
        if (!isset($errors['current_password']) && !password_verify((string)$_POST['current_password'], $user['password_hash'])) {
            $errors['current_password'] = 'Current password is wrong.';
        }
        if ($errors) $this->withErrors($errors, [], '/profile');

        User::updatePassword((int)$user['id'], password_hash($_POST['new_password'], PASSWORD_DEFAULT));
        flash('success', 'Password changed.');
        $this->redirect('/profile');
    }

    /** Fetch action: saves dark mode per user. */
    public function toggleTheme(): void
    {
        $this->requireLogin();
        $on = ($_POST['dark'] ?? '0') === '1';
        User::setDarkMode(Auth::id(), $on);
        $this->json(['ok' => true, 'dark' => $on]);
    }
}
