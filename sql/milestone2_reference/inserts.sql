/* 
UVA SideQuest - CS 4750 Milestone 2
Database schema: INSERT statements templates for 16 tables (barring admin, which is populated manually)

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc
*/

INSERT INTO users (username, email, password_hash, created_at) 
    VALUES ('', '', '', current_timestamp());

INSERT INTO quest (status, title, created_at, difficulty, description, user_id) 
    VALUES ('active', '', current_timestamp(), '', '', '');

INSERT INTO task (quest_id, task_num, order_index, task_description) 
    VALUES ('', '', '', '');

INSERT INTO participation (joined_at, user_id, quest_id) 
    VALUES (current_timestamp(), '', '');

INSERT INTO progresses_on (participation_id, task_num, completed_at) 
    VALUES ('', '', NULL);

INSERT INTO review (rating, created_at, comment, participation_id) 
    VALUES ('', current_timestamp(), NULL, '');

INSERT INTO tag (name) 
    VALUES ('');

INSERT INTO tagged_with (quest_id, tag_id) 
    VALUES ('', '');

INSERT INTO report (created_at, reason, user_id) 
    VALUES (current_timestamp(), '', '');

INSERT INTO resolves (report_id, user_id, action_taken, resolved_at) 
    VALUES ('', '', '', current_timestamp());

INSERT INTO targets_quest (report_id, quest_id) 
    VALUES ('', '');

INSERT INTO targets_completion (report_id, participation_id) 
    VALUES ('', '');

INSERT INTO archived_quest (original_quest_id, title, description, difficulty) 
    VALUES ('', '', '', '');

INSERT INTO archived_for (user_id, archive_id, completed_at) 
    VALUES ('', '', '');

INSERT INTO archived_tags (archive_id, archived_tag) 
    VALUES ('', '');

INSERT INTO archived_tasks (archive_id, order_index, task_description) 
    VALUES ('', '', '');