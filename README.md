<div align="center">

<img src="public/assets/img/logo.svg" alt="ShikkhaBridge AI logo" width="96">

# ShikkhaBridge AI

### An AI-powered learning platform for Bangladesh, in Bangla and English

Students get an AI tutor, quizzes that find their weak topics and interactive lessons built for their subject.<br>
Teachers build courses, grade with AI help and see who needs help before the exam.<br>
Admins run it all from one dashboard.

<br>

[![Live site](https://img.shields.io/badge/Live_site-Open_ShikkhaBridge-0ea5a4?style=for-the-badge&logo=railway&logoColor=white)](https://shikkhabridgeai-production.up.railway.app)
[![Deploy guide](https://img.shields.io/badge/Deploy-Railway_guide-7c3aed?style=for-the-badge&logo=railway&logoColor=white)](docs/DEPLOY_RAILWAY.md)
[![License: MIT](https://img.shields.io/badge/License-MIT-f59e0b?style=for-the-badge)](LICENSE)

</div>

---

## 🛠️ Built with

<div align="center">

![PHP](https://img.shields.io/badge/PHP_8.2-OOP_·_MVC-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL_/_MariaDB-33_tables-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla_·_Fetch-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
<br>
![Google Gemini](https://img.shields.io/badge/Google_Gemini-AI_tutor_·_grading-8E75B2?style=for-the-badge&logo=googlegemini&logoColor=white)
![MCP](https://img.shields.io/badge/MCP-Teacher's_own_AI-111827?style=for-the-badge&logo=anthropic&logoColor=white)
![Google OAuth](https://img.shields.io/badge/Google-Sign--in_(OAuth_2.0)-4285F4?style=for-the-badge&logo=google&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-PHP_+_Apache-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![Railway](https://img.shields.io/badge/Railway-Auto_deploy-0B0D0E?style=for-the-badge&logo=railway&logoColor=white)

</div>

| Layer | Technology | Used for |
|---|---|---|
| 🎨 **Frontend** | HTML5, CSS3, Bootstrap 5.3, vanilla JavaScript, SVG | Responsive pages, dark glass theme, interactive visuals, live updates with the Fetch API |
| 📊 **Charts** | Chart.js 4.4 | Quiz scores over time, class progress, admin statistics |
| ⚙️ **Backend** | PHP 8.2, object-oriented, own mini MVC framework | Router, controllers, models, services, role-based access |
| 🗄️ **Database** | MySQL 8 / MariaDB 10.4+, PDO prepared statements, transactions | 33 tables: users, courses, quizzes, assignments, groups, MCP logs and more |
| 🤖 **AI** | Google Gemini API (`gemini-3.5-flash`, with a lighter backup model) | AI tutor, question generator, lesson planner, feedback drafts, PDF and image grading |
| 🔌 **AI assistant link** | Model Context Protocol (MCP), JSON-RPC over HTTP | Teachers ask their own AI assistant (for example Claude) about their classes |
| 🔐 **Auth** | Sessions, bcrypt, CSRF tokens, Google OAuth 2.0 | Login, signup, role portals, Google sign-in |
| ☁️ **Hosting** | Docker (PHP 8.2 + Apache), Railway, GitHub | Live site with automatic deploy on every push |
| 💻 **Local** | XAMPP (Apache + MariaDB) | Development and testing |

---

## ✨ Key features

<table>
<tr>
<td width="50%" valign="top">

### 🎓 For students
- 🤖 **AI tutor** in Bangla or English, for **any subject**: explains, makes practice questions, summarises resources
- 📚 **Courses** joined with an 8-character code
- 🧪 **Interactive visuals**: sorting, searching, stack, queue, BFS/DFS, drug graphs, body map, break-even, supply-demand, electric circuit
- ✅ **"Check yourself"** on every topic, mastered at 80%
- 🎯 **Weak topic detection** and **spaced review** (1, 3, 7, 21 days)
- 🧭 **Placement check** to start at the right level
- 📝 **Assignments** with file upload and one improve-and-resubmit
- 👥 **Study groups** on any subject, with live chat

</td>
<td width="50%" valign="top">

### 🧑‍🏫 For teachers
- 🏗️ **Course builder**: Discipline → Course → Subject → Topic → Materials
- ✍️ **AI question generator** and **AI lesson planner** (NCTB Class 6–12 or University)
- 🧾 **Rubric grading** with **AI feedback drafts** and AI checks of PDF and image work
- 🚨 **"Needs attention"** list with reasons, a suggested step and a 14-day follow-up check
- 📞 **Contact parent**: ready Bangla message, SMS, WhatsApp or call
- 📥 **AI drafts inbox**: review and publish everything the AI drafted, in one place
- 🔌 **Connect your own AI assistant** (MCP) with one link
- ➕ **Add students** from your courses straight into a study group

</td>
</tr>
<tr>
<td width="50%" valign="top">

### 🛡️ For admins
- ✔️ Approve teacher sign-ups
- 🔒 Suspend, reactivate, change roles, create accounts
- 🧩 Add disciplines (EEE, Law, ...) and pick their page template, no code change
- 📈 Site statistics with charts, user list as CSV
- 👀 Open the student and teacher portals to see what users see

</td>
<td width="50%" valign="top">

### 🔐 Safety built in
- 🧑‍⚖️ **AI drafts, the teacher publishes**: nothing AI-made reaches a student without approval
- 🔞 AI only for students 18+ who switched it on; guardian consent under 18
- 🕵️ Students appear as "Student 61" to AI assistants unless the teacher allows names
- 🧱 CSRF tokens, hashed passwords and tokens, login limits, security headers
- 🗑️ Automatic deletion of old logs, privacy notice in Bangla and English

</td>
</tr>
</table>

---

## 🏛️ Software architecture

ShikkhaBridge is a three-layer **MVC** application with one entry point. Browsers and teachers' AI assistants both enter through the same router, so the same login and permission rules apply to both.

```mermaid
flowchart TB
    subgraph Clients["👥 Clients"]
        B["🌐 Browser<br/>student · teacher · admin"]
        A["🤖 Teacher's AI assistant<br/>Claude via MCP"]
    end

    subgraph Web["☁️ Docker container · Apache + PHP 8.2"]
        I["public/index.php<br/>front controller"]
        BS["app/bootstrap.php<br/>autoload · session · security headers"]
        R["Core/Router<br/>route match · CSRF check"]

        subgraph C["🎮 Controllers"]
            C1["Auth · Student · Teacher · Admin"]
            C2["Course · Explore · Assignment · Group"]
            C3["Ai · AiQuestion · Mcp"]
        end

        subgraph M["🧩 Models · SQL with prepared statements"]
            M1["User · Course · Explore · Quiz · Review"]
            M2["Assignment · Group · Insights · Draft · McpToken"]
        end

        subgraph S["⚙️ Services"]
            S1["GeminiService · AutoGrader · FeedbackDrafter"]
            S2["QuestionGenerator · LessonPlanner · ExploreTemplates · GoogleAuth"]
        end

        V["🖼️ Views<br/>PHP templates · Bootstrap · explore.js visuals"]
    end

    DB[("🗄️ MySQL<br/>33 tables")]
    G["✨ Google Gemini API"]
    GO["🔑 Google OAuth 2.0"]
    VOL[("📁 /data volume<br/>avatars · submissions")]

    B -->|"HTTPS · pages + Fetch JSON"| I
    A -->|"HTTPS · JSON-RPC /mcp"| I
    I --> BS --> R --> C
    C --> M --> DB
    C --> S
    S1 --> G
    S2 --> GO
    C --> V -->|HTML| B
    C -->|files| VOL
```

| Layer | Folder | Job |
|---|---|---|
| **Front controller** | `public/index.php` | The only PHP file the web server runs directly |
| **Core** | `app/Core/` | `Router`, `Controller`, `Database` (PDO), `Auth`, `Csrf`, `Validator` |
| **Controllers** | `app/Controllers/` | One per area; check login, role and course ownership, then call models |
| **Models** | `app/Models/` | All SQL lives here, always with prepared statements |
| **Services** | `app/Services/` | AI calls (Gemini), grading, lesson plans, subject templates, Google sign-in |
| **Views** | `views/` | PHP templates; one folder per portal and per discipline template |

---

## 🔄 How a request flows

### A normal page or Fetch request

```mermaid
sequenceDiagram
    autonumber
    actor U as 👤 User (browser)
    participant I as index.php
    participant R as Router
    participant C as Controller
    participant M as Model
    participant DB as 🗄️ MySQL
    participant G as ✨ Gemini
    participant V as View

    U->>I: GET /student/courses/5  or  POST /api/ai/explain
    I->>R: dispatch()
    R->>R: match route, turn {id} into int
    alt POST without a valid CSRF token
        R-->>U: 419 page
    end
    R->>C: action(id)
    C->>C: requireLogin · role · course access
    C->>M: e.g. Course::forStudent(uid)
    M->>DB: prepared SELECT / INSERT
    DB-->>M: rows
    opt AI feature
        C->>G: prompt (rate-limited, 18+ and consent checked)
        G-->>C: answer
    end
    alt page
        C->>V: view('student/course', data)
        V-->>U: HTML (escaped with e())
    else Fetch API
        C-->>U: JSON { ok, answer }
    end
```

### A teacher's AI assistant (MCP)

```mermaid
sequenceDiagram
    autonumber
    actor T as 🧑‍🏫 Teacher
    participant A as 🤖 AI assistant
    participant MC as McpController
    participant TK as McpToken
    participant M as Models
    participant DB as 🗄️ MySQL

    T->>A: "Which BFS students need help?"
    A->>MC: POST /mcp with Bearer token, or /mcp/k/TOKEN link
    MC->>TK: findActive(sha256(token))
    alt missing, wrong or revoked
        MC-->>A: 401
    end
    MC->>MC: Auth::actAs(teacher) · log call · 300/hour limit
    MC->>M: class_progress(course_id)
    M->>DB: same permission checks as the website
    DB-->>M: rows
    M-->>MC: data (students as "Student 61")
    MC-->>A: text + structuredContent
    A-->>T: plain-language answer
    Note over A,DB: Draft tools only save hidden drafts.<br/>The teacher publishes them in the AI drafts inbox.
```

---

## 🚀 Quick start (XAMPP or any PHP + MySQL server)

1. Copy the `shikkhabridge` folder into `htdocs` (XAMPP) and start **Apache** and **MySQL**. Enable `mod_rewrite` (default in XAMPP) and the `curl` and `fileinfo` PHP extensions.
2. Create the database and tables: import `sql/schema.sql`, then `sql/seed.sql` (phpMyAdmin > Import).
   <details><summary>Upgrading an older database?</summary>

   - Made before the portals existed: import `sql/migrate_portals.sql` once instead (renames `mentor` to `teacher` and adds `users.status`).
   - Made before courses existed: import `sql/migrate_explore.sql` once (adds the course / exploration tables and the default disciplines; existing data is untouched).
   - Also import `sql/migrate_ai_questions.sql`, `sql/migrate_insights.sql`, `sql/migrate_assignments.sql`, `sql/migrate_ai_grading.sql`, `sql/migrate_mcp.sql`, `sql/migrate_review_requests.sql`, `sql/migrate_age.sql`, `sql/migrate_consent.sql`, `sql/migrate_review_queue.sql`, `sql/migrate_resubmit.sql`, `sql/migrate_followups.sql`, `sql/migrate_levels.sql`, `sql/migrate_guardian_contact.sql`, `sql/migrate_curriculum.sql`, `sql/migrate_lesson_cache.sql` and `sql/migrate_feedback_draft.sql` once if your database is older than those features.
   </details>
3. Put your database login in `config/config.local.php` (this file is git-ignored, **never commit it**):
   ```php
   <?php
   return [
       'db' => ['user' => 'root', 'pass' => ''],
       'gemini' => ['api_key' => 'YOUR_GEMINI_KEY'],  // free key from https://aistudio.google.com/ ; leave empty for demo answers
   ];
   ```
4. Create your admin account:
   ```bash
   php scripts/create_admin.php "Your Name" you@example.com "StrongPassword123"
   ```
5. Optional demo content (a DSA, a Medical and a Business course):
   ```bash
   php scripts/seed_explore_demo.php teacher@example.com
   ```
6. Open **http://localhost/shikkhabridge/public/** in your browser.

> Make sure `storage/` and `public/uploads/avatars/` are writable.

### ☁️ Deploy online (Railway)

The repo has a `Dockerfile` (PHP 8.2 + Apache). Connect the GitHub repo to a Railway project with a MySQL database, set the variables, and **every push to `main` deploys automatically**. Missing tables and columns are created on start (`scripts/install_db.php`). Full steps and every environment variable: **[docs/DEPLOY_RAILWAY.md](docs/DEPLOY_RAILWAY.md)**.

---

## 🚪 Portals and roles

Login and signup have a **Student / Teacher** switch (`/login?as=teacher`). After login each role lands in its own portal with its own menu. A student cannot log in through the teacher tab (and the other way round); admins can log in from either tab.

| Portal | URL | Who | What |
|---|---|---|---|
| 🎓 Student | `/student/...` | `student` (and admins) | Dashboard with progress chart and weak topics, courses, review queue, quizzes (`/student/quiz`), quiz history and CSV |
| 🧑‍🏫 Teacher | `/teacher/...` | `teacher` (and admins) | Dashboard, courses, class progress, assignments and grading, question bank, AI drafts inbox (`/teacher/drafts`), my resources |
| 🛡️ Admin | `/admin/...` | `admin` | Approves teacher signups, suspends/reactivates accounts, changes roles, creates accounts, manages disciplines, opens either portal |
| 🌐 Shared | `/resources`, `/groups`, `/ai`, `/profile` | any logged-in user | Resource library, study groups, AI tutor, profile, AI assistant connection (teachers) |

- **Students** sign up and start right away.
- **Teachers** sign up with status `pending` and cannot log in until an admin approves them (Admin dashboard or Users > Pending approval). An admin can also create a teacher account directly, which is active immediately.
- **Suspended** accounts are signed out on their next request and cannot log in.
- `/dashboard` still works and forwards each user to their own portal.

---

## 📚 Courses and subject exploration

Teachers create **courses** under an academic **discipline** (CSE, SWE, Medical, Business, EEE, ...), add **subjects**, split them into **topics**, and attach **materials** (explanations, code, practice problems, case studies, research, links...). Students join a course with its 8-character join code (or the teacher adds them by email) and explore each subject in a learning space built for its discipline.

```
Discipline (admin)  ->  Course (teacher, join code)  ->  Subject  ->  Topic  ->  Materials
                                     |                                  |
                            course_enrollments                 topic_progress, topic_comments
```

- **One controller, many interfaces.** `ExploreController` loads a subject, reads its discipline's `template` and renders that template's views. There are no per-subject pages.
- **Template registry:** `app/Services/ExploreTemplates.php` defines each interface: material types, extra topic fields (stored as JSON in `course_topics.meta`), page sections and views.

| Template | Look | Interactive visuals a teacher can tick |
|---|---|---|
| 💻 `algorithm` | Programming lab: complexity tables, code blocks, practice problems | Sorting, searching, stack, queue, BFS and DFS on a graph the teacher draws |
| 🩺 `medical` | Clinical reference: specialty strip, content tabs, lead story, A–Z index, key points, case studies | Pharmacokinetics graph, dose-response curve, ADME journey, body map |
| 📈 `business` | Module roadmap, key concepts, case and framework board | Break-even chart, supply-demand curves |
| 🔧 `general` | Clean default for any other discipline | Electric circuit (series and parallel) |

- A teacher can pick **several visuals per topic** (checkboxes).
- **Adding a discipline** that reuses an existing interface: Admin > Disciplines, no code needed.
- **Adding a new interface:** add an entry to the registry, optionally `views/explore/<key>/subject.php` / `topic.php` (missing views fall back to `general`), and a `.xp-<key>` block in `public/assets/css/explore.css`.
- **Access:** course teacher and admins manage everything and preview hidden items. Students see only published courses they are enrolled in, and only published subjects, topics and materials.

---

## 🎯 Teaching at the right level

A course's published topics, in the teacher's order, form a path. A topic is mastered at 80%+ on its best "Check yourself" (or, with no questions, when marked done). A student's level is the first topic they have not mastered (`Level`).

- Students see "Your level" on the course page, and can take a short **placement check** (up to 2 questions per topic) so they start at the right place instead of at topic 1. Placement answers are graded like normal checks, so misses also go to the review queue.
- Teachers see **level groups** on the class-progress page: students grouped by the topic they are on, with a suggested group activity.
- Optional **mastery gate** (course settings): later topics open only after the earlier ones are mastered; a student opening a locked topic is sent to the one they need first.

### 🔁 Spaced review

When a student misses a question in a topic's "Check yourself", it goes into their review queue (`review_items`). It comes back on the dashboard ("Today's review", `/student/review`) after 1 day; each right answer pushes it to 3, 7, then 21 days, and a right answer after that removes it. A wrong answer starts it again at 1 day. Only questions from published topics in courses the student is still enrolled in are shown (`Review`).

---

## 📝 Assignments and feedback

Teachers open a course > **Assignments** to post work with instructions, an optional deadline (Bangladesh time), points and an optional rubric (`Label | points` per line, rows must add up to the total). Students see assignments on the course page and a **Due soon** card on their home page, submit a typed answer and/or one file (PDF, Office, text, image or zip, max 10 MB) and can update it until it is graded; work after the deadline is marked late or refused, as the teacher chooses.

Teachers grade each submission with the rubric and written feedback. **Draft with AI** pre-fills feedback and rubric scores; PDF and image submissions get an AI check too. Nothing is saved until the teacher presses Save. Uploaded files are stored in `storage/submissions/` (outside `public/`, random names) and are only downloadable by the student who sent them, the course teacher and admins.

### 💬 Feedback that says what to fix

AI feedback (the provisional AI check and the teacher's AI draft) starts with one real strength, then lists the 1 to 3 most important fixes as "what is missing, why it matters, next step". Each rubric row that lost marks ends with a "Next step". For calculations, proofs, code and algorithm traces the AI names the first wrong step, not only the final answer. If something looks wrong (an attempt to manipulate the grade, off-topic or copied-looking work, an unreadable file), the AI adds a **flag** that the teacher sees next to the submission.

A teacher can switch on **"Students can improve and resubmit once after feedback"** for an assignment. A student with a grade then sees "Improve and resubmit". The first version (answer, file, grade, feedback) is kept and shown to the teacher next to the new one, and the AI check on the second attempt says which earlier points are now fixed.

---

## 🚨 From "needs help" to action

Each reason on the class-progress "Needs attention" list (inactive, never opened, low check scores, behind the class, missed assignments) comes with a suggested step (`Insights::SUGGEST`). The teacher logs what they did (called, messaged, talked in person, contacted a parent) with a short note (`student_followups`). After 14 days the page asks "did it help?": it shows whether the student is still flagged, and the teacher closes the follow-up as helped or not. The page also shows how many follow-ups helped in the last 90 days.

### 📞 Reaching parents

43% of households have no internet, but nearly every family has a phone. A student can add a parent or guardian's mobile number on their profile, with a tick that the guardian agrees to be contacted (`consents.kind = 'contact'`; removing the number withdraws it). On the class-progress page, a flagged student's card then shows **Contact parent**: a ready message in Bangla built from the student's flags (fixed template, no AI, e.g. "… ২টি অ্যাসাইনমেন্ট জমা দেয়নি"), SMS / WhatsApp / Call buttons that open the teacher's own phone, and a short call script. The app never sends anything itself. The teacher logs the contact as a follow-up, so the 14-day check shows whether it helped (`ParentContact`).

---

## 🗓️ Lesson plans for the course level

Each course has a **level** (Class 6–12 on the NCTB national curriculum, with SSC/HSC marked, or University) and, for Class 9–12, a **group** (Science, Business Studies or Humanities). A course without a level shows a "Set this course's level" notice to its teacher. The AI question generator and the lesson planner write for that level instead of assuming university students (`Course::audience`).

On a topic's teacher page, **Lesson plan → Draft with AI** writes a plan for a 35–90 minute class from the topic's own materials (`LessonPlanner`): learning outcomes, low-cost materials, a timed lesson flow built around pair and group work for 40–60 students, tasks for students who are behind or ahead, an exit check with answers, a homework task, and either a board-style **creative question (CQ)** with marking points (school levels) or an exam-style question (university). English or Bangla. Nothing is saved until the teacher reads, edits and presses Save (`lesson_plans`, one per topic). Plans are for teachers only and have a Print button. Only topic material is sent to Gemini, never student data. The same request (same material, level, length, language and focus) is answered from a saved draft for 30 days at no AI cost (`ai_drafts`); pressing Draft with AI again when the box has text asks for a new version.

---

## 🤖 AI tutor and study groups

- **AI tutor** (`/ai`): explain a concept, make 3 practice questions or summarise a resource, in Bangla or English. It works for **any subject**: the suggestion list shows every subject and topic on the platform, and students can type anything. For homework it gives a hint and the first step, not the final answer, and if a question copies a student's own assignment it only gives a hint. A student who writes about self-harm or abuse gets helpline numbers and a nudge to talk to a trusted adult; that text is never sent to the AI.
- **Study groups** (`/groups`): anyone can start a group on **any subject**; a subject that does not exist yet is created for everyone. The owner approves join requests, a **teacher owner can add students from their own courses directly**, and members chat live (Fetch polling).

---

## 🔌 Connect your AI assistant (MCP)

ShikkhaBridge is an [MCP](https://modelcontextprotocol.io) server, so a teacher can ask their own AI assistant about their classes in plain language ("Which BFS students need help, and what are they getting wrong?") instead of clicking through pages and pasting data into a chatbot.

1. As a teacher, open **My profile > Connect your AI assistant** and create a connection token (shown once; only its hash is stored). Each option below has a **Copy** button.
2. ⚡ **Easiest (site online over https):** copy the **connector link** (`https://<your-site>/mcp/k/<token>`) and paste it in Claude under **Settings → Connectors → Add custom connector**. No terminal or settings file; works on web, desktop and phone. The link is the password: remove the connection on the profile page if it leaks. The server's access log shows it as `/mcp/k/[hidden]`.
3. 🖥️ **Claude Desktop:** paste the copied settings into `claude_desktop_config.json` (Settings → Developer → Edit Config) and restart Claude Desktop. Needs Node.js; works on localhost too.
4. ⌨️ **Claude Code (terminal):** run the command shown on the profile page:
   ```bash
   claude mcp add --transport http shikkhabridge http://localhost/shikkhabridge/public/mcp --header "Authorization: Bearer <token>" --scope user
   ```

What the assistant can do:

| Group | Tools | Where the teacher sees the result |
|---|---|---|
| 👁️ **Read** | `list_my_courses`, `list_topics`, `class_progress`, `list_assignments`, `list_submissions`, `get_submission` | (answers in the chat) |
| ✏️ **Draft** (teacher approves) | `create_assignment` | Hidden assignment draft, published by the teacher |
| | `draft_feedback` | Pre-filled in the feedback box on the grade page, marked "Draft from your AI assistant"; the student sees nothing until the teacher saves the grade |
| | `draft_questions` | Quiz questions marked **Draft** on the topic page, with a **Publish drafts** button |
| 📌 **Record** | `log_followup` | Class progress follow-up log; after 14 days the page asks whether it helped |
| 🧰 **Prompts** | `weekly_class_review`, `prepare_next_class`, `feedback_round` | Ready-made jobs in the assistant's prompt menu that chain the tools above |
| 📄 **Resources** | `shikkha://course/{id}/syllabus`, `shikkha://assignment/{id}/rubric` | Read-only context: topics with summaries and key points, assignment instructions and rubric |

📥 **All drafts wait in one place:** **Teacher dashboard > AI drafts** (`/teacher/drafts`) lists hidden assignments, draft quiz questions and feedback drafts with preview, **Publish** and **Discard**, and every draft tool returns an `all_drafts_inbox` link to it.

Tool results also return `structuredContent` (the same JSON as the text), and `class_progress`, `list_submissions` and `list_topics` page long lists with `offset` / `limit` (default 50, max 100; pass `paging.next_offset` back to get the next page).

Every call runs as that teacher through the same course permission checks as the website, is logged (`mcp_calls`, 300 calls/hour per token), and the token can be removed at any time. Students appear as "Student 61" unless the teacher opts in to real names for that token, student-written text is marked untrusted (capped, invisible characters removed), and student emails, parent phone numbers and uploaded files are never sent. No MCP tool may send messages or publish anything. Over the internet, serve the site over HTTPS before using tokens.

---

## 🔐 Security and privacy

| Area | What the code does |
|---|---|
| **Passwords** | bcrypt hashes; 8+ characters with a letter and a number, checked in the browser and on the server |
| **Login** | 5 wrong attempts lock the account for 15 minutes; role portals with teacher approval |
| **Forms** | CSRF token on every POST (except `/mcp`, which uses its own token) |
| **Database** | PDO prepared statements everywhere; transactions with row locks for quiz attempts, checks and group seats |
| **Output** | Everything escaped with `e()`; teacher text goes through a safe Markdown subset |
| **Tokens** | Reset links and MCP tokens stored only as SHA-256 hashes; reset links work once and expire after 1 hour |
| **Uploads** | Type and size checks, random file names, submissions kept outside `public/` |
| **Headers** | Strict session cookies, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` |
| **AI limits** | 30 AI requests per user per hour (`AI_REQUESTS_PER_HOUR`); 300 MCP calls per token per hour |
| **Secrets** | Gemini and Google keys only in `config/config.local.php` (git-ignored) or Railway variables |

**Privacy and consent**

- Plain privacy notice in English and Bangla at `/privacy`, linked from signup and every footer.
- Signup records consent (`consents` table): everyone accepts the notice; students under 18 need a parent/guardian to agree; students 18+ choose whether to switch AI on.
- AI runs for a student only if they are 18+ **and** have AI switched on. They can switch it off on their profile at any time (`Auth::canUseAi`).
- `php scripts/retention_cleanup.php` deletes old logs (failed logins and reset links after 30 days, MCP logs after a year). Run it daily.
- Admin guide (data map, user requests, breach response): [docs/PRIVACY_OPERATIONS.md](docs/PRIVACY_OPERATIONS.md).

**Real-world rules in the code**

- Weak topic rule: a topic with accuracy below 60% after at least 3 answers is recommended for revision (`Quiz::weakTopics`).
- Study group seat limit: no one can add or approve more members than `max_members`, checked inside a transaction with a row lock (`Group::approve`, `Group::addMember`).
- One membership row per student per group (UNIQUE key on `group_members`).

---

## 🎨 Design system

A dark navy, glassmorphism theme with violet and cyan accents, layered over Bootstrap 5 (`public/assets/css/style.css`, plus `ocean.css` and `explore.css`).

- **Tokens** for both themes live at the top of the stylesheet (`--sb-*`, plus Bootstrap's `--bs-*` overrides), so every page picks up the look. Guests always see the dark theme; signed-in users can switch with the sun/moon button.
- **Layouts**: `views/layout.php` takes a `$shell` of `landing`, `auth` or `app` (default). The landing page (`views/home.php`) and auth pages (`views/auth/*`, `views/partials/auth_visual.php`) use full-width shells.
- **3D, used sparingly**: the hero scene (CSS 3D book, SVG graduation cap, AI core with orbit rings, floating glass cards), tilt-on-hover cards (`data-tilt`), layered cards in About, and 3D icon tiles (`.icon-3d`).
- **Motion**: reveal on scroll (`data-reveal`), count-up stats (`data-count`), animated progress bars, cross-page view transitions. Everything respects `prefers-reduced-motion`, and content stays visible without JavaScript.
- **Icons**: an inline SVG sprite (`views/partials/icons.php`), rendered with `icon('name')`.
- **Fonts**: Plus Jakarta Sans and Sora.
- Landing-page testimonials are sample copy: replace them with real feedback before launch. Set `contact_email` in your config.

---

## 🗂️ Project structure

```
shikkhabridge/
├── public/                 web root
│   ├── index.php           front controller (every request starts here)
│   ├── assets/             css (style, ocean, explore) · js (app, explore) · img
│   └── uploads/avatars/    profile photos
├── app/
│   ├── bootstrap.php       autoload, config, session, security headers
│   ├── routes.php          every URL and the controller action it calls
│   ├── helpers.php         e(), url(), asset(), icon(), flash(), rich_text()
│   ├── Core/               Router, Controller, Database, Auth, Csrf, Validator
│   ├── Controllers/        19 controllers: Auth, Student, Teacher, Admin, Course,
│   │                       Explore, Assignment, Group, Ai, AiQuestion, Mcp, ...
│   ├── Models/             19 models: User, Course, Explore, Quiz, Review, Level,
│   │                       Assignment, Group, Insights, Draft, McpToken, ...
│   └── Services/           GeminiService, AutoGrader, FeedbackDrafter,
│                           QuestionGenerator, LessonPlanner, ExploreTemplates, GoogleAuth
├── views/                  PHP templates: student/, teacher/, admin/, explore/<template>/, ...
├── sql/                    schema.sql, seed.sql, migrate_*.sql, dbdiagram.dbml
├── scripts/                install_db, create_admin, seed_explore_demo, retention_cleanup
├── storage/                submissions (private files), error log
├── docker/                 start.sh, php.ini, apache-logs.conf
├── docs/                   DEPLOY_RAILWAY.md, PRIVACY_OPERATIONS.md
├── config/                 config.php (defaults) · config.local.php (your secrets, git-ignored)
└── Dockerfile              PHP 8.2 + Apache image for Railway
```

---

## ✅ Advanced features at a glance

Admin dashboard · Chart.js charts · CSV export · password reset with a one-time token · Google sign-in · profile photo upload with type/size checks · separate student/teacher/admin portals with teacher approval · CSRF tokens · login attempt limits · password strength rules · strict session cookies and security headers · dark mode saved per user · JSON API for Fetch (`/api/...`) · AI tutor, question generator, lesson planner, feedback drafts and auto-grading · interactive visuals per discipline · spaced review and mastery learning · early warning with follow-ups · parent contact · MCP server with connector links · AI drafts inbox · Docker + Railway auto-deploy.

---

<div align="center">

Made with ❤️ for students and teachers in Bangladesh by **Anisa Tahsin Nisa** · [MIT License](LICENSE)

**[🌐 Open the live site](https://shikkhabridgeai-production.up.railway.app)**

</div>
