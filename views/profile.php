<h1 class="h3 mb-3">My profile</h1>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card"><div class="card-body p-4">
      <h2 class="h5 mb-3">Edit information</h2>
      <form method="post" action="<?= url('/profile') ?>" enctype="multipart/form-data" data-validate novalidate>
        <?= Csrf::field() ?>
        <div class="d-flex align-items-center gap-3 mb-3">
          <img src="<?= e(avatar_url($u = Auth::user())) ?>" alt="Your photo" class="rounded-circle" width="72" height="72" style="object-fit:cover">
          <div class="flex-grow-1">
            <label class="form-label" for="avatar">Profile photo (JPG, PNG or WebP, max 2 MB)</label>
            <input class="form-control" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-max-size="2097152">
            <?= err($errors, 'avatar') ?>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="name">Full name</label>
          <input class="form-control" id="name" name="name" required maxlength="100" value="<?= old('name', $u['name']) ?>">
          <?= err($errors, 'name') ?>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input class="form-control" value="<?= e($u['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label" for="language_pref">AI tutor language</label>
          <select class="form-select" id="language_pref" name="language_pref">
            <option value="bn" <?= $u['language_pref'] === 'bn' ? 'selected' : '' ?>>Bangla</option>
            <option value="en" <?= $u['language_pref'] === 'en' ? 'selected' : '' ?>>English</option>
          </select>
        </div>
        <?php if ($u['role'] === 'student'): ?>
          <div class="mb-3">
            <label class="form-label" for="date_of_birth">Date of birth</label>
            <?php if ($u['date_of_birth']): ?>
              <input class="form-control" id="date_of_birth" value="<?= e(date('j F Y', strtotime($u['date_of_birth']))) ?>" disabled>
              <div class="form-text"><?= Auth::isAdult($u) ? 'You can choose whether to use AI features below.' : 'AI features are off for you until you are 18.' ?> Ask an admin if your date of birth is wrong.</div>
            <?php else: ?>
              <input class="form-control" type="date" id="date_of_birth" name="date_of_birth" max="<?= date('Y-m-d') ?>" value="<?= old('date_of_birth') ?>">
              <div class="form-text">Needed for AI features, which are for students aged 18 or over. It can be set only once.</div>
            <?php endif; ?>
            <?= err($errors, 'date_of_birth') ?>
          </div>
        <?php endif; ?>
        <div class="mb-3">
          <label class="form-label" for="bio">About me</label>
          <textarea class="form-control" id="bio" name="bio" rows="3" maxlength="500"><?= old('bio', $u['bio'] ?? '') ?></textarea>
          <?= err($errors, 'bio') ?>
        </div>
        <button class="btn btn-primary" type="submit">Save changes</button>
      </form>
    </div></div>
    <?php if ($u['role'] === 'student'): $gOn = $u['guardian_phone'] && Consent::has((int)$u['id'], 'contact'); ?>
      <div class="card mt-4" id="guardian"><div class="card-body p-4">
        <h2 class="h5 mb-2">Parent or guardian contact</h2>
        <p class="small text-muted">Optional. If you add a number, your course teachers can call or message your parent or guardian when you need help (for example missed work). Only your teachers see it.</p>
        <form method="post" action="<?= url('/profile/guardian-contact') ?>">
          <?= Csrf::field() ?>
          <label class="form-label" for="guardian_phone">Mobile number</label>
          <input class="form-control" type="tel" id="guardian_phone" name="guardian_phone" inputmode="tel" maxlength="20" placeholder="01712345678" value="<?= e($_SESSION['old']['guardian_phone'] ?? ($gOn ? $u['guardian_phone'] : '')) ?>">
          <?= err($errors, 'guardian_phone') ?>
          <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" id="agree_contact" name="agree_contact" value="1" <?= $gOn ? 'checked' : '' ?>>
            <label class="form-check-label small" for="agree_contact">My parent or guardian agrees that my teachers may contact them about my studies.</label>
          </div>
          <?= err($errors, 'agree_contact') ?>
          <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary btn-sm" type="submit">Save</button>
            <?php if ($gOn): ?><button class="btn btn-outline-danger btn-sm" type="submit" name="guardian_phone" value="">Remove</button><?php endif; ?>
          </div>
        </form>
      </div></div>
    <?php endif; ?>
    <?php if ($u['role'] === 'student' && Auth::isAdult($u)): ?>
      <div class="card mt-4" id="ai-consent"><div class="card-body p-4">
        <h2 class="h5 mb-2">AI features</h2>
        <p class="small text-muted">When AI is on, your tutor questions and assignment work are sent to Google Gemini to give answers, hints and provisional grades. <a href="<?= url('/privacy') ?>">Read the privacy notice</a>.</p>
        <form method="post" action="<?= url('/profile/ai-consent') ?>">
          <?= Csrf::field() ?>
          <?php if (Auth::canUseAi($u)): ?>
            <p class="mb-2"><strong>AI is on.</strong></p>
            <button class="btn btn-outline-danger btn-sm" type="submit">Switch AI off</button>
          <?php else: ?>
            <p class="mb-2"><strong>AI is off.</strong></p>
            <input type="hidden" name="ai" value="1">
            <button class="btn btn-primary btn-sm" type="submit">I agree, switch AI on</button>
          <?php endif; ?>
        </form>
      </div></div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-body p-4">
      <h2 class="h5 mb-3">Change password</h2>
      <form method="post" action="<?= url('/profile/password') ?>" data-validate novalidate>
        <?= Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label" for="current_password">Current password</label>
          <input class="form-control" type="password" id="current_password" name="current_password" required>
          <?= err($errors, 'current_password') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="new_password">New password (8+ characters, a letter and a number)</label>
          <input class="form-control" type="password" id="new_password" name="new_password" required minlength="8" data-password>
          <?= err($errors, 'new_password') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="new_password_confirm">Confirm new password</label>
          <input class="form-control" type="password" id="new_password_confirm" name="new_password_confirm" required data-match="new_password">
          <?= err($errors, 'new_password_confirm') ?>
        </div>
        <button class="btn btn-outline-primary" type="submit">Change password</button>
      </form>
    </div></div>
  </div>
</div>

<?php if ($mcpTokens !== null): ?>
<div class="card mt-4" id="ai-connect"><div class="card-body p-4">
  <h2 class="h5 mb-1">Connect your AI assistant</h2>
  <p class="text-body-secondary mb-3">
    Ask an AI assistant like Claude about your classes in plain words. It sees only your own courses, and every request is listed below.
    <strong>It never publishes, grades or contacts anyone:</strong> everything it writes waits for you as a draft.
  </p>
  <div class="row g-3 mb-3 small">
    <?php foreach ([
      ['eye', 'It can read', 'Your courses and topics, class progress (who needs help and why), assignments and submissions.', 'Which students in my BFS course need help, and what are they getting wrong?'],
      ['edit', 'It can draft (you approve)', 'Assignments (hidden until you publish), feedback on submissions (filled into your feedback box) and quiz questions (marked Draft on the topic page).', 'Write feedback drafts for everyone who submitted the BFS assignment.'],
      ['check', 'It can record', 'A note on your follow-up log when you tell it what you did for a student. In 14 days Class progress asks whether it helped.', 'I talked to Student 47 after class, note it.'],
      ['sparkles', 'Ready-made prompts', 'Pick these from your assistant\'s prompt menu: Weekly class review, Prepare my next class, Draft feedback for an assignment.', 'Weekly class review for my Algorithm course.'],
    ] as [$ic, $h, $what, $ask]): ?>
      <div class="col-md-6">
        <div class="border rounded-3 p-3 h-100">
          <div class="fw-semibold mb-1"><?= icon($ic) ?> <?= e($h) ?></div>
          <div class="text-body-secondary"><?= e($what) ?></div>
          <div class="mt-2"><em>"<?= e($ask) ?>"</em></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="alert alert-warning py-2 small mb-3">
    The class data your assistant reads (student answers and scores, and names only if you tick the box below) is sent to that AI company. Only connect assistants you trust,
    and remove a connection here the moment you stop using it.
  </div>
  <form method="post" action="<?= url('/profile/mcp-tokens') ?>" class="row g-2 align-items-end mb-3">
    <?= Csrf::field() ?>
    <div class="col-sm-7">
      <label class="form-label" for="mcp-name">Name this connection</label>
      <input class="form-control" id="mcp-name" name="name" maxlength="60" placeholder="e.g. Claude on my laptop">
    </div>
    <div class="col-sm-5"><button class="btn btn-primary w-100" type="submit">Create connection token</button></div>
    <div class="col-12">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="mcp-names" name="share_names" value="1">
        <label class="form-check-label small" for="mcp-names">Show real student names to this assistant. If unchecked, students appear as "Student 61" (you see the same label next to each name in Class progress and Submissions).</label>
      </div>
    </div>
  </form>
  <p class="small mb-3">Server address: <code class="user-select-all"><?= e(McpController::link('/mcp')) ?></code></p>
  <?php if ($mcpTokens): ?>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th scope="col">Connection</th><th scope="col">Created</th><th scope="col">Last used</th><th scope="col">Student names</th><th scope="col">Requests</th><th scope="col"><span class="visually-hidden">Remove</span></th></tr></thead>
      <tbody>
      <?php foreach ($mcpTokens as $t): ?>
        <tr>
          <td><?= e($t['name']) ?></td>
          <td><?= e(date('j M Y', strtotime($t['created_at']))) ?></td>
          <td><?= $t['last_used_at'] ? e(date('j M Y, g:i a', strtotime($t['last_used_at']))) : 'Never' ?></td>
          <td><?= (int)$t['share_names'] ? 'Shown' : 'Hidden' ?></td>
          <td><?= (int)$t['calls'] ?></td>
          <td class="text-end">
            <form method="post" action="<?= url('/profile/mcp-tokens/' . (int)$t['id'] . '/revoke') ?>" onsubmit="return confirm('Remove this connection? The assistant will lose access immediately.')">
              <?= Csrf::field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <p class="text-body-secondary small mb-0">No assistant is connected yet.</p>
  <?php endif; ?>

  <h3 class="h6 mt-4 mb-2">How to connect</h3>
  <details class="border rounded-3 p-3 mb-2 small" open>
    <summary class="fw-semibold">Claude on the web, desktop or phone (connector link) — easiest</summary>
    <?php if (!is_https()): ?>
      <div class="alert alert-warning py-2 mt-2 mb-2">This needs ShikkhaBridge online with an <strong>https</strong> address, because Claude connects from the internet. On this computer (localhost) use Claude Desktop or Claude Code below.</div>
    <?php endif; ?>
    <ol class="mt-2 mb-0 ps-3 d-grid gap-1">
      <li>Above, name the connection and click <strong>Create connection token</strong>. Copy the <strong>connector link</strong> it shows.</li>
      <li>On <a href="https://claude.ai" target="_blank" rel="noopener">claude.ai</a> (or the Claude app) open <strong>Settings → Connectors → Add custom connector</strong>. Name it <em>ShikkhaBridge</em>, paste the link and click <strong>Add</strong>.</li>
      <li>In a new chat ask <em>"List my ShikkhaBridge courses"</em>. It works on every device where you use Claude.</li>
    </ol>
    <p class="mt-2 mb-0 text-body-secondary">The link works like a password: do not share it. If it leaks, click <strong>Remove</strong> above and create a new one.</p>
  </details>
  <details class="border rounded-3 p-3 mb-2 small">
    <summary class="fw-semibold">Claude Desktop with a settings file (works on localhost)</summary>
    <ol class="mt-2 mb-0 ps-3 d-grid gap-1">
      <li>Install <a href="https://claude.ai/download" target="_blank" rel="noopener">Claude Desktop</a> and sign in.</li>
      <li>Install <a href="https://nodejs.org/" target="_blank" rel="noopener">Node.js</a> (the LTS version, once). Claude Desktop uses it to reach ShikkhaBridge.</li>
      <li>Above, name the connection and click <strong>Create connection token</strong>. Copy the <strong>Claude Desktop</strong> settings it shows.</li>
      <li>In Claude Desktop open <strong>Settings → Developer → Edit Config</strong>. This opens the file <code>claude_desktop_config.json</code>.
        Paste the copied text so it replaces everything in the file (if the file already lists other servers, add only the <code>"shikkhabridge"</code> part inside <code>"mcpServers"</code>). Save the file.</li>
      <li>Quit Claude Desktop completely (on Windows: right-click its icon near the clock → Quit) and open it again.</li>
      <li><strong>Check it works:</strong> in a new chat ask <em>"List my ShikkhaBridge courses"</em> and allow the tool when asked.
        Ready-made prompts are under the <strong>+</strong> button → <strong>shikkhabridge</strong>. Back on this page, <em>Last used</em> and <em>Requests</em> go up.</li>
    </ol>
  </details>
  <details class="border rounded-3 p-3 small">
    <summary class="fw-semibold">Claude Code (terminal)</summary>
    <p class="mt-2 mb-1">Create a token above and run the <strong>Claude Code</strong> command it shows. Then check with <code>claude mcp list</code> (it should say <em>Connected</em>), start <code>claude</code> and ask <em>"List my ShikkhaBridge courses"</em>.</p>
  </details>
  <p class="small text-body-secondary mt-2 mb-0">Whatever the assistant drafts, you review and publish here in ShikkhaBridge: feedback on the grade page, quiz questions on the topic page, follow-ups in Class progress.</p>
</div></div>
<?php endif; ?>
