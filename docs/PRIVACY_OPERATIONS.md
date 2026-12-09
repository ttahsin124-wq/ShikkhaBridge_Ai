# Privacy operations (for the admin)

The public notice is at `/privacy` (`views/privacy.php`). If you change what the app collects or where data goes, update that page and bump `Consent::VERSION` in `app/Models/Consent.php`.

## Data map

| Data | Where | Who sees it | Leaves the server? |
|---|---|---|---|
| Name, email, password hash, avatar, bio | `users`, `public/uploads/avatars` | user, admins; teachers see names of their students | No |
| Date of birth (students) | `users.date_of_birth` | user, admins | No |
| Quiz, checkpoint answers, progress | `quiz_attempts`, `checkpoint_*`, `topic_progress`, `course_activity` | student, their course teachers | Only via a teacher's MCP assistant (pseudonymous by default) |
| Assignment work, grades, feedback | `assignment_submissions`, uploads | student, course teacher | To Google Gemini **only** if the student is 18+ and AI consent is on; via a teacher's MCP assistant |
| AI tutor questions | not stored | n/a | To Google Gemini (18+ with consent only) |
| Teacher lesson plans | `lesson_plans`; saved AI drafts in `ai_drafts` (deleted after 30 days) | the course teachers, admins | Topic material is sent to Google Gemini to draft a plan; no student data |
| Group messages | `group_messages` | group members | No |
| Parent/guardian phone (optional) | `users.guardian_phone` + `consents.kind = 'contact'` | the student's course teachers, only while consent is active; never sent to AI or MCP | No (the teacher sends SMS/WhatsApp from their own phone) |
| Teacher follow-up notes | `student_followups` | the course teacher, admins | No |
| Consent history | `consents` | admins | No |
| Security logs | `login_attempts`, `password_resets`, `mcp_calls` | admins | No |

## Consent rules (enforced in code)

- Everyone accepts the privacy notice at signup (`consents.kind = 'privacy'`).
- Students under 18 need a parent/guardian tick at signup (`'guardian'`). AI is always off for them.
- Students 18+ choose AI on/off (`'ai'`) and can withdraw any time on their profile. `Auth::canUseAi()` checks age **and** an active `ai` consent on every AI call.
- Students who signed up before consent existed have AI off until they switch it on.

## Retention

| Data | Kept |
|---|---|
| Accounts and learning records | while the account is open |
| Failed logins, expired reset links | 30 days |
| MCP access logs | 365 days |

Run `php scripts/retention_cleanup.php` daily (Windows Task Scheduler or cron).

## Requests from users

- **Correct:** users edit their profile; admins fix a wrong date of birth in the database.
- **Copy of data:** export the user's rows from the tables above.
- **Delete account:** deleting the `users` row removes linked rows (foreign keys cascade); also delete their files in `public/uploads`.

## If data is leaked (breach response)

1. **Contain:** take the site offline or close the hole; revoke all MCP tokens (`UPDATE mcp_tokens SET revoked_at = NOW()`); rotate the Gemini API key in `config/config.local.php`.
2. **Assess:** what data, whose, how many, since when. Keep the logs.
3. **Tell:** the school head straight away; affected users (and parents of under-18s) within 72 hours, in plain Bangla and English: what happened, what data, what to do (for example, change password).
4. **Fix and record:** fix the cause, write down what happened and what changed.

## Recommended

- Use a paid Gemini API key: on the free plan Google may use prompts to improve its products.
- Never commit `config/config.local.php` (API key) to git.
