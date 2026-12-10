<?php $isTeacher = $portal === 'teacher'; ?>
<section class="auth-wrap">
  <div class="container">
    <div class="auth-panel glass-strong row g-0">
      <div class="col-lg-6 d-none d-lg-block">
        <?php $visual = [
            'title' => 'One more step.',
            'text' => 'Google has confirmed your email. Tell us who you are so we can set up the right portal for you.',
            'points' => ['No password to remember', 'Free for every student', 'Teacher accounts are checked by an admin'],
        ]; require APP_ROOT . '/views/partials/auth_visual.php'; ?>
      </div>
      <div class="col-lg-6">
        <div class="auth-form">
          <a class="auth-back" href="<?= url('/signup') ?>"><?= icon('arrow-left') ?> Back</a>
          <h1 class="auth-title">Finish signing up</h1>
          <p class="text-body-secondary mb-4">Signing up as <strong><?= e($google['name']) ?></strong> (<?= e($google['email']) ?>).</p>

          <form method="post" action="<?= url('/signup/google') ?>" data-validate data-role-form novalidate>
            <?= Csrf::field() ?>
            <fieldset class="mb-4">
              <legend class="form-label">Choose your role</legend>
              <div class="row g-2">
                <div class="col-6">
                  <input class="btn-check" type="radio" name="portal" id="role-student" value="student" <?= !$isTeacher ? 'checked' : '' ?>>
                  <label class="role-card" for="role-student">
                    <span class="icon-3d sm"><?= icon('cap') ?></span>
                    <span class="role-name">Student</span>
                    <span class="role-desc">Learn at your level and get clear feedback</span>
                    <span class="role-check"><?= icon('check') ?></span>
                  </label>
                </div>
                <div class="col-6">
                  <input class="btn-check" type="radio" name="portal" id="role-teacher" value="teacher" <?= $isTeacher ? 'checked' : '' ?>>
                  <label class="role-card" for="role-teacher">
                    <span class="icon-3d sm tone-cyan"><?= icon('teacher') ?></span>
                    <span class="role-name">Teacher</span>
                    <span class="role-desc">Create courses and see who needs help</span>
                    <span class="role-check"><?= icon('check') ?></span>
                  </label>
                </div>
              </div>
              <div class="role-note" data-role-show="teacher" <?= $isTeacher ? '' : 'hidden' ?>>
                <?= icon('shield') ?><span>Teacher accounts are reviewed by an admin. You can sign in as soon as yours is approved.</span>
              </div>
            </fieldset>

            <div class="mb-3" data-role-show="student" <?= $isTeacher ? 'hidden' : '' ?>>
              <label class="form-label" for="date_of_birth">Date of birth</label>
              <input class="form-control" type="date" id="date_of_birth" name="date_of_birth" max="<?= date('Y-m-d') ?>" autocomplete="bday" value="<?= old('date_of_birth') ?>">
              <div class="form-text">AI features are for students aged 18 or over. This can't be changed later.</div>
              <?= err($errors, 'date_of_birth') ?>
            </div>

            <div class="mb-4 small">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="agree_privacy" name="agree_privacy" value="1" required>
                <label class="form-check-label" for="agree_privacy">I have read the <a href="<?= url('/privacy') ?>" target="_blank">privacy notice</a> and agree to it.</label>
              </div>
              <?= err($errors, 'agree_privacy') ?>
              <div data-role-show="student" <?= $isTeacher ? 'hidden' : '' ?>>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="agree_guardian" name="agree_guardian" value="1">
                  <label class="form-check-label" for="agree_guardian"><strong>Under 18?</strong> My parent or guardian has read the privacy notice and agrees I can use ShikkhaBridge.</label>
                </div>
                <?= err($errors, 'agree_guardian') ?>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="agree_ai" name="agree_ai" value="1">
                  <label class="form-check-label" for="agree_ai"><strong>18 or over?</strong> Switch on AI features: my tutor questions and assignment work may be sent to Google Gemini. Optional, and I can switch it off later.</label>
                </div>
              </div>
            </div>

            <button class="btn btn-primary btn-lg w-100" type="submit">
              <span data-role-text data-student="Create student account" data-teacher="Request teacher account"><?= $isTeacher ? 'Request teacher account' : 'Create student account' ?></span> <?= icon('arrow-right') ?>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
