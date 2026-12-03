/*
UVA SideQuest - CS 4750 Final Deliverable
Additions run AFTER 01_schema.sql and 02_seed_data.sql.
No table structure changes: the 17 BCNF tables from Milestone 1/2 are unchanged.

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)
Host: Google Cloud SQL for MySQL 8.0, database `sidequest`
*/

-- 1. Quest ids must never be reused or collide with an archived original_quest_id.
--    The seed archives use original_quest_id 101-103, so live quests start at 1000.
ALTER TABLE quest AUTO_INCREMENT = 1000;

-- 2. Secondary indexes for the app's hottest read paths.
--    Explore page: WHERE status = 'active' ORDER BY created_at
CREATE INDEX idx_quest_status_created ON quest (status, created_at);
--    "My created quests" and creator lookups
CREATE INDEX idx_quest_creator ON quest (user_id);
--    participant counts / "who finished this quest"
CREATE INDEX idx_participation_quest ON participation (quest_id);
--    tag filter on Explore (tagged_with PK is (quest_id, tag_id), so tag_id alone needs its own index)
CREATE INDEX idx_tagged_with_tag ON tagged_with (tag_id);
