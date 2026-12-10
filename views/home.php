<?php
$signedIn = Auth::check();
$portalUrl = $signedIn ? url(portal_home(Auth::user())) : null;
$studentUrl = $portalUrl ?? url('/signup?as=student');
$teacherUrl = $portalUrl ?? url('/signup?as=teacher');
?>
<!-- ============ Hero ============ -->
<section class="hero" aria-labelledby="hero-title">
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-8">
        <span class="eyebrow hero-in"><span class="eyebrow-dot"></span> For schools and universities in Bangladesh</span>
        <h1 class="hero-title hero-in" id="hero-title" style="--delay:.08s">
          Learn at <span class="text-grad">your level.</span> Help the students who <span class="text-grad">need you.</span>
        </h1>
        <p class="hero-sub hero-in" style="--delay:.16s">
          ShikkhaBridge starts every student at the right topic, brings back what they forget and tells them exactly what to fix.
          Teachers see who needs help today and what to do about it, in Bangla or English.
        </p>
        <div class="d-flex flex-wrap gap-3 mt-4 hero-in" style="--delay:.24s">
          <?php if ($signedIn): ?>
            <a class="btn btn-primary btn-lg" href="<?= $portalUrl ?>">Go to my portal <?= icon('arrow-right') ?></a>
          <?php else: ?>
            <a class="btn btn-primary btn-lg" href="<?= $studentUrl ?>"><?= icon('cap') ?> I'm a student</a>
            <a class="btn btn-outline-secondary btn-lg" href="<?= $teacherUrl ?>"><?= icon('teacher') ?> I'm a teacher</a>
          <?php endif; ?>
        </div>
        <div class="hero-trust hero-in" style="--delay:.32s">
          <span><?= icon('check') ?> Free for students</span>
          <span><?= icon('check') ?> Works in any phone browser</span>
          <span><?= icon('check') ?> Teachers approve every AI draft</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ For students ============ -->
<section class="section" id="features" aria-labelledby="features-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <span class="eyebrow"><?= icon('cap') ?> For students</span>
      <h2 id="features-title">Always know <span class="text-grad">what to study next</span></h2>
      <p>No more guessing. Start where you really are, remember what you learn and get feedback you can act on.</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-7" data-reveal>
        <article class="glass feature-card feature-lg" data-tilt>
          <div class="d-flex align-items-center gap-3">
            <span class="icon-3d tone-cyan"><?= icon('target') ?></span>
            <span class="feature-tag">Your level</span>
          </div>
          <h3>Start at the right topic, not at page one</h3>
          <p>A short placement check finds what you already know. You start at the first topic you have not mastered, and the next one opens when you score 80% or more.</p>
          <div class="mastery" aria-hidden="true">
            <?php foreach ([['Fractions', 92, 'done'], ['Decimals', 85, 'done'], ['Percentages', 40, 'here'], ['Profit and loss', 0, 'next']] as [$topic, $pct, $state]): ?>
              <div class="mastery-row">
                <span><?= e($topic) ?></span>
                <span class="mastery-track"><span class="mastery-fill<?= $state === 'here' ? ' weak' : '' ?>" style="--v:<?= $pct ?>%"></span></span>
                <span class="text-end fw-semibold"><?= $state === 'here' ? '<span class="chip-weak">You are here</span>' : ($state === 'next' ? icon('lock') : $pct . '%') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </article>
      </div>
      <div class="col-lg-5" data-reveal style="--delay:.1s">
        <article class="glass feature-card feature-lg" data-tilt>
          <div class="d-flex align-items-center gap-3">
            <span class="icon-3d"><?= icon('history') ?></span>
            <span class="feature-tag">Today's review</span>
          </div>
          <h3>Questions you missed come back</h3>
          <p>Get a question wrong and it returns after 1, 3, 7 and 21 days, until you know it for good. A few minutes a day beats a night of cramming.</p>
          <div class="mock" aria-hidden="true">
            <div class="bubble bubble-ai"><strong>Today's review: 3 questions</strong><br>From Percentages and Decimals</div>
            <div class="bubble bubble-me">20% of 450 = 90</div>
            <div class="bubble bubble-ai"><strong>Correct!</strong> This one comes back in 7 days.</div>
          </div>
        </article>
      </div>

      <?php foreach ([
        ['edit', 'tone-indigo', 'Feedback that says what to fix', 'See what you did well, the first thing to fix and one clear next step. Then improve your work and submit it once more.'],
        ['book', 'tone-teal', 'All your assignments in one place', 'Due dates, your files (PDF, photo or document), grades and feedback for every course you join with a code.'],
        ['sparkles', 'tone-purple', 'An AI tutor that helps you think', 'Explanations in simple Bangla or English, with hints first so you still learn. For students 18 and over who turn it on.'],
        ['globe', 'tone-blue', 'Bangla or English, your choice', 'Use the language you understand best. Teachers can write lessons and plans in either.'],
      ] as $i => [$ic, $tone, $t, $d]): ?>
        <div class="col-md-6 col-lg-3" data-reveal style="--delay:<?= .05 * $i ?>s">
          <article class="glass feature-card" data-tilt>
            <span class="icon-3d <?= $tone ?>"><?= icon($ic) ?></span>
            <h3><?= e($t) ?></h3>
            <p><?= e($d) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ For teachers ============ -->
<section class="section" id="teachers" aria-labelledby="teachers-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <span class="eyebrow"><?= icon('teacher') ?> For teachers</span>
      <h2 id="teachers-title">Less paperwork, <span class="text-grad">more teaching</span></h2>
      <p>See who is falling behind before the exam, plan a class in minutes and keep the final say on everything AI suggests.</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-6" data-reveal>
        <article class="glass feature-card feature-lg" data-tilt>
          <div class="d-flex align-items-center gap-3">
            <span class="icon-3d tone-cyan"><?= icon('pulse') ?></span>
            <span class="feature-tag">Class progress</span>
          </div>
          <h3>Know who needs help today</h3>
          <p>Students who stopped coming, scored low or missed work are listed with the reason and a suggested next step. Log what you did, and after 14 days see whether it helped.</p>
          <div class="mock" aria-hidden="true">
            <div class="bubble bubble-ai"><strong>Rafi</strong> · missed 2 assignments<br>Suggested: call a parent</div>
            <div class="bubble bubble-ai"><strong>Mim</strong> · low scores in Percentages<br>Suggested: re-teach in a small group</div>
            <div class="bubble bubble-me">Done: re-taught on Sunday. Check again in 14 days.</div>
          </div>
        </article>
      </div>
      <div class="col-lg-6" data-reveal style="--delay:.1s">
        <article class="glass feature-card feature-lg" data-tilt>
          <div class="d-flex align-items-center gap-3">
            <span class="icon-3d"><?= icon('layers') ?></span>
            <span class="feature-tag">Lesson plans</span>
          </div>
          <h3>A lesson plan for your class in one click</h3>
          <p>Choose the class (6 to 12, SSC or HSC, or university) and the length. AI drafts the outcomes, a timed plan for a big class, an exit check and a board-style creative question. You edit it, then save.</p>
          <div class="mock" aria-hidden="true">
            <div class="bubble bubble-me">Class 9 (SSC) · Profit and loss · 40 minutes</div>
            <div class="bubble bubble-ai"><strong>Lesson flow</strong><br>5 min warm-up with a bazar price list<br>10 min worked example · 15 min pair work<br>5 min exit check</div>
          </div>
        </article>
      </div>

      <?php foreach ([
        ['users', 'tone-teal', 'Teach in level groups', 'Students are grouped by the topic they are working on, with a suggested activity for each group.'],
        ['message', 'tone-indigo', 'Reach parents in Bangla', 'Get a ready Bangla message for SMS or WhatsApp and a short call script. Only for families who agreed to be contacted.'],
        ['check', 'tone-purple', 'AI drafts, your decision', 'Quiz questions, feedback and grades from AI stay drafts until you approve them. Students can ask you to review an AI grade.'],
        ['key', 'tone-blue', 'Use your own AI assistant', 'Connect an assistant such as Claude to see class progress and draft assignments. It can read and draft, never publish.'],
      ] as $i => [$ic, $tone, $t, $d]): ?>
        <div class="col-md-6 col-lg-3" data-reveal style="--delay:<?= .05 * $i ?>s">
          <article class="glass feature-card" data-tilt>
            <span class="icon-3d <?= $tone ?>"><?= icon($ic) ?></span>
            <h3><?= e($t) ?></h3>
            <p><?= e($d) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ How it works ============ -->
<section class="section" id="how" aria-labelledby="how-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <span class="eyebrow"><?= icon('layers') ?> How it works</span>
      <h2 id="how-title">Ready in <span class="text-grad">one class period</span></h2>
      <p>Three steps. Students need only a phone and the course code.</p>
    </div>
    <div class="row g-4 g-lg-5 steps">
      <?php foreach ([
        ['The teacher creates a course', 'Pick the department and class level, add topics and materials, or draft a lesson plan with AI. An admin approves new teacher accounts first.'],
        ['Students join with a code', 'They take a short placement check and start at the topic that fits them. Then they learn, check themselves and submit work.'],
        ['Everyone knows what comes next', "Students get today's review and clear feedback. The teacher sees who needs help, the level groups and what to do."],
      ] as $i => [$t, $d]): ?>
        <div class="col-lg-4 step" data-reveal style="--delay:<?= .12 * $i ?>s">
          <div class="step-orb"><?= $i + 1 ?></div>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ At a glance ============ -->
<section class="section-sm" aria-label="ShikkhaBridge at a glance">
  <div class="container">
    <div class="glass glow-border stats-band" data-reveal>
      <div class="row g-4">
        <div class="col-6 col-md-3 stat"><div class="stat-value text-grad" data-count="<?= (int)$stats['departments'] ?>"><?= (int)$stats['departments'] ?></div><div class="stat-label">Departments</div></div>
        <div class="col-6 col-md-3 stat"><div class="stat-value text-grad">6–12</div><div class="stat-label">Classes, plus university</div></div>
        <div class="col-6 col-md-3 stat"><div class="stat-value text-grad">80%</div><div class="stat-label">Unlocks the next topic</div></div>
        <div class="col-6 col-md-3 stat"><div class="stat-value text-grad">2</div><div class="stat-label">Languages: Bangla and English</div></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ About ============ -->
<section class="section" id="about" aria-labelledby="about-title">
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6 order-lg-2" data-reveal>
        <span class="eyebrow"><?= icon('cap') ?> About us</span>
        <h2 class="mt-3 mb-3" id="about-title" style="font-size:clamp(1.9rem,3.6vw,2.75rem);font-weight:700;line-height:1.12">
          Built for <span class="text-grad">classrooms in Bangladesh</span>
        </h2>
        <p class="text-body-secondary fs-5 mb-0">Big classes, students at very different levels and families who are hard to reach. ShikkhaBridge uses what works in real classrooms: teaching at the right level, regular review and clear feedback. AI saves time; the teacher stays in charge.</p>
        <ul class="value-list">
          <li><span class="icon-3d sm"><?= icon('globe') ?></span><div><h3>Made for local classes</h3><p>Class 6 to 12 on the national curriculum (SSC and HSC), and university departments.</p></div></li>
          <li><span class="icon-3d sm tone-cyan"><?= icon('teacher') ?></span><div><h3>Teachers in charge</h3><p>Teachers approve every AI draft, and an admin checks every new teacher account.</p></div></li>
          <li><span class="icon-3d sm tone-teal"><?= icon('shield') ?></span><div><h3>Safe by default</h3><p>Clear consent, AI only for students 18 and over, and parents contacted only when the family agreed. <a href="<?= url('/privacy') ?>">Privacy notice</a></p></div></li>
        </ul>
      </div>
      <div class="col-lg-6 order-lg-1" data-reveal style="--delay:.1s">
        <div class="layers" aria-hidden="true">
          <div class="layer layer-1 glass">
            <div class="layer-row mb-3"><span class="icon-3d sm tone-indigo"><?= icon('history') ?></span><strong>Today's review</strong><span class="ms-auto small text-body-secondary">3 questions</span></div>
            <div class="layer-line w-100 mb-2"></div><div class="layer-line w-75"></div>
          </div>
          <div class="layer layer-2 glass">
            <div class="layer-row mb-3"><span class="icon-3d sm tone-cyan"><?= icon('chart') ?></span><strong>Class progress</strong><span class="ms-auto chip-weak">3 need help</span></div>
            <div class="progress mb-2"><div class="progress-bar" style="width:78%"></div></div>
            <div class="progress"><div class="progress-bar bg-danger" style="width:35%"></div></div>
          </div>
          <div class="layer layer-3 glass glow-border">
            <div class="layer-row"><span class="icon-3d sm"><?= icon('sparkles') ?></span><div><strong>Suggested step</strong><div class="small text-body-secondary">Re-teach Percentages to 4 students in a small group</div></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ FAQ ============ -->
<section class="section pt-0" id="faq" aria-labelledby="faq-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <span class="eyebrow"><?= icon('message') ?> Questions</span>
      <h2 id="faq-title">Good to <span class="text-grad">know</span></h2>
    </div>
    <div class="row justify-content-center">
      <div class="col-lg-9 d-grid gap-3" data-reveal>
        <?php foreach ([
          ['Do students pay anything?', "No. Students sign up for free and join their teacher's course with a code."],
          ['Can students under 18 use it?', "Yes. Courses, the placement check, Today's review, assignments and feedback work for everyone. Only the AI tutor and AI grading need the student to be 18 or over and to turn AI on."],
          ['Does it follow the national curriculum?', 'Each course is set to a level: Class 6 to 12 (SSC or HSC) or university. AI lesson plans and questions are written for that level, and the teacher checks them before students see anything.'],
          ['How do I join as a teacher?', 'Sign up as a teacher. An admin checks and approves your account, then you can create courses.'],
          ['What happens to my data?', 'It is used only to run your classes. The privacy notice explains what we store, who can see it and how to remove it.'],
        ] as [$q, $a]): ?>
          <details class="glass faq-item">
            <summary><?= e($q) ?></summary>
            <p><?= e($a) ?></p>
          </details>
        <?php endforeach; ?>
        <p class="text-center small text-body-secondary mb-0"><a href="<?= url('/privacy') ?>">Read the privacy notice</a></p>
      </div>
    </div>
  </div>
</section>

<!-- ============ CTA + Contact ============ -->
<section class="section pt-0" id="contact" aria-labelledby="contact-title">
  <div class="container">
    <div class="glass glow-border cta-panel" data-reveal>
      <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-7">
          <h2 id="contact-title" style="font-size:clamp(1.9rem,3.6vw,2.6rem);font-weight:700;line-height:1.15">Ready to <span class="text-grad">get started?</span></h2>
          <p class="text-body-secondary fs-5 mt-3 mb-4">Students: create a free account and join your teacher's course. Teachers: sign up, and your first course can be ready today.</p>
          <div class="d-flex flex-wrap gap-3">
            <?php if ($signedIn): ?>
              <a class="btn btn-primary btn-lg" href="<?= $portalUrl ?>">Go to my portal <?= icon('arrow-right') ?></a>
            <?php else: ?>
              <a class="btn btn-primary btn-lg" href="<?= $studentUrl ?>"><?= icon('cap') ?> I'm a student</a>
              <a class="btn btn-outline-secondary btn-lg" href="<?= $teacherUrl ?>"><?= icon('teacher') ?> I'm a teacher</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="glass p-4 d-grid gap-4">
            <div class="contact-item">
              <span class="icon-3d sm"><?= icon('mail') ?></span>
              <div><div class="fw-bold">Contact us</div><a href="mailto:<?= e(config('contact_email')) ?>"><?= e(config('contact_email')) ?></a></div>
            </div>
            <div class="contact-item">
              <span class="icon-3d sm tone-cyan"><?= icon('users') ?></span>
              <div><div class="fw-bold">Schools</div><span class="text-body-secondary small">Want ShikkhaBridge for your whole school? Email us and we will help you set it up.</span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
