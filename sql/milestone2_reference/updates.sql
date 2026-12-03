/*
UVA SideQuest - CS 4750 Milestone 2
Database schema: UPDATE statement templates for 16 tables (barring admin, which is updated manually)

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc

Uses 0 as ID placeholder and '' as text placeholder.

NOTE:
- Archived tables are read-only under normal application operation and should not updated.
*/

UPDATE users
    SET username = '', email = '', password_hash = ''
    WHERE user_id = 0;

UPDATE quest
    SET status = 'active', title = '', difficulty = 'easy', description = ''
    WHERE quest_id = 0;

UPDATE task
    SET order_index = 0, task_description = ''
    WHERE quest_id = 0 AND task_num = 0;

UPDATE participation
    SET joined_at = current_timestamp()
    WHERE participation_id = 0;

-- Set completed_at = NULL instead to mark a task as incomplete.
UPDATE progresses_on
    SET completed_at = current_timestamp()
    WHERE participation_id = 0 AND task_num = 0;

UPDATE review
    SET rating = 1, comment = NULL
    WHERE review_id = 0;

UPDATE tag
    SET name = ''
    WHERE tag_id = 0;

UPDATE tagged_with
    SET tag_id = 0
    WHERE quest_id = 0 AND tag_id = 0;

UPDATE report
    SET reason = ''
    WHERE report_id = 0;

UPDATE resolves
    SET action_taken = '', resolved_at = current_timestamp()
    WHERE report_id = 0;

UPDATE targets_quest
    SET quest_id = 0
    WHERE report_id = 0;

UPDATE targets_completion
    SET participation_id = 0
    WHERE report_id = 0;