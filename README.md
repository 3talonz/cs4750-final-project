# UVA SideQuest Final deliverable

Ethan Le (hkj7zy)
Kareem Fenaish (bpk9yc)
Kwame Amponsah (vfy7pe)
Varun Saxena (kpy4fm)

A PHP + MySQL web app that turns places around Grounds into quests: join a quest, check off its stops, earn a private rank, review it, and flag low-effort quests or suspicious completions for moderators.

- **Database:** Google Cloud SQL for MySQL 8.0, instance `sidequest-db`, database `sidequest`
- **App:** Google App Engine standard, PHP 8.3 runtime, PDO (`pdo_mysql`)
- **Live URL:** https://cs4750db-509514.uk.r.appspot.com

## Repository layout

```
index.php                     front controller and route table (App Engine sends every request here)
src/bootstrap.php             sessions, security headers, PDO connection (role-based DB account), CSRF, helpers
src/model.php                 queries and business rules (join, progress, archive-on-delete, explore, rank)
src/handlers.php              one function per route
views/                        PHP templates
assets/style.css              design system (CSS variables / tokens)
assets/app.js                 dynamic behaviour: live Explore filtering, check-off without reload, task editor
sql/01_schema.sql             CREATE TABLE for all 17 tables (Milestone 2, unchanged)
sql/02_seed_data.sql          seed data (Milestone 2, unchanged)
sql/03_final_additions.sql    indexes + quest AUTO_INCREMENT start
sql/04_security.sql           roles, GRANTs, DB accounts (database-level security)
sql/milestone2_reference/     Milestone 2 query templates for reference
deploy/gcp_setup.sh           one-shot Cloud SQL + App Engine setup and deploy
deploy/build_sql.sh           bundles sql/01-04 with passwords into build/all.sql
app.yaml.template             App Engine config (the real app.yaml is generated; it holds secrets)
php.ini                       production PHP settings (errors hidden, sessions in /tmp)
```

## Deploy to GCP

Requirements: a GCP project with billing enabled (the course GCP credits work) and Google Cloud Shell.

1. Open **Cloud Shell** (console.cloud.google.com → `>_` icon) and get the code:
   ```bash
   git clone <your GitHub repo URL> sidequest && cd sidequest
   ```
   For a private repo, use a GitHub personal access token (Contents: read-only) as the password. Or upload a zip through Cloud Shell's **⋮ → Upload** and `unzip` it.
2. Run the setup script with your **project ID**. This is the id shown in parentheses in the Cloud Shell prompt, not the instance name:
   ```bash
   PROJECT_ID=<your-project-id> bash deploy/gcp_setup.sh
   ```
   It enables the APIs, creates the Cloud SQL instance `sidequest-db` (MySQL 8.0, Enterprise edition, `db-f1-micro`, region `us-east4`), creates the `sidequest` database, generates passwords into `deploy/.secrets`, and loads `build/all.sql` (schema, seed data, indexes, roles and users) through `gcloud sql connect`.
   **When MySQL asks for a password, paste the `ROOT_PASSWORD` the script prints.**
   Then it creates the App Engine app, grants its service account `roles/cloudsql.client`, writes `app.yaml`, and runs `gcloud app deploy`.

   If you created `sidequest-db` yourself in the console, pass the root password you chose, in single quotes:
   ```bash
   ROOT_PASSWORD='your-root-password' PROJECT_ID=<your-project-id> bash deploy/gcp_setup.sh
   ```
   Generated passwords meet Cloud SQL's password policy (lowercase, uppercase, number and symbol). If a run fails partway, keep `deploy/.secrets` and run the script again: it holds the instance's root password. If you lost that file, set a new root password and pass it as `ROOT_PASSWORD` as shown above:
   ```bash
   gcloud sql users set-password root --host=% --instance=sidequest-db --prompt-for-password
   ```
   Without `deploy/.secrets`, do not use `SKIP_SQL=1`: the app's database passwords are regenerated and only take effect when the SQL is loaded, which also resets the data.
3. Open the URL printed at the end. Sign in with a seed account:
   - student: `ethan_le` / `SeedPassword1!`
   - admin (moderator): `kareem_fenaish` / `SeedPassword2!` (also `varun_saxena` / `SeedPassword4!`)
   - any seed user `n` (1–20) uses `SeedPassword<n>!`
4. Redeploy after code changes without resetting data: `SKIP_SQL=1 PROJECT_ID=<id> bash deploy/gcp_setup.sh`. Running it **without** `SKIP_SQL=1` drops the tables and reloads the seed data.
5. Screenshots for the report: Cloud SQL → `sidequest-db` overview page, Cloud SQL Studio (sign in as root, database `sidequest`) showing the table list and `SELECT COUNT(*) FROM quest;`, and App Engine → Versions.
6. After grading, stop billing: `gcloud sql instances patch sidequest-db --activation-policy=NEVER`

If `gcloud sql connect ... < build/all.sql` does not accept piped input in your shell, run it interactively instead, then rerun the script with `SKIP_SQL=1`:
```bash
gcloud sql connect sidequest-db --user=root
mysql> source build/all.sql
```

## Run locally (any MySQL 8.0 server)

Requires PHP 8.1+ with `pdo_mysql`.

```bash
# 1. bundle the SQL with passwords of your choice (each needs lower, upper, number and symbol)
APP_USER_PASSWORD='Local-user1' APP_ADMIN_PASSWORD='Local-admin1' DEV_PASSWORD='Local-dev1' GRADER_PASSWORD='Local-grader1' bash deploy/build_sql.sh
# 2. load it
mysql -u root -p < build/all.sql
# 3. run the app
DB_HOST=127.0.0.1 DB_NAME=sidequest \
DB_APP_USER=sq_app_user DB_APP_PASS='Local-user1' DB_ADMIN_USER=sq_app_admin DB_ADMIN_PASS='Local-admin1' \
php -S localhost:8080 index.php
```
To use the Cloud SQL database from a laptop instead, run the Cloud SQL Auth Proxy (`cloud-sql-proxy <CONNECTION_NAME>`) and keep `DB_HOST=127.0.0.1`.

## Feature → table map (all 17 tables are used)

| Feature | Tables |
|---|---|
| Register / sign in / account settings | users, admin |
| Explore (search, difficulty + tag filter, 6 sort orders, live updates) | quest, users, tag, tagged_with, participation, review, task |
| Create / edit / delete quest | quest, task, tagged_with, tag |
| Join / leave / check off stops (AJAX) | participation, progresses_on, task |
| Reviews (add / edit / delete) | review, participation |
| Flag a quest or a completion | report, targets_quest, targets_completion |
| Moderation queue, hide / restore, reject completion, tag vocabulary | resolves, admin, report, targets_*, quest, progresses_on, review, tag |
| Delete a quest someone finished → archive | archived_quest, archived_for, archived_tags, archived_tasks |
| Dashboard, private rank, completed history (sort + tag filter), CSV/JSON export | participation, progresses_on, task, quest, archived_for, archived_quest, archived_tags, archived_tasks, review |
