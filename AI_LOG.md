# 🤖 AI_LOG — How AI helped build ShikkhaBridge AI

This log records, for every big feature, **what I asked the AI**, **what it gave me**, and **what I changed and why**.

- **Coding assistant:** Claude (Claude Code) as a pair programmer.
- **AI inside the product:** Google Gemini (tutor, question drafts, lesson plans, grading).
- **Language:** many prompts were written in Bangla; they are translated into English here.
- **Sources:** prompts from early December are summarised from my notes and commit messages; the later ones are close to what I typed.
- **Rule I followed:** AI writes a first version → I run it, test it as a teacher and as a student → I change what is wrong, unsafe or hard to use.

---

## 📋 Summary

| # | Feature | My most important change |
|---|---------|--------------------------|
| 1 | [Project scaffold](#1-project-scaffold-mini-mvc-router-database) | Secrets moved out of Git; settings from environment variables |
| 2 | [Login and signup](#2-login-signup-and-hashed-passwords) | Login limits made configurable |
| 3 | [Quiz and weak topics](#3-quiz-and-weak-topic-recommendation) | Threshold kept as one named constant |
| 4 | [Gemini service](#4-gemini-service-ai-tutor-backend) | Retry + backup model; AI only for 18+ |
| 5 | [AI tutor guardrails](#5-ai-tutor-guardrails) | Hints instead of answers; distress messages never sent to AI |
| 6 | [AI question generator](#6-ai-quiz-question-generator) | Drafts only; clear message instead of "Leave site?" |
| 7 | [Class progress dashboard](#7-class-progress-dashboard) | "Needs attention" turned into actions + follow-up |
| 8 | [Assignments and AI grading](#8-assignments-and-ai-auto-grading) | AI grade is provisional; teacher confirms |
| 9 | [Teaching at the right level](#9-teaching-at-the-right-level) | Topic counts only when all its questions are answered |
| 10 | [Spaced review](#10-spaced-review) | Missed questions return after 1, 3, 7, 21 days |
| 11 | [Privacy and consent](#11-privacy-age-and-consent) | Guardian consent for under-18s |
| 12 | [MCP server](#12-mcp-server-teachers-own-ai-assistant) | Student names hidden; student text marked untrusted |
| 13 | [Railway deployment](#13-docker-and-railway-deployment) | One MYSQL_URL; secure cookie behind the proxy |
| 14 | [Google sign-in](#14-google-sign-in) | Extra page to choose role |
| 15 | [Interactive visuals](#15-interactive-visuals-per-discipline) | Several visuals per medical topic |
| 16 | [Study groups](#16-study-groups-any-subject-teacher-adds-students) | Students can start a group on any subject |
| 17 | [AI drafts inbox](#17-ai-drafts-inbox) | One page for every AI draft |
| 18 | [Connector link](#18-mcp-connector-link) | Fixed a router bug; keys hidden from logs |

---

## 1. Project scaffold (mini MVC, router, database)

- **Prompt:** "Help me build ShikkhaBridge AI with plain PHP OOP, MySQL, Bootstrap and the Gemini API."
- **What the AI gave me:** a front controller (`public/index.php`), `Router`, `Database` (PDO), `Auth`, `Csrf`, `Validator`, and the first models, controllers and views.
- **What I changed and why:**
  - Moved passwords and API keys into `config/config.local.php`, which is **git-ignored**, so secrets never reach GitHub.
  - Later made every setting readable from **environment variables** (`f068069`), so the same code runs on my laptop and on Railway.
- **Files:** `app/Core/*`, `public/index.php`, `config/config.php`

## 2. Login, signup and hashed passwords

- **Prompt:** "Add login and signup for students, teachers and admins, with safe passwords."
- **What the AI gave me:** `password_hash()` / `password_verify()`, and a lockout after **5 failed logins in 15 minutes** (`login_attempts` table).
- **What I changed and why:**
  - Made both numbers **configurable** (`max_login_attempts`, `lockout_minutes`) instead of hard-coded, so an admin can tune them without editing code.
  - Teachers start as `pending` until an admin approves them, so not anyone can create courses.
- **Files:** `app/Core/Auth.php`, `app/Controllers/AuthController.php`

## 3. Quiz and weak-topic recommendation

- **Prompt:** "After a practice quiz, tell the student which topics are weak."
- **What the AI gave me:** a SQL query that groups answers by topic and flags topics below **60% accuracy after at least 3 answers**.
- **What I changed and why:**
  - Kept the 60% rule as one named constant, `Quiz::WEAK_THRESHOLD`, so it is easy to explain and change.
  - The practice menu lists **only subjects that have topics**, so students never open an empty quiz (`9799a7a`).
- **Files:** `app/Models/Quiz.php`, `app/Controllers/QuizController.php`

## 4. Gemini service (AI tutor backend)

- **Prompt:** "Connect the AI tutor to Gemini with cURL."
- **What the AI gave me:** `GeminiService` with cURL, mock answers when there is no API key, and a per-hour limit.
- **What I changed and why:**
  - Gemini was often busy (HTTP 429/503) during testing. I added a **retry plan**: try again after 2 s, then use a **backup model** twice. A real error, like a bad key, fails at once because retrying cannot help.
  - Turned on **JSON mode** for drafts and grading, so the answer is always valid JSON, not prose.
  - Added **file attachments** (PDF/images) so the grader can read uploaded work.
  - Gemini's terms require users to be **18+**, so `Auth::canUseAi()` turns AI off for younger students (`99faa66`).
- **Files:** `app/Services/GeminiService.php`, `app/Core/Auth.php`

## 5. AI tutor guardrails

- **Prompt:** "The AI tutor should help students learn, not just give homework answers."
- **What the AI gave me:** a tutor prompt that explains concepts in Bangla or English.
- **What I changed and why (`efa0183`):**
  - Homework questions get **the first step and a guiding question**, not the final answer, so students still learn.
  - Pasted assignment text is recognised; the tutor gives only one hint.
  - Messages about self-harm or abuse (English, Bangla, Banglish) are **never sent to the AI**. The student gets a caring reply with helplines **1098** and **999**. A chatbot should not handle a crisis alone.
  - The student's message is treated as a question, so it cannot change the tutor's rules.
- **Files:** `app/Controllers/AiController.php`, `views/ai/index.php`

## 6. AI quiz question generator

- **Prompt:** "Let teachers generate quiz questions with AI for a topic."
- **What the AI gave me:** a generator that returns multiple-choice questions with answers and explanations.
- **What I changed and why:**
  - Questions come back as **drafts** that the teacher keeps, edits or removes; nothing is saved automatically. The teacher must check every question before students see it.
  - My prompt: *"Why does it say 'Leave site?' after I click Add in the 'add a question by hand' part?"* Unsaved AI drafts made the browser show its "Leave site?" warning, which confused teachers. I changed it to a clear message that says how many drafts are unsaved (`346a97b`).
- **Files:** `app/Services/QuestionGenerator.php`, `public/assets/js/ai-questions.js`

## 7. Class progress dashboard

- **Prompt:** "Show the teacher which students need help."
- **What the AI gave me:** a dashboard with completion, scores and a "needs attention" list (`9d70aa4`).
- **What I changed and why (`6e51e1d`):**
  - A list alone does not help a busy teacher. Each flagged student now has **suggested next steps**, a **follow-up log**, and a **14-day check** to see if the help worked.
  - Added **Reach parents** (`17a7e1c`): with consent, the teacher gets a ready Bangla message and a call script for the guardian.
- **Files:** `app/Models/Insights.php`, `app/Models/Followup.php`, `views/courses/insights.php`

## 8. Assignments and AI auto-grading

- **Prompt:** "Add assignments with deadlines and a rubric, and let AI check submissions."
- **What the AI gave me:**
  - assignments, submissions and rubric grading (`dff8c99`);
  - a two-step `AutoGrader` that grades each rubric row with quoted evidence, then runs a stricter check (`6f2d77a`).
- **What I changed and why:**
  - **The AI grade is only provisional** (`8000c09`). AI and teachers agree only moderately, AI tends to give higher marks, and it was never tested on Bangla answers. The student sees the AI score at once, but the **teacher confirms or changes it**, and students can request a review.
  - The AI grade is stored **next to** the teacher grade (`ai_grade` vs `grade`), never instead of it.
  - One resubmission after feedback, with feedback that says what to fix next (`2477ebe`).
- **Files:** `app/Services/AutoGrader.php`, `app/Controllers/AssignmentController.php`, `sql/migrate_ai_grading.sql`

## 9. Teaching at the right level

- **Prompt:** "Students in one class are at different levels. Help the teacher teach each group at its level."
- **What the AI gave me:** a placement check, a mastery gate and level groups (`2a361c0`).
- **What I changed and why:**
  - **Bug I found while testing:** a student who answered only some questions of a topic was counted as knowing it. I changed it so a topic counts **only when all its questions are answered** (`72a4282`).
- **Files:** `app/Models/Level.php`

## 10. Spaced review

- **Prompt:** "Help students remember for the exam, not just for today."
- **What the AI gave me:** a `review_items` table (Leitner boxes) and a "Today's review" card.
- **What I changed and why:** missed check questions come back after **1, 3, 7 and 21 days** (`c8e0216`). These gaps are easy to explain to students and match common spaced-repetition practice.
- **Files:** `app/Models/Review.php`

## 11. Privacy, age and consent

- **Prompt:** "Make the app safe for school students in Bangladesh."
- **What the AI gave me:** a privacy notice page and a date-of-birth field.
- **What I changed and why (`fbb0a0f`, `99faa66`):**
  - **Guardian consent** is recorded for under-18s (`consents` table).
  - Students can switch AI on or off themselves.
  - `scripts/retention_cleanup.php` removes old personal data, so we keep only what we need.
- **Files:** `app/Models/Consent.php`, `docs/PRIVACY_OPERATIONS.md`

## 12. MCP server (teacher's own AI assistant)

- **Prompt:** "Let a teacher connect their own AI assistant (Claude) to their classes."
- **What the AI gave me (`5a51c23`):**
  - a JSON-RPC MCP endpoint at `POST /mcp`;
  - personal tokens, stored only as a SHA-256 hash;
  - 6 tools, and a limit of 300 calls per hour.
- **What I changed and why (`799570a`):**
  - Student work can contain **hidden instructions** for the AI (prompt injection). Student text is now returned as `untrusted_student_text`; invisible characters are removed and the length is capped.
  - Students appear as **"Student 47"**, not by name, unless the teacher allows names for that token. Class data goes to an outside AI company, so it should share as little as possible.
  - **No tool can send messages or publish.** Writes are only hidden drafts the teacher publishes.
  - Later added draft tools, prompts and paging (`d467984`, `dc882dd`).
- **Files:** `app/Controllers/McpController.php`, `app/Models/McpToken.php`

## 13. Docker and Railway deployment

- **Prompt:** "Help me deploy the project on Railway."
- **What the AI gave me:** a `Dockerfile` (PHP 8.2 + Apache), a start script and a deployment guide.
- **What I changed and why:**
  - Railway gives the database as **one `MYSQL_URL`**, so the app now reads that single variable (`bfb28f7`). The installer also shows *why* the database is unreachable.
  - Railway uses HTTPS at a proxy, so PHP saw plain HTTP and did not mark the session cookie secure. I added `is_https()`, which trusts the proxy header (`38a1a7a`).
  - `.dockerignore` keeps secrets, local uploads and demo videos **out of the image**.
- **Files:** `Dockerfile`, `docker/*`, `docs/DEPLOY_RAILWAY.md`

## 14. Google sign-in

- **Prompt:** "Add 'Continue with Google' to login and signup."
- **What the AI gave me:** a Google OAuth service and routes (`a80c76c`).
- **What I changed and why:** Google confirms the email but not whether the person is a student or a teacher. I added a **finish signup page** where new Google users choose their role (`6f8d295`).
- **Files:** `app/Services/GoogleAuth.php`, `views/auth/google_finish.php`

## 15. Interactive visuals per discipline

- **Prompt:** "To show the circuit slider, can I add Physics?" — I wanted interactive visuals for each subject.
- **What the AI gave me:**
  - **Pharmacy:** pharmacokinetics, dose-response, ADME and a body map;
  - **Electrical:** a circuit (Ohm's law);
  - **Business:** break-even and supply-demand.
- **What I changed and why:**
  - A medical topic can show **more than one visual** (`fbc64eb`); one drug topic needs both a dose curve and a body map.
  - Fixed course card links that **overlapped** the next section (`85e5ba4`, `12ee09d`).
- **Files:** `public/assets/js/explore.js`, `app/Services/ExploreTemplates.php`

## 16. Study groups (any subject, teacher adds students)

- **Prompt:** "Students should be able to make a group on any subject, and use the AI tutor on any subject." Then: *"The teacher should be able to add students here, and make the Send button look nice and fit properly."*
- **What the AI gave me:** a subject box with suggestions, an "add student" form, and a new Send button.
- **What I changed and why:**
  - The first version let only teachers add new subjects. I asked for **students to start groups on any subject too**, because students make their own study groups.
  - A teacher can add only **their own enrolled students**, so other people's data stays private.
  - Seats are checked inside a database transaction (`FOR UPDATE`), so two approvals at the same moment cannot overfill a group.
- **Files:** `app/Controllers/GroupController.php`, `app/Models/Group.php`, `views/groups/show.php`

## 17. AI drafts inbox

- **Prompt:** *"When a teacher uses MCP, they have to use the terminal again and again and open links to see each draft. This is time-consuming. How can we organise or solve it?"*
- **What the AI gave me:** the idea of one **AI drafts inbox** page. It lists every unpublished assignment, question draft and feedback draft, each with Publish and Discard buttons.
- **What I changed and why:**
  - Publish and Discard **return to the inbox**, not to another page, so the teacher can clear all drafts in one place (`91a0065`, `07a3307`).
  - The teacher dashboard shows a **badge with the number of drafts** (`2dcf4c3`).
  - Every MCP draft tool now replies with a link to the inbox (`0a84682`).
- **Files:** `app/Models/Draft.php`, `views/teacher/drafts.php`

## 18. MCP connector link

- **Prompt:** *"Is there no other way? This is also time-consuming for me."* — I wanted teachers to connect without the terminal.
- **What the AI gave me:** a **connector link** `/mcp/k/<token>` that a teacher pastes into Claude, with Copy buttons on the profile page.
- **What I changed and why:**
  - **Bug found in testing:** the link returned **404**. The router turned the `{64}` inside a pattern into a number placeholder, which also broke password-reset links. I fixed it with `preg_replace_callback`, one pass (`66415a8`).
  - The token is inside the URL, so the server access log now writes `/mcp/k/[hidden]` instead of the key (`e38f1fa`). Secrets must not end up in log files.
  - The Copy buttons only worked on one page; I moved the code to `app.js` so they work everywhere (`4bd544c`).
- **Files:** `app/Core/Router.php`, `app/Controllers/McpController.php`, `docker/apache-logs.conf`

---

## ✍️ Feature built WITHOUT AI (required)

> **To do (me):** choose one small feature, write it myself without AI, and fill this in. I must be able to change it live and explain every line.

- **Feature:** _…_
- **Files:** _…_
- **How it works:** _…_

## 🧪 Tests written with AI

> **To do (me):** sir's instruction: *"Write tests using AI to check whether your system works properly or not."*

- **What I tested so far:** the MCP server with the official MCP SDK client and with real Claude. Tools were found and called, another teacher's course was refused, and a revoked token was rejected (`5a51c23`).
- **Tests to add to the repo:** _…_

---

## 📝 What I learned

1. **AI writes the first draft; I am responsible for the final one.** Every feature above needed at least one change after testing.
2. **Test as a real user.** Two bugs (the router 404 and the placement check) were found only by clicking through the app.
3. **AI output must be reviewed before students see it.** Quiz questions, lesson plans, feedback and grades are drafts until a teacher approves them.
4. **Privacy and safety are design choices, not extras:** age rules, guardian consent, hidden student names and no "send" tools for the AI assistant.
