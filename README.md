# ShikkhaBridge AI

A web platform where students get an AI tutor (Bangla or English), quizzes that find weak topics, study groups and teacher resources, split into a **student portal**, a **teacher portal** and an **admin portal**.
Built with PHP 8.1+ (OOP, mini MVC), MySQL, Bootstrap 5, vanilla JavaScript (Fetch) and Chart.js.

**Live site:** https://shikkhabridgeai-production.up.railway.app

**Deploying online (Railway):** see [docs/DEPLOY_RAILWAY.md](docs/DEPLOY_RAILWAY.md) for the steps and every environment variable.

## Setup (XAMPP / any PHP + MySQL server)

1. Copy the `shikkhabridge` folder into `htdocs` (XAMPP) and start Apache and MySQL. Enable `mod_rewrite` (default in XAMPP) and the `curl` and `fileinfo` PHP extensions.
2. Create the database and tables: import `sql/schema.sql`, then `sql/seed.sql` (phpMyAdmin > Import).
   Upgrading a database made before the portals existed? Import `sql/migrate_portals.sql` once instead (renames `mentor` to `teacher` and adds `users.status`).
   Upgrading a database made before courses existed? Import `sql/migrate_explore.sql` once (adds the course / exploration tables and the default disciplines; existing data is untouched).
   Also import `sql/migrate_ai_questions.sql`, `sql/migrate_insights.sql`, `sql/migrate_assignments.sql`, `sql/migrate_ai_grading.sql`, `sql/migrate_mcp.sql`, `sql/migrate_review_requests.sql`, `sql/migrate_age.sql`, `sql/migrate_consent.sql`, `sql/migrate_review_queue.sql`, `sql/migrate_resubmit.sql`, `sql/migrate_followups.sql`, `sql/migrate_levels.sql`, `sql/migrate_guardian_contact.sql`, `sql/migrate_curriculum.sql`, `sql/migrate_lesson_cache.sql` and `sql/migrate_feedback_draft.sql` once if your database is older than those features.
   Optional demo content (a DSA, a Medical and a Business course): `php scripts/seed_explore_demo.php teacher@example.com`.
3. Put your database login in `config/config.local.php`:
   ```php
   <?php
   return [
       'db' => ['user' => 'root', 'pass' => ''],
       'gemini' => ['api_key' => 'YOUR_GEMINI_KEY'],  // free key from https://aistudio.google.com/ ; leave empty for demo answers
   ];
   ```
4. Create your admin account: `php scripts/create_admin.php "Your Name" you@example.com "StrongPassword123"`
5. Open `http://localhost/shikkhabridge/public/` in your browser.

Make sure `storage/` and `public/uploads/avatars/` are writable.

## Portals and roles

Login and signup have a **Student / Teacher** switch (`/login?as=teacher`). After login each role lands in its own portal with its own menu.
A student cannot log in through the teacher tab (and the other way round); admins can log in from either tab.

| Portal | URL | Who | What |
|---|---|---|---|
| Student | `/student/...` | `student` (and admins) | Dashboard with progress chart and weak topics, quizzes (`/student/quiz`), quiz history and CSV |
| Teacher | `/teacher/...` | `teacher` (and admins) | Dashboard showing where students struggle on the teacher's questions, my resources (add/edit/delete), question bank |
| Admin | `/admin/...` | `admin` | Approves teacher signups, suspends/reactivates accounts, changes roles, creates accounts, filters users by role, opens either portal |
| Shared | `/resources`, `/groups`, `/ai`, `/profile` | any logged-in user | Resource library, study groups, AI tutor, profile |

- **Students** sign up and start right away.
- **Teachers** sign up with status `pending` and cannot log in until an admin approves them (Admin dashboard or Users > Pending approval). An admin can also create a teacher account directly, which is active immediately.
- **Suspended** accounts are signed out on their next request and cannot log in.
- `/dashboard` still works and forwards each user to their own portal.

## Design system

A dark navy, glassmorphism theme with violet and cyan accents, layered over Bootstrap 5 (`public/assets/css/style.css`, sections 1 to 10).

- **Tokens** for both themes live at the top of the stylesheet (`--sb-*`, plus Bootstrap's `--bs-*` overrides), so every existing page picks up the look. Guests always see the dark theme; signed-in users can switch with the sun/moon button.
- **Layouts**: `views/layout.php` takes a `$shell` of `landing`, `auth` or `app` (default). The landing page (`views/home.php`) and auth pages (`views/auth/*`, `views/partials/auth_visual.php`) use full-width shells.
- **3D, used sparingly**: the hero scene (CSS 3D book, SVG graduation cap, AI core with orbit rings, floating glass cards), tilt-on-hover cards (`data-tilt`), layered cards in About, and 3D icon tiles (`.icon-3d`).
- **Motion**: reveal on scroll (`data-reveal`), count-up stats (`data-count`), animated progress bars, cross-page view transitions. Everything respects `prefers-reduced-motion`, and content stays visible without JavaScript.
- **Icons**: an inline SVG sprite (`views/partials/icons.php`), rendered with `icon('name')`.
- Landing-page testimonials are sample copy: replace them with real feedback before launch. Set `contact_email` in your config.

## Advanced features built

Admin dashboard, Chart.js charts, CSV export, password reset with one-time token, profile photo upload with type/size checks, separate student/teacher/admin portals with role-based login and teacher approval, CSRF tokens, login attempt limits, password strength rules (8+ characters with a letter and a number, checked in the browser and on the server), strict session cookies and security headers, dark mode saved per user, and a small JSON API used by Fetch (`/api/...`).

## Reaching parents

43% of households have no internet, but nearly every family has a phone. A student can add a parent or guardian's mobile number on their profile, with a tick that the guardian agrees to be contacted (`consents.kind = 'contact'`; removing the number withdraws it). On the class-progress page, a flagged student's card then shows **Contact parent**: a ready message in Bangla built from the student's flags (fixed template, no AI, e.g. "… ২টি অ্যাসাইনমেন্ট জমা দেয়নি"), SMS / WhatsApp / Call buttons that open the teacher's own phone, and a short call script. The app never sends anything itself. The teacher logs the contact as a follow-up, so the 14-day check shows whether it helped (`ParentContact`).

## Lesson plans for the course level

Each course has a **level** (Class 6–12 on the NCTB national curriculum, with SSC/HSC marked, or University) and, for Class 9–12, a **group** (Science, Business Studies or Humanities). A course without a level shows a "Set this course's level" notice to its teacher. The AI question generator and the lesson planner write for that level instead of assuming university students (`Course::audience`).

On a topic's teacher page, **Lesson plan → Draft with AI** writes a plan for a 35–90 minute class from the topic's own materials (`LessonPlanner`): learning outcomes, low-cost materials, a timed lesson flow built around pair and group work for 40–60 students, tasks for students who are behind or ahead, an exit check with answers, a homework task, and either a board-style **creative question (CQ)** with marking points (school levels) or an exam-style question (university). English or Bangla. Nothing is saved until the teacher reads, edits and presses Save (`lesson_plans`, one per topic). Plans are for teachers only and have a Print button. Only topic material is sent to Gemini, never student data. The same request (same material, level, length, language and focus) is answered from a saved draft for 30 days at no AI cost (`ai_drafts`); pressing Draft with AI again when the box has text asks for a new version.

## Teaching at the right level

A course's published topics, in the teacher's order, form a path. A topic is mastered at 80%+ on its best "Check yourself" (or, with no questions, when marked done). A student's level is the first topic they have not mastered (`Level`).

- Students see "Your level" on the course page, and can take a short **placement check** (up to 2 questions per topic) so they start at the right place instead of at topic 1. Placement answers are graded like normal checks, so misses also go to the review queue.
- Teachers see **level groups** on the class-progress page: students grouped by the topic they are on, with a suggested group activity.
- Optional **mastery gate** (course settings): later topics open only after the earlier ones are mastered; a student opening a locked topic is sent to the one they need first.

## From "needs help" to action

Each reason on the class-progress "Needs attention" list (inactive, never opened, low check scores, behind the class, missed assignments) comes with a suggested step (`Insights::SUGGEST`). The teacher logs what they did (called, messaged, talked in person, contacted a parent) with a short note (`student_followups`). After 14 days the page asks "did it help?": it shows whether the student is still flagged, and the teacher closes the follow-up as helped or not. The page also shows how many follow-ups helped in the last 90 days.

## Feedback that says what to fix

AI feedback (the provisional AI check and the teacher's AI draft) starts with one real strength, then lists the 1 to 3 most important fixes as "what is missing, why it matters, next step". Each rubric row that lost marks ends with a "Next step". For calculations, proofs, code and algorithm traces the AI names the first wrong step, not only the final answer.

A teacher can switch on **"Students can improve and resubmit once after feedback"** for an assignment. A student with a grade then sees "Improve and resubmit". The first version (answer, file, grade, feedback) is kept and shown to the teacher next to the new one, and the AI check on the second attempt says which earlier points are now fixed.

## Spaced review

When a student misses a question in a topic's "Check yourself", it goes into their review queue (`review_items`). It comes back on the dashboard ("Today's review", `/student/review`) after 1 day; each right answer pushes it to 3, 7, then 21 days, and a right answer after that removes it. A wrong answer starts it again at 1 day. Only questions from published topics in courses the student is still enrolled in are shown (`Review`).

## Privacy and consent

- Plain privacy notice in English and Bangla at `/privacy`, linked from signup and every footer.
- Signup records consent (`consents` table): everyone accepts the notice; students under 18 need a parent/guardian to agree; students 18+ choose whether to switch AI on.
- AI runs for a student only if they are 18+ **and** have AI switched on. They can switch it off on their profile at any time (`Auth::canUseAi`).
- `php scripts/retention_cleanup.php` deletes old logs (failed logins and reset links after 30 days, MCP logs after a year). Run it daily.
- Admin guide (data map, user requests, breach response): `docs/PRIVACY_OPERATIONS.md`.

## Real-world rules in the code

- Weak topic rule: a topic with accuracy below 60% after at least 3 answers is recommended for revision (`Quiz::weakTopics`).
- Study group seat limit: an owner cannot approve more members than `max_members`, checked inside a transaction (`Group::approve`).
- One join request per student per group (UNIQUE key on `group_members`).

## Folder map

```
public/       web root: index.php (front controller), assets, uploads
app/Core/     Database, Router, Controller, Auth, Csrf, Validator
app/Models/   User, Resource, Quiz, Group, Catalog (all SQL, prepared statements)
app/Controllers/  one controller per area (StudentController, TeacherController, AdminController = portal homes)
app/Services/ GeminiService (AI)
views/        PHP templates (Bootstrap); views/student, views/teacher, views/admin per portal
sql/          schema.sql, seed.sql, migrate_portals.sql, dbdiagram.dbml
```

## Courses & subject exploration

Teachers create **courses** under an academic **discipline** (CSE, SWE, Medical, Business, EEE, ...), add **subjects**, split them into **topics**, and attach **materials** (explanations, code, practice problems, case studies, research, links...). Students join a course with its 8-character join code (or the teacher adds them by email) and explore each subject in a learning space built for its discipline.

```
Discipline (admin)  ->  Course (teacher, join code)  ->  Subject  ->  Topic  ->  Materials
                                     |                                  |
                            course_enrollments                 topic_progress, topic_comments
```

- **One controller, many interfaces.** `ExploreController` loads a subject, reads its discipline's `template` and renders that template's views. There are no per-subject pages.
- **Template registry:** `app/Services/ExploreTemplates.php` defines each interface: material types, extra topic fields (stored as JSON in `course_topics.meta`), page sections and views.
  - `algorithm`: programming lab with complexity tables, step-by-step visualizers (sorting, searching, stack, queue), code blocks and practice problems.
  - `medical`: clinical reference layout with a specialty strip, content-type tabs, lead story, A–Z topic index, key-points boxes and case studies.
  - `business`: module roadmap, key concepts and a case & framework board.
  - `general`: clean default for any other discipline.
- **Adding a discipline** that reuses an existing interface: Admin > Disciplines, no code needed.
- **Adding a new interface:** add an entry to the registry, optionally `views/explore/<key>/subject.php` / `topic.php` (missing views fall back to `general`), and a `.xp-<key>` block in `public/assets/css/explore.css`.
- **Access:** course teacher and admins manage everything and preview hidden items. Students see only published courses they are enrolled in, and only published subjects, topics and materials.

## Assignments

Teachers open a course > **Assignments** to post work with instructions, an optional deadline (Bangladesh time), points and an optional rubric (`Label | points` per line, rows must add up to the total). Students see assignments on the course page and a **Due soon** card on their home page, submit a typed answer and/or one file (PDF, Office, text, image or zip, max 10 MB) and can update it until it is graded; work after the deadline is marked late or refused, as the teacher chooses.

Teachers grade each submission with the rubric and written feedback. **Draft with AI** pre-fills feedback and rubric scores from the typed answer (never from files); nothing is saved until the teacher presses Save. Uploaded files are stored in `storage/submissions/` (outside `public/`, random names) and are only downloadable by the student who sent them, the course teacher and admins.


## Connect your AI assistant (MCP)

ShikkhaBridge is an [MCP](https://modelcontextprotocol.io) server, so a teacher can ask their own AI assistant about their classes in plain language ("Which BFS students need help, and what are they getting wrong?") instead of clicking through pages and pasting data into a chatbot.

1. As a teacher, open **My profile > Connect your AI assistant** and create a connection token (shown once; only its hash is stored).
2. **Easiest (site online over https):** copy the **connector link** shown with the token (`https://<your-site>/mcp/k/<token>`) and paste it in Claude under **Settings → Connectors → Add custom connector**. No terminal or settings file; works on web, desktop and phone. The link is the password: remove the connection on the profile page if it leaks.
3. Or connect a client to `http://localhost/shikkhabridge/public/mcp` with header `Authorization: Bearer <token>`. For Claude Code the profile page shows the exact command:
   `claude mcp add --transport http shikkhabridge http://localhost/shikkhabridge/public/mcp --header "Authorization: Bearer <token>"`

What the assistant can do:

| Group | Tools | Where the teacher sees the result |
|---|---|---|
| **Read** | `list_my_courses`, `list_topics`, `class_progress`, `list_assignments`, `list_submissions`, `get_submission` | (answers in the chat) |
| **Draft** (teacher approves) | `create_assignment` | Hidden assignment draft, published by the teacher |
| | `draft_feedback` | Pre-filled in the feedback box on the grade page, marked "Draft from your AI assistant"; the student sees nothing until the teacher saves the grade |
| | `draft_questions` | Quiz questions marked **Draft** on the topic page, with a **Publish drafts** button |
| **Record** | `log_followup` | Class progress follow-up log; after 14 days the page asks whether it helped |
| **Prompts** | `weekly_class_review`, `prepare_next_class`, `feedback_round` | Ready-made jobs in the assistant's prompt menu that chain the tools above |
| **Resources** | `shikkha://course/{id}/syllabus`, `shikkha://assignment/{id}/rubric` | Read-only context: topics with summaries and key points, assignment instructions and rubric |

All drafts also wait in one place: **Teacher dashboard > AI drafts** (`/teacher/drafts`) lists hidden assignments, draft quiz questions and feedback drafts with preview, **Publish** and **Discard**, and every draft tool returns an `all_drafts_inbox` link to it.

Tool results also return `structuredContent` (the same JSON as the text), and `class_progress`, `list_submissions` and `list_topics` page long lists with `offset` / `limit` (default 50, max 100; pass `paging.next_offset` back to get the next page).

Every call runs as that teacher through the same course permission checks as the website, is logged (`mcp_calls`, 300 calls/hour per token), and the token can be removed at any time. Students appear as "Student 61" unless the teacher opts in to real names for that token, student-written text is marked untrusted (capped, invisible characters removed), and student emails, parent phone numbers and uploaded files are never sent. No MCP tool may send messages or publish anything. Over the internet, serve the site over HTTPS before using tokens.
