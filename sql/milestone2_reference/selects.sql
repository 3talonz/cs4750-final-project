/*
UVA SideQuest - CS 4750 Milestone 2
Database schema: SELECT statement templates for 16 tables (excluding admin)

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc

Uses 0 as ID placeholder and '' as text placeholder.
*/

SELECT * FROM users
    WHERE user_id = 0;

SELECT * FROM quest
    WHERE quest_id = 0;

SELECT * FROM task
    WHERE quest_id = 0 AND task_num = 0;

SELECT * FROM participation
    WHERE participation_id = 0;

SELECT * FROM progresses_on
    WHERE participation_id = 0 AND task_num = 0;

SELECT * FROM review
    WHERE review_id = 0;

SELECT * FROM tag
    WHERE tag_id = 0;

SELECT * FROM tagged_with
    WHERE quest_id = 0 AND tag_id = 0;

SELECT * FROM report
    WHERE report_id = 0;

SELECT * FROM resolves
    WHERE report_id = 0;

SELECT * FROM targets_quest
    WHERE report_id = 0;

SELECT * FROM targets_completion
    WHERE report_id = 0;

SELECT * FROM archived_quest
    WHERE archive_id = 0;

SELECT * FROM archived_for
    WHERE user_id = 0 AND archive_id = 0;

SELECT * FROM archived_tasks
    WHERE archive_id = 0 AND order_index = 0;

SELECT * FROM archived_tags
    WHERE archive_id = 0 AND archived_tag = '';
