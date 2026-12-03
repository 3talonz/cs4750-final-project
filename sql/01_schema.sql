/* 
UVA SideQuest - CS 4750 Milestone 2
Database schema: CREATE TABLE statements for all 17 tables

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc
*/


-- Drop tables in reverse dependency order.
-- A table must be dropped before any table it references.
DROP TABLE IF EXISTS archived_tasks;
DROP TABLE IF EXISTS archived_tags;
DROP TABLE IF EXISTS archived_for;
DROP TABLE IF EXISTS archived_quest;
DROP TABLE IF EXISTS targets_completion;
DROP TABLE IF EXISTS targets_quest;
DROP TABLE IF EXISTS resolves;
DROP TABLE IF EXISTS report;
DROP TABLE IF EXISTS tagged_with;
DROP TABLE IF EXISTS tag;
DROP TABLE IF EXISTS review;
DROP TABLE IF EXISTS progresses_on;
DROP TABLE IF EXISTS participation;
DROP TABLE IF EXISTS task;
DROP TABLE IF EXISTS quest;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS users;

-- 1. users
-- Usernames and emails are unique;accounts use @virginia.edu emails.
-- Accounts are never deleted, so foreign keys that reference users use default policy (reject the delete).
CREATE TABLE users (
    user_id        INT           NOT NULL AUTO_INCREMENT,
    username       VARCHAR(50)   NOT NULL,
    email          VARCHAR(100)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE (username),
    UNIQUE (email),
    CONSTRAINT chk_users_email CHECK (email LIKE '%@virginia.edu')
);

-- 2. admin  (subclass of users)
CREATE TABLE admin (
    user_id  INT  NOT NULL,
    PRIMARY KEY (user_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- 3. quest
-- user_id = the quest's creator.
CREATE TABLE quest (
    quest_id     INT           NOT NULL AUTO_INCREMENT,
    status       VARCHAR(10)   NOT NULL DEFAULT 'active',
    title        VARCHAR(100)  NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    difficulty   VARCHAR(10)   NOT NULL,
    description  TEXT          NOT NULL,
    user_id      INT           NOT NULL,
    PRIMARY KEY (quest_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT chk_quest_status     CHECK (status IN ('active', 'hidden')),
    CONSTRAINT chk_quest_difficulty CHECK (difficulty IN ('easy', 'medium', 'hard'))
);

-- 4. task  (weak entity under quest; key = quest_id + task_num)
-- order_index is unique within each quest.
-- Deleting a quest deletes its tasks (cascade).
CREATE TABLE task (
    quest_id          INT           NOT NULL,
    task_num          INT           NOT NULL,
    order_index       INT           NOT NULL,
    task_description  VARCHAR(255)  NOT NULL,
    PRIMARY KEY (quest_id, task_num),
    UNIQUE (quest_id, order_index),
    FOREIGN KEY (quest_id) REFERENCES quest(quest_id) ON DELETE CASCADE
);

-- 5. participation
-- At most one participation per user-quest pair.
-- Deleting a quest deletes its participations (cascade).
CREATE TABLE participation (
    participation_id  INT       NOT NULL AUTO_INCREMENT,
    joined_at         DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_id           INT       NOT NULL,
    quest_id          INT       NOT NULL,
    PRIMARY KEY (participation_id),
    UNIQUE (user_id, quest_id),
    FOREIGN KEY (user_id)  REFERENCES users(user_id),
    FOREIGN KEY (quest_id) REFERENCES quest(quest_id) ON DELETE CASCADE
);

-- 6. progresses_on  (one row per task per participation)
-- completed_at NULL means the task is not complete yet.
-- Leaving a quest (deleting the participation) deletes its progress.
CREATE TABLE progresses_on (
    participation_id  INT       NOT NULL,
    task_num          INT       NOT NULL,
    completed_at      DATETIME  NULL,
    PRIMARY KEY (participation_id, task_num),
    FOREIGN KEY (participation_id) REFERENCES participation(participation_id) ON DELETE CASCADE
);

-- 7. review
-- At most one review per participation; rating is an integer 1-5.
CREATE TABLE review (
    review_id         INT       NOT NULL AUTO_INCREMENT,
    rating            INT       NOT NULL,
    created_at        DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    comment           TEXT      NULL,
    participation_id  INT       NOT NULL,
    PRIMARY KEY (review_id),
    UNIQUE (participation_id),
    FOREIGN KEY (participation_id) REFERENCES participation(participation_id) ON DELETE CASCADE,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
);

-- 8. tag  (shared vocabulary; names are unique)
CREATE TABLE tag (
    tag_id  INT          NOT NULL AUTO_INCREMENT,
    name    VARCHAR(50)  NOT NULL,
    PRIMARY KEY (tag_id),
    UNIQUE (name)
);

-- 9. tagged_with  (M:N between quest and tag)
-- Deleting a quest removes its tag links; the tags themselves stay (no cascade).
CREATE TABLE tagged_with (
    quest_id  INT  NOT NULL,
    tag_id    INT  NOT NULL,
    PRIMARY KEY (quest_id, tag_id),
    FOREIGN KEY (quest_id) REFERENCES quest(quest_id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id)   REFERENCES tag(tag_id)
);


-- 10. report
-- user_id = the user who filed the report.
CREATE TABLE report (
    report_id   INT           NOT NULL AUTO_INCREMENT,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reason      VARCHAR(255)  NOT NULL,
    user_id     INT           NOT NULL,
    PRIMARY KEY (report_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- 11. resolves
-- Each report is resolved at most once, and only by an admin
-- (user_id references admin, not users).
CREATE TABLE resolves (
    report_id     INT           NOT NULL,
    user_id       INT           NOT NULL,
    action_taken  VARCHAR(100)  NOT NULL,
    resolved_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (report_id),
    FOREIGN KEY (report_id) REFERENCES report(report_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES admin(user_id)
);

-- 12. targets_quest  (report targets a quest)
CREATE TABLE targets_quest (
    report_id  INT  NOT NULL,
    quest_id   INT  NOT NULL,
    PRIMARY KEY (report_id),
    FOREIGN KEY (report_id) REFERENCES report(report_id) ON DELETE CASCADE,
    FOREIGN KEY (quest_id)  REFERENCES quest(quest_id)   ON DELETE CASCADE
);

-- 13. targets_completion  (report targets another user's completion)
CREATE TABLE targets_completion (
    report_id         INT  NOT NULL,
    participation_id  INT  NOT NULL,
    PRIMARY KEY (report_id),
    FOREIGN KEY (report_id)        REFERENCES report(report_id) ON DELETE CASCADE,
    FOREIGN KEY (participation_id) REFERENCES participation(participation_id) ON DELETE CASCADE
);

-- 14. archived_quest  (read-only snapshot of a deleted quest)
-- original_quest_id is historical info only, not a foreign key.
CREATE TABLE archived_quest (
    archive_id         INT           NOT NULL AUTO_INCREMENT,
    original_quest_id  INT           NOT NULL,
    title              VARCHAR(100)  NOT NULL,
    description        TEXT          NOT NULL,
    difficulty         VARCHAR(10)   NOT NULL,
    PRIMARY KEY (archive_id),
    UNIQUE (original_quest_id),
    CONSTRAINT chk_archived_difficulty CHECK (difficulty IN ('easy', 'medium', 'hard'))
);

-- 15. archived_for  (M:N between users and archived_quest)
CREATE TABLE archived_for (
    user_id       INT       NOT NULL,
    archive_id    INT       NOT NULL,
    completed_at  DATETIME  NOT NULL,
    PRIMARY KEY (user_id, archive_id),
    FOREIGN KEY (user_id)    REFERENCES users(user_id),
    FOREIGN KEY (archive_id) REFERENCES archived_quest(archive_id)
);


-- 16. archived_tags  (multivalued attribute of archived_quest)
CREATE TABLE archived_tags (
    archive_id    INT          NOT NULL,
    archived_tag  VARCHAR(50)  NOT NULL,
    PRIMARY KEY (archive_id, archived_tag),
    FOREIGN KEY (archive_id) REFERENCES archived_quest(archive_id)
);


-- 17. archived_tasks  (multivalued composite attribute of archived_quest)
CREATE TABLE archived_tasks (
    archive_id        INT           NOT NULL,
    order_index       INT           NOT NULL,
    task_description  VARCHAR(255)  NOT NULL,
    PRIMARY KEY (archive_id, order_index),
    FOREIGN KEY (archive_id) REFERENCES archived_quest(archive_id)
);


/*
ADDITIONAL NOTES:
Rules from Milestone 1 that a CREATE TABLE cannot enforce.
    * progress rows only for tasks in the participation's own quest
    * joining a quest creates one progress row per task
    * hidden quests accept no new participations
    * only completed participations may be reviewed; no self-review
    * completed_at may not precede joined_at
    * resolved_at >= the report's created_at
    * each report has exactly one target (quest OR completion)
    * deleting a quest: archive first, then delete, and also delete the
    report rows that targeted it (cascade removes the targets_quest /
    targets_completion rows but not the parent report row)
*/
