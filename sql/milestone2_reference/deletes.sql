/*
UVA SideQuest - CS 4750 Milestone 2
Database schema: DELETE statement templates for 16 tables (barring admin, which is deleted manually)

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc

Uses 0 as ID placeholder

NOTE:
- Users are never deleted
- Deleting a quest requires archiving completed participation data FIRST.
  CASCADE removes related tasks, participations, progress, reviews, and links;
  it does NOT remove the parent report records for deleted report targets.
- Archived tables are read-only under normal application operation and should not be deleted.
*/

-- Archive first, and explicitly handle reports targeting this quest/completions.
DELETE FROM quest
    WHERE quest_id = 0;

DELETE FROM task
    WHERE quest_id = 0 AND task_num = 0;

-- Leaving an unfinished quest also deletes linked progress and reviews by cascade.
DELETE FROM participation
    WHERE participation_id = 0;

DELETE FROM progresses_on
    WHERE participation_id = 0 AND task_num = 0;

DELETE FROM review
    WHERE review_id = 0;

-- A tag cannot be deleted while referenced by tagged_with (without removing links).
DELETE FROM tag
    WHERE tag_id = 0;

DELETE FROM tagged_with
    WHERE quest_id = 0 AND tag_id = 0;

DELETE FROM report
    WHERE report_id = 0;

DELETE FROM resolves
    WHERE report_id = 0;

DELETE FROM targets_quest
    WHERE report_id = 0;

DELETE FROM targets_completion
    WHERE report_id = 0;