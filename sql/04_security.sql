/*
UVA SideQuest - CS 4750 Final Deliverable
Database-level security (access control) for Cloud SQL for MySQL 8.0.

Run as the Cloud SQL `root` user AFTER 01-03. deploy/gcp_setup.sh replaces the
__PLACEHOLDER__ passwords with values from environment variables before running it.

Principle: least privilege. Nobody except the DBA (Cloud SQL root) has global
privileges or GRANT OPTION. Privileges are given to ROLES, and roles to accounts.

  END USERS (the app never connects as root):
    sq_app_user_role   - what a signed-in student needs (also used for login/register)
    sq_app_admin_role  - sq_app_user_role + moderation privileges
    The PHP app picks the account from the session: admins -> sq_app_admin,
    everyone else -> sq_app_user. So even if app-level checks were bypassed, a
    regular user's connection physically cannot resolve reports or edit the tag vocabulary.

  DEVELOPERS (the four of us + a read-only grader account):
    sq_developer_role  - DML + DDL on sidequest.* but no DROP, no GRANT
    sq_readonly_role   - SELECT only
*/

USE sidequest;

-- ---------------------------------------------------------------- roles
CREATE ROLE IF NOT EXISTS 'sq_app_user_role', 'sq_app_admin_role',
                          'sq_developer_role', 'sq_readonly_role';

-- ------------------------------------------------ end user: regular user
-- users: register, read, edit own profile/password. Never DELETE (accounts are kept).
GRANT SELECT, INSERT, UPDATE ON sidequest.users          TO 'sq_app_user_role';
-- admin: read only (admin status is assigned manually by the DBA)
GRANT SELECT                 ON sidequest.admin          TO 'sq_app_user_role';
-- quest + task: creators create, edit and delete their own quests
GRANT SELECT, INSERT, UPDATE, DELETE ON sidequest.quest  TO 'sq_app_user_role';
GRANT SELECT, INSERT, UPDATE, DELETE ON sidequest.task   TO 'sq_app_user_role';
-- tag vocabulary: read only for users
GRANT SELECT                 ON sidequest.tag            TO 'sq_app_user_role';
GRANT SELECT, INSERT, DELETE ON sidequest.tagged_with    TO 'sq_app_user_role';
-- join / leave quests, check off tasks
GRANT SELECT, INSERT, DELETE ON sidequest.participation  TO 'sq_app_user_role';
GRANT SELECT, INSERT, UPDATE ON sidequest.progresses_on  TO 'sq_app_user_role';
-- reviews: write, edit, delete own
GRANT SELECT, INSERT, UPDATE, DELETE ON sidequest.review TO 'sq_app_user_role';
-- reports: file reports. DELETE is needed because deleting a quest also deletes
-- the reports that targeted it (Milestone 1 rule).
GRANT SELECT, INSERT, DELETE ON sidequest.report         TO 'sq_app_user_role';
GRANT SELECT, INSERT         ON sidequest.targets_quest      TO 'sq_app_user_role';
GRANT SELECT, INSERT         ON sidequest.targets_completion TO 'sq_app_user_role';
-- resolves: users may only see whether their report was handled
GRANT SELECT                 ON sidequest.resolves       TO 'sq_app_user_role';
-- archives are append-only and read-only: INSERT when a quest is deleted, never UPDATE/DELETE
GRANT SELECT, INSERT ON sidequest.archived_quest TO 'sq_app_user_role';
GRANT SELECT, INSERT ON sidequest.archived_for   TO 'sq_app_user_role';
GRANT SELECT, INSERT ON sidequest.archived_tags  TO 'sq_app_user_role';
GRANT SELECT, INSERT ON sidequest.archived_tasks TO 'sq_app_user_role';

-- ------------------------------------------------ end user: admin
GRANT 'sq_app_user_role' TO 'sq_app_admin_role';            -- inherits everything above
GRANT INSERT ON sidequest.resolves TO 'sq_app_admin_role';   -- resolve reports
GRANT INSERT, UPDATE, DELETE ON sidequest.tag TO 'sq_app_admin_role';  -- manage tag vocabulary

-- ------------------------------------------------ developers
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX,
      CREATE VIEW, SHOW VIEW, REFERENCES
   ON sidequest.* TO 'sq_developer_role';                    -- no DROP, no GRANT OPTION
GRANT SELECT ON sidequest.* TO 'sq_readonly_role';

-- ---------------------------------------------------------------- accounts
-- CREATE USER IF NOT EXISTS leaves an existing account's password alone, so each
-- ALTER USER below makes a re-run apply the current passwords.
-- App accounts ('%' because App Engine reaches Cloud SQL through the Cloud SQL proxy socket)
CREATE USER IF NOT EXISTS 'sq_app_user'@'%'  IDENTIFIED BY '__APP_USER_PASSWORD__';
CREATE USER IF NOT EXISTS 'sq_app_admin'@'%' IDENTIFIED BY '__APP_ADMIN_PASSWORD__';
ALTER USER 'sq_app_user'@'%' IDENTIFIED BY '__APP_USER_PASSWORD__';
ALTER USER 'sq_app_admin'@'%' IDENTIFIED BY '__APP_ADMIN_PASSWORD__';
GRANT 'sq_app_user_role'  TO 'sq_app_user'@'%';
GRANT 'sq_app_admin_role' TO 'sq_app_admin'@'%';
SET DEFAULT ROLE 'sq_app_user_role'  TO 'sq_app_user'@'%';
SET DEFAULT ROLE 'sq_app_admin_role' TO 'sq_app_admin'@'%';

-- Developer accounts, one per teammate
CREATE USER IF NOT EXISTS 'hkj7zy_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
CREATE USER IF NOT EXISTS 'bpk9yc_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
CREATE USER IF NOT EXISTS 'vfy7pe_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
CREATE USER IF NOT EXISTS 'kpy4fm_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
ALTER USER 'hkj7zy_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
ALTER USER 'bpk9yc_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
ALTER USER 'vfy7pe_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
ALTER USER 'kpy4fm_dev'@'%' IDENTIFIED BY '__DEV_PASSWORD__';
GRANT 'sq_developer_role' TO 'hkj7zy_dev'@'%', 'bpk9yc_dev'@'%', 'vfy7pe_dev'@'%', 'kpy4fm_dev'@'%';
SET DEFAULT ROLE 'sq_developer_role' TO 'hkj7zy_dev'@'%', 'bpk9yc_dev'@'%', 'vfy7pe_dev'@'%', 'kpy4fm_dev'@'%';

-- Read-only account for graders / demos (its own password, never the developers')
CREATE USER IF NOT EXISTS 'sq_grader'@'%' IDENTIFIED BY '__GRADER_PASSWORD__';
ALTER USER 'sq_grader'@'%' IDENTIFIED BY '__GRADER_PASSWORD__';
GRANT 'sq_readonly_role' TO 'sq_grader'@'%';
SET DEFAULT ROLE 'sq_readonly_role' TO 'sq_grader'@'%';

-- Explicitly make sure nothing is granted to PUBLIC-style anonymous access
-- (Cloud SQL has no anonymous users by default; this documents the intent).
-- REVOKE examples used when a teammate leaves the project:
--   REVOKE 'sq_developer_role' FROM 'vfy7pe_dev'@'%';
--   DROP USER 'vfy7pe_dev'@'%';

-- Verify:
--   SHOW GRANTS FOR 'sq_app_user'@'%' USING 'sq_app_user_role';
--   SHOW GRANTS FOR 'sq_app_admin'@'%' USING 'sq_app_admin_role';
