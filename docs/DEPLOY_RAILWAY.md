# Deploy ShikkhaBridge on Railway

The repo has a `Dockerfile` (PHP 8.2 + Apache), so Railway builds it automatically. On every start the container
creates the database tables if the database is empty (`scripts/install_db.php`) and creates your admin account.

## 1. Create the services

1. Railway → **New Project → Deploy from GitHub repo** → choose this repo. This is the **app** service.
2. In the same project: **New → Database → MySQL**. Keep its default name `MySQL` (the variables below refer to it by that name).
3. App service → **Settings → Networking → Generate Domain** (gives you `https://<name>.up.railway.app`).
4. App service → **Volumes → New volume**, mount path **`/data`**. Uploaded avatars and assignment files are kept here;
   without a volume they are lost on every redeploy.

## 2. Variables (app service → Variables → Raw editor)

Paste this, then put in your own values for the last four lines:

```
MYSQL_URL=${{MySQL.MYSQL_URL}}
GEMINI_API_KEY=your-gemini-api-key
ADMIN_NAME=Your Name
ADMIN_EMAIL=you@example.com
ADMIN_PASSWORD=a-strong-password-of-8-or-more-characters
```

| Variable | Needed? | What it does |
|---|---|---|
| `MYSQL_URL` | **Required** | Database connection in one value. Add it with **New Variable → Add Reference → MySQL → `MYSQL_URL`**, so you never type the password. (The separate `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` also work instead.) |
| `GEMINI_API_KEY` | **Required for AI** | AI tutor, AI question generator, AI grading of PDF/image submissions, AI feedback drafts and AI lesson plans. Without it these show clearly labelled demo answers. Get a key at https://aistudio.google.com/ . Use a paid (billing-enabled) key for real students: on the free plan Google may use prompts to improve its products. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | **Required once** | Creates the first admin account on start (only if that email does not exist yet). Password at least 8 characters. Admins approve teacher signups. You may delete these two after the first successful deploy. |
| `ADMIN_NAME` | Optional | Admin display name (default `Admin`). |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Optional | Shows **Continue with Google** on the login and signup pages. See "Sign in with Google" below. Without them the button is hidden. |
| `CONTACT_EMAIL` | Optional | Email shown in the Contact section of the landing page (default `hello@example.com`). |
| `AI_REQUESTS_PER_HOUR` | Optional | AI requests each user may make per hour (default `30`). |
| `SHOW_RESET_LINK` | Optional, keep unset | There is no mail server, so "Forgot password" cannot email a link. Default on Railway: off. `true` shows the reset link on screen, which lets **anyone reset anyone's password**: only for a private demo. |
| `DATA_DIR` | Optional | Folder for uploads (default `/data`, the volume above). |
| `PORT` | Set by Railway | Do not add it yourself. |

Never put the Gemini key in the code or in Git: `config/config.local.php` is git-ignored and is not copied into the image.

## 3. Deploy and check

1. Railway redeploys after you save the variables. In **Deployments → Logs** you should see
   `Creating tables: … statements`, `Adding starter data: …`, `Admin account created for …`.
2. Open your domain, log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD` (any tab: admins can use both portals).
3. Teachers who sign up wait for your approval (Admin → Pending approval).
4. Optional demo courses: Railway app service → **⋯ → Shell** (or `railway ssh`), then
   `php scripts/seed_explore_demo.php teacher@example.com` with an existing teacher's email.

## Features and what they need

| Feature | Needs |
|---|---|
| Everything without AI (courses, topics, checkpoints, review queue, assignments, rubric grading, class progress, follow-ups, levels and placement, parent contact, study groups, resources) | Database variables |
| AI tutor, AI questions, AI grading, AI feedback, AI lesson plans | `GEMINI_API_KEY` (students also need to be 18+ and to have turned on AI consent) |
| Teachers' MCP connection (their own AI assistant) | Nothing extra: Railway's HTTPS domain. The MCP address is `https://<your-domain>/mcp`; teachers create a token on their profile page. |
| Sign in with Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| Uploaded avatars and assignment files survive redeploys | The volume at `/data` |

## Sign in with Google

1. Open https://console.cloud.google.com/ and create a project (any name, e.g. ShikkhaBridge).
2. **APIs & Services → OAuth consent screen** (also called **Google Auth Platform → Branding**): app name ShikkhaBridge,
   your support email, audience **External**. Then **Audience → Publish app** so anyone with a Google account can sign in
   (while it is in "Testing", only the test users you list can).
3. **APIs & Services → Credentials → Create credentials → OAuth client ID**, type **Web application**.
   Under **Authorized redirect URIs** add exactly `https://<your-domain>/auth/google/callback`
   (for XAMPP also `http://localhost/shikkhabridge/public/auth/google/callback`).
4. Copy the **Client ID** and **Client secret** into the Railway variables `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`
   (locally: `'google' => ['client_id' => '…', 'client_secret' => '…']` in `config/config.local.php`). Never commit the secret.

How it behaves: an email that already has an account signs straight in (pending teachers and suspended accounts are still
blocked). A new person picks student or teacher, gives a date of birth and consent on a short "Finish signing up" page;
teachers still wait for admin approval. Accounts made this way have no password; they always use Google.

## Good to know

- **Forgotten passwords:** with no mail server and `SHOW_RESET_LINK` off, a user who forgets their password cannot reset it
  themselves. An admin can create a new account for them; adding email (or an admin "reset password" button) is a later step.
- **Clean-up of old data:** run `php scripts/retention_cleanup.php` now and then from the Railway shell (or as a Railway cron
  service) to delete old logs and saved AI drafts, as promised in the privacy notice.
- **Updating:** push to GitHub and Railway redeploys. A new database column or table must be added to the live database
  too: run the matching `sql/migrate_*.sql` against it once (Railway MySQL → Data → Query, or `railway connect MySQL`),
  leaving out its `USE shikkhabridge;` line.
