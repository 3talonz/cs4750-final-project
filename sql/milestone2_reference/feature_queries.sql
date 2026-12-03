/*
UVA SideQuest - CS 4750
Additional SQL query templates for planned app features.

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc
*/

-- ============================ EXPLORE / DISCOVERY ============================

-- Browse the most recently created public quests.
SELECT q.quest_id, q.title, q.difficulty, q.created_at,
       u.username AS creator
FROM quest q
JOIN users u ON u.user_id = q.user_id
WHERE q.status = 'active'
ORDER BY q.created_at DESC, q.quest_id DESC
LIMIT 20 OFFSET 0;

-- Search public quests by keyword, difficulty, and a tag.
SELECT q.quest_id, q.title, q.difficulty, q.description
FROM quest q
WHERE q.status = 'active'
  AND (q.title LIKE '%library%' OR q.description LIKE '%library%')
  AND q.difficulty = 'easy'
  AND EXISTS (
      SELECT 1
      FROM tagged_with tw
      JOIN tag t ON t.tag_id = tw.tag_id
      WHERE tw.quest_id = q.quest_id AND t.name = 'nature'
  )
ORDER BY q.created_at DESC;

-- Sort public quests by average review rating and popularity.
SELECT q.quest_id, q.title, q.difficulty,
       ROUND(COALESCE(rv.avg_rating, 0), 2) AS avg_rating,
       COALESCE(pc.participant_count, 0) AS participant_count
FROM quest q
LEFT JOIN (
    SELECT p.quest_id, AVG(r.rating) AS avg_rating
    FROM review r
    JOIN participation p ON p.participation_id = r.participation_id
    GROUP BY p.quest_id
) rv ON rv.quest_id = q.quest_id
LEFT JOIN (
    SELECT quest_id, COUNT(*) AS participant_count
    FROM participation
    GROUP BY quest_id
) pc ON pc.quest_id = q.quest_id
WHERE q.status = 'active'
ORDER BY avg_rating DESC, participant_count DESC, q.created_at DESC
LIMIT 20;

-- Get full quest details, creator, and comma-separated tags.
SELECT q.quest_id, q.title, q.description, q.difficulty, q.status,
       u.username AS creator,
       GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') AS tags
FROM quest q
JOIN users u ON u.user_id = q.user_id
LEFT JOIN tagged_with tw ON tw.quest_id = q.quest_id
LEFT JOIN tag t ON t.tag_id = tw.tag_id
WHERE q.quest_id = 0
GROUP BY q.quest_id, q.title, q.description, q.difficulty,
         q.status, u.username;

-- Get tasks in their intended display order.
SELECT task_num, order_index, task_description
FROM task
WHERE quest_id = 0
ORDER BY order_index;

-- Show reviews on a quest with review author usernames.
SELECT r.review_id, u.username, r.rating, r.comment, r.created_at
FROM review r
JOIN participation p ON p.participation_id = r.participation_id
JOIN users u ON u.user_id = p.user_id
WHERE p.quest_id = 0
ORDER BY r.created_at DESC;


-- ============================ DASHBOARD / USER HISTORY ============================

-- List a user's joined quests, with total tasks and completion percent.
SELECT p.participation_id, q.quest_id, q.title, p.joined_at,
       COUNT(t.task_num) AS total_tasks,
       SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END)
           AS completed_tasks,
       ROUND(100.0 * SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END)
           / NULLIF(COUNT(t.task_num), 0), 2) AS completion_pct
FROM participation p
JOIN quest q ON q.quest_id = p.quest_id
JOIN task t ON t.quest_id = p.quest_id
LEFT JOIN progresses_on po
       ON po.participation_id = p.participation_id
      AND po.task_num = t.task_num
WHERE p.user_id = 0
GROUP BY p.participation_id, q.quest_id, q.title, p.joined_at
ORDER BY p.joined_at DESC;

-- Get the task checklist and completion timestamps for one participation.
SELECT t.task_num, t.order_index, t.task_description, po.completed_at
FROM participation p
JOIN task t ON t.quest_id = p.quest_id
LEFT JOIN progresses_on po
       ON po.participation_id = p.participation_id
      AND po.task_num = t.task_num
WHERE p.participation_id = 0 AND p.user_id = 0
ORDER BY t.order_index;

-- Find quests authored by a user (e.g. "My Created Quests").
SELECT quest_id, status, title, difficulty, created_at
FROM quest
WHERE user_id = 0
ORDER BY created_at DESC;

-- List completed live quests AND archived completed quests.
SELECT q.quest_id AS original_quest_id, q.title,
       MAX(po.completed_at) AS completed_at,
       'live' AS source
FROM participation p
JOIN quest q ON q.quest_id = p.quest_id
JOIN task t ON t.quest_id = p.quest_id
LEFT JOIN progresses_on po
       ON po.participation_id = p.participation_id
      AND po.task_num = t.task_num
WHERE p.user_id = 0
GROUP BY p.participation_id, q.quest_id, q.title
HAVING COUNT(po.completed_at) = COUNT(t.task_num)
UNION ALL
SELECT aq.original_quest_id, aq.title, af.completed_at,
       'archived' AS source
FROM archived_for af
JOIN archived_quest aq ON aq.archive_id = af.archive_id
WHERE af.user_id = 0
ORDER BY completed_at DESC;

-- Count a user's completed quests (input to the PRIVATE rank logic).
SELECT
    (SELECT COUNT(*)
     FROM participation p
     WHERE p.user_id = 0
       AND EXISTS (
           SELECT 1 FROM task t WHERE t.quest_id = p.quest_id
       )
       AND NOT EXISTS (
           SELECT 1
           FROM task t
           LEFT JOIN progresses_on po
                  ON po.participation_id = p.participation_id
                 AND po.task_num = t.task_num
           WHERE t.quest_id = p.quest_id
             AND po.completed_at IS NULL
       ))
    +
    (SELECT COUNT(*)
     FROM archived_for af
     WHERE af.user_id = 0) AS completed_quest_count;

-- Show a user's archived quests with historical details.
SELECT aq.archive_id, aq.original_quest_id, aq.title,
       aq.description, aq.difficulty, af.completed_at
FROM archived_for af
JOIN archived_quest aq ON aq.archive_id = af.archive_id
WHERE af.user_id = 0
ORDER BY af.completed_at DESC;

-- Retrieve tasks saved in a particular archive.
SELECT order_index, task_description
FROM archived_tasks
WHERE archive_id = 0
ORDER BY order_index;

-- Retrieve historical tags saved in a particular archive.
SELECT archived_tag
FROM archived_tags
WHERE archive_id = 0
ORDER BY archived_tag;

-- ============================ MODERATION / VALIDATION ============================

-- Admin moderation queue: reports with no resolution yet.
SELECT r.report_id, r.created_at, r.reason,
       u.username AS reporter,
       CASE
           WHEN tq.report_id IS NOT NULL THEN 'quest'
           WHEN tc.report_id IS NOT NULL THEN 'completion'
           ELSE 'missing target'
       END AS target_type,
       tq.quest_id, tc.participation_id
FROM report r
JOIN users u ON u.user_id = r.user_id
LEFT JOIN resolves rs ON rs.report_id = r.report_id
LEFT JOIN targets_quest tq ON tq.report_id = r.report_id
LEFT JOIN targets_completion tc ON tc.report_id = r.report_id
WHERE rs.report_id IS NULL
ORDER BY r.created_at ASC;

-- Can a creator edit a quest and its tasks right now?
SELECT q.quest_id, q.title
FROM quest q
WHERE q.quest_id = 0 AND q.user_id = 0
  AND NOT EXISTS (
      SELECT 1 FROM participation p WHERE p.quest_id = q.quest_id
  );

-- ============================ APPLICATION WRITE OPERATIONS ============================

-- Join an active quest and initialize task progress atomically.
-- Use ONE database connection for the transaction. The @did_join guard
-- prevents using an old LAST_INSERT_ID() when the join is rejected.
-- Roll back on any SQL error; do not duplicate progress insertion if an
-- AFTER INSERT trigger already handles it.
START TRANSACTION;

INSERT INTO participation (joined_at, user_id, quest_id)
SELECT current_timestamp(), 0, q.quest_id
FROM quest q
WHERE q.quest_id = 0 AND q.status = 'active'
  AND EXISTS (SELECT 1 FROM task t WHERE t.quest_id = q.quest_id)
  AND NOT EXISTS (
      SELECT 1 FROM participation p
      WHERE p.user_id = 0 AND p.quest_id = q.quest_id
  );

SET @did_join = ROW_COUNT();
SET @joined_participation_id = IF(@did_join = 1, LAST_INSERT_ID(), NULL);

INSERT INTO progresses_on (participation_id, task_num, completed_at)
SELECT @joined_participation_id, t.task_num, NULL
FROM task t
WHERE t.quest_id = 0 AND @did_join = 1;

COMMIT;

-- Mark a task complete for the authenticated participant.
-- Joining requires one progress row per task before this is used.
UPDATE progresses_on po
JOIN participation p ON p.participation_id = po.participation_id
JOIN task t ON t.quest_id = p.quest_id AND t.task_num = po.task_num
SET po.completed_at = current_timestamp()
WHERE p.user_id = 0
  AND po.participation_id = 0
  AND po.task_num = 0
  AND po.completed_at IS NULL;

-- Uncheck a task for the authenticated participant.
UPDATE progresses_on po
JOIN participation p ON p.participation_id = po.participation_id
SET po.completed_at = NULL
WHERE p.user_id = 0
  AND po.participation_id = 0
  AND po.task_num = 0;

-- Leave a quest ONLY while at least one task is unfinished.
DELETE p FROM participation p
WHERE p.participation_id = 0 AND p.user_id = 0
  AND EXISTS (
      SELECT 1
      FROM task t
      LEFT JOIN progresses_on po
             ON po.participation_id = p.participation_id
            AND po.task_num = t.task_num
      WHERE t.quest_id = p.quest_id
        AND po.completed_at IS NULL
  );

-- Submit a review only for a completed participation, without self-review and without a duplicate review.
INSERT INTO review (rating, created_at, comment, participation_id)
SELECT 5, current_timestamp(), '', p.participation_id
FROM participation p
JOIN quest q ON q.quest_id = p.quest_id
WHERE p.participation_id = 0 AND p.user_id = 0
  AND q.user_id <> p.user_id
  AND NOT EXISTS (
      SELECT 1 FROM review r WHERE r.participation_id = p.participation_id
  )
  AND EXISTS (
      SELECT 1 FROM task t WHERE t.quest_id = p.quest_id
  )
  AND NOT EXISTS (
      SELECT 1
      FROM task t
      LEFT JOIN progresses_on po
             ON po.participation_id = p.participation_id
            AND po.task_num = t.task_num
      WHERE t.quest_id = p.quest_id
        AND po.completed_at IS NULL
  );

-- Resolve a report as an admin
INSERT INTO resolves (report_id, user_id, action_taken, resolved_at)
SELECT r.report_id, a.user_id, 'dismissed', current_timestamp()
FROM report r
JOIN admin a ON a.user_id = 0
WHERE r.report_id = 0
  AND r.created_at <= current_timestamp()
  AND NOT EXISTS (
      SELECT 1 FROM resolves rs WHERE rs.report_id = r.report_id
  );