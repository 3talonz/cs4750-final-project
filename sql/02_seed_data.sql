/* 
UVA SideQuest - CS 4750 Milestone 2
Seed Data

Team: Ethan Le (hkj7zy), Kareem Fenaish (bpk9yc), Kwame Amponsah (vfy7pe), Varun Saxena (kpy4fm)

Host: UVA CS MySQL server, http://mysql01.cs.virginia.edu/phpmyadmin/
Database: bpk9yc
*/
-- Run against the bpk9yc database after all 17 tables exist and are EMPTY

-- 1. users (20)
INSERT INTO users (username, email, password_hash) VALUES
('ethan_le',       'hkj7zy@virginia.edu', SHA2('SeedPassword1!', 256)),
('kareem_fenaish', 'bpk9yc@virginia.edu', SHA2('SeedPassword2!', 256)),
('kwame_amponsah', 'vfy7pe@virginia.edu', SHA2('SeedPassword3!', 256)),
('varun_saxena',   'kpy4fm@virginia.edu', SHA2('SeedPassword4!', 256)),
('maya_chen',      'mc3xr@virginia.edu',  SHA2('SeedPassword5!', 256)),
('alex_ramos',     'ajr5kd@virginia.edu', SHA2('SeedPassword6!', 256)),
('priya_nair',     'pn2wz@virginia.edu',  SHA2('SeedPassword7!', 256)),
('jordan_webb',    'jtw9bq@virginia.edu', SHA2('SeedPassword8!', 256)),
('sofia_alvarez',  'sma4te@virginia.edu', SHA2('SeedPassword9!', 256)),
('liam_oconnor',   'lgo7hf@virginia.edu', SHA2('SeedPassword10!', 256)),
('nora_patel',     'np8cy@virginia.edu',  SHA2('SeedPassword11!', 256)),
('marcus_bell',    'mjb3qx@virginia.edu', SHA2('SeedPassword12!', 256)),
('hannah_park',    'hk6pd@virginia.edu',  SHA2('SeedPassword13!', 256)),
('diego_torres',   'dat2mn@virginia.edu', SHA2('SeedPassword14!', 256)),
('emma_foster',    'ecf5ra@virginia.edu', SHA2('SeedPassword15!', 256)),
('omar_haddad',    'oh4tj@virginia.edu',  SHA2('SeedPassword16!', 256)),
('chloe_nguyen',   'cn9vu@virginia.edu',  SHA2('SeedPassword17!', 256)),
('ben_wallace',    'bhw6kz@virginia.edu', SHA2('SeedPassword18!', 256)),
('isabel_cruz',    'icr3yd@virginia.edu', SHA2('SeedPassword19!', 256)),
('tyler_brooks',   'tgb8wp@virginia.edu', SHA2('SeedPassword20!', 256));

-- 2. admin (2: kareem, varun)
INSERT INTO admin (user_id) VALUES (2),(4);

-- 3. tag (16)
INSERT INTO tag (tag_id, name) VALUES
(1,'food'),(2,'outdoors'),(3,'historic'),(4,'libraries'),
(5,'transit'),(6,'grounds'),(7,'downtown'),(8,'hiking'),
(9,'coffee'),(10,'photography'),(11,'fitness'),(12,'athletics'),
(13,'museums'),(14,'free'),(15,'scenic'),(16,'engineering');

-- 4. quest (26)
INSERT INTO quest (quest_id, status, title, difficulty, description, user_id) VALUES
(1,  'active', 'Tour the Stacks', 'medium', 'Visit every major UVA library, from the grand reading rooms of Alderman to the quiet corners of the Music Library.', 2),
(2,  'active', 'Ride Every UTS Line', 'medium', 'Take every University Transit Service bus line at least once and see Grounds and the surrounding area from the window.', 1),
(3,  'active', 'Engineer Way Explorer', 'medium', 'Walk the Engineer''s Way and step inside Thornton, Rice, Olsson, and the other listed engineering buildings.', 4),
(4,  'hidden', 'Downtown Mall Dinner', 'easy', 'Eat at a restaurant on the Downtown Mall.', 7),
(5,  'active', 'Summit Carter Mountain', 'easy', 'Head up to Carter Mountain for the best view of Charlottesville and the Blue Ridge.', 3),
(6,  'active', 'Food Truck Crawl', 'easy', 'Eat at Sombreros, Got Dumplings, Otto Turkish, and Halal Kitchen.', 5),
(7,  'active', 'Dining Hall Trifecta', 'easy', 'Eat a meal at all three main UVA dining halls.', 6),
(8,  'active', 'Meal Swipe Marathon', 'medium', 'Use a meal swipe at Jamal Chicken, The Den, Pavilion XI, and Rising Roll.', 8),
(9,  'active', 'Chipotle Trifecta', 'easy', 'Eat at the Chipotle on the Corner, the one on Emmet Street, and the one on Route 29.', 9),
(10, 'active', 'Meet the Rotunda', 'easy', 'Visit Thomas Jefferson''s Rotunda and see it inside and out.', 1),
(11, 'active', 'Lawn Landmarks', 'medium', 'Walk the Lawn and find its most famous spots.', 3),
(12, 'active', 'Historic Grounds Tour', 'medium', 'Visit the oldest and most storied sites on Grounds.', 2),
(13, 'active', 'Three Sunrises', 'hard', 'Watch the sunrise from Carter Mountain, Observatory Hill, and the Rotunda steps.', 10),
(14, 'active', 'A Day at Monticello', 'medium', 'Spend a day at Jefferson''s home and take in the grounds.', 5),
(15, 'active', 'Michie Tavern Stop', 'easy', 'Visit the historic tavern near Monticello.', 6),
(16, 'active', 'Downtown Mall Stroll', 'easy', 'Walk the full length of the Downtown Mall and hit its landmarks.', 4),
(17, 'active', 'Charlottesville Park Hop', 'medium', 'Visit McIntire Park, Riverview Park, Pen Park, and Ivy Creek Natural Area.', 8),
(18, 'active', 'Rivanna Trail Sampler', 'medium', 'Walk three different sections of the Rivanna Trail.', 9),
(19, 'active', 'Conquer Humpback Rock', 'hard', 'Hike Humpback Rock on the Blue Ridge Parkway.', 7),
(20, 'active', 'Corner Eats', 'easy', 'Eat at Bodo''s Bagels, Littlejohn''s Deli, Take It Away, and Roots Natural Kitchen.', 10),
(21, 'active', 'Cville Coffee Crawl', 'easy', 'Try Mudhouse Coffee, Shenandoah Joe, Greenberry''s, and Grit Coffee.', 3),
(22, 'active', 'Cavalier Venue Tour', 'medium', 'Visit Scott Stadium, John Paul Jones Arena, Klockner Stadium, and Davenport Field.', 1),
(23, 'active', 'Museum Hop', 'easy', 'Visit the Fralin Museum, Kluge-Ruhe, the Virginia Discovery Museum, and the Jefferson School African American Heritage Center.', 2),
(24, 'active', 'Free Fitness', 'easy', 'Check out the three main UVA gyms.', 6),
(25, 'active', 'Photograph the Grounds', 'easy', 'Photograph the Rotunda, Old Cabell Hall, the Lawn, and the Amphitheater.', 5),
(26, 'active', 'Dairy Market Day', 'easy', 'Spend an afternoon at the Dairy Market.', 4);

-- 5. task (100)
INSERT INTO task (quest_id, task_num, order_index, task_description) VALUES
(1,1,1,'Visit Alderman Library'),(1,2,2,'Visit Shannon Library'),(1,3,3,'Visit Clemons Library'),(1,4,4,'Visit Brown Science and Engineering Library'),
(1,5,5,'Visit Fine Arts Library'),(1,6,6,'Visit Music Library'),(1,7,7,'Visit Health Sciences Library'),(1,8,8,'Visit the Law Library'),
(2,1,1,'Ride the Blue line'),(2,2,2,'Ride the Gold line'),(2,3,3,'Ride the Red line'),(2,4,4,'Ride the Night Pilot'),
(2,5,5,'Ride the Purple line'),(2,6,6,'Ride the Green line'),(2,7,7,'Ride the Orange line'),
(3,1,1,'Visit Thornton Hall'),(3,2,2,'Visit Rice Hall'),(3,3,3,'Visit Olsson Hall'),(3,4,4,'Visit the Mechanical Engineering Building'),
(3,5,5,'Visit the Chemical Engineering Building'),(3,6,6,'Visit the Materials Science Building'),(3,7,7,'Visit Wilsdorf Hall'),
(4,1,1,'Eat at a restaurant on the Downtown Mall'),
(5,1,1,'Drive or ride up to Carter Mountain'),(5,2,2,'Try a cider donut at the top'),(5,3,3,'Take a photo of the view'),
(6,1,1,'Eat at Sombreros'),(6,2,2,'Eat at Got Dumplings'),(6,3,3,'Eat at Otto Turkish'),(6,4,4,'Eat at Halal Kitchen'),
(7,1,1,'Eat at Observatory Hill (O-Hill) dining hall'),(7,2,2,'Eat at Runk dining hall'),(7,3,3,'Eat at Newcomb dining hall'),
(8,1,1,'Use a meal swipe at Jamal Chicken'),(8,2,2,'Use a meal swipe at The Den'),(8,3,3,'Use a meal swipe at Pavilion XI'),(8,4,4,'Use a meal swipe at Rising Roll'),
(9,1,1,'Eat at the Chipotle on the Corner'),(9,2,2,'Eat at the Chipotle on Emmet Street'),(9,3,3,'Eat at a third Chipotle on Route 29'),
(10,1,1,'Take a photo on the Rotunda steps'),(10,2,2,'Walk inside the Rotunda'),
(11,1,1,'Walk the full length of the Lawn'),(11,2,2,'Find the Edgar Allan Poe room'),(11,3,3,'Visit a Pavilion garden'),
(11,4,4,'Find the Thomas Jefferson statue by the Rotunda'),(11,5,5,'Visit the Lawn at sunset'),
(12,1,1,'Visit the University Chapel'),(12,2,2,'Visit Old Cabell Hall'),(12,3,3,'Visit the UVA Cemetery'),(12,4,4,'Visit the Rotunda'),
(13,1,1,'Watch a sunrise from Carter Mountain'),(13,2,2,'Watch a sunrise from Observatory Hill'),(13,3,3,'Watch a sunrise from the Rotunda steps'),
(14,1,1,'Tour Monticello'),(14,2,2,'Walk Mulberry Row'),(14,3,3,'Explore the Monticello gardens'),(14,4,4,'Visit Jefferson''s grave'),
(15,1,1,'Eat lunch at Michie Tavern'),(15,2,2,'Tour the Michie Tavern grounds'),
(16,1,1,'See a show or stop by the Paramount Theater'),(16,2,2,'Visit the Ting Pavilion'),(16,3,3,'Visit the Ice Park'),
(16,4,4,'Visit the Virginia Discovery Museum'),(16,5,5,'Browse New Dominion Bookshop'),
(17,1,1,'Visit McIntire Park'),(17,2,2,'Visit Riverview Park'),(17,3,3,'Visit Pen Park'),(17,4,4,'Visit Ivy Creek Natural Area'),
(18,1,1,'Walk a section of the Rivanna Trail near Riverview Park'),(18,2,2,'Walk a section near McIntire Park'),(18,3,3,'Walk a section near Meadowcreek'),
(19,1,1,'Drive to the Humpback Rock trailhead'),(19,2,2,'Hike to the summit'),(19,3,3,'Take a photo at the top'),
(20,1,1,'Eat at Bodo''s Bagels'),(20,2,2,'Eat at Littlejohn''s Deli'),(20,3,3,'Eat at Take It Away'),(20,4,4,'Eat at Roots Natural Kitchen'),
(21,1,1,'Visit Mudhouse Coffee'),(21,2,2,'Visit Shenandoah Joe'),(21,3,3,'Visit Greenberry''s'),(21,4,4,'Visit Grit Coffee'),
(22,1,1,'See Scott Stadium'),(22,2,2,'See John Paul Jones Arena'),(22,3,3,'See Klockner Stadium'),(22,4,4,'See Davenport Field'),
(23,1,1,'Visit the Fralin Museum of Art'),(23,2,2,'Visit the Kluge-Ruhe Aboriginal Art Collection'),(23,3,3,'Visit the Virginia Discovery Museum'),(23,4,4,'Visit the Jefferson School African American Heritage Center'),
(24,1,1,'Work out at the Aquatic and Fitness Center'),(24,2,2,'Visit Slaughter Recreation Center'),(24,3,3,'Visit Memorial Gymnasium'),
(25,1,1,'Photograph the Rotunda'),(25,2,2,'Photograph Old Cabell Hall'),(25,3,3,'Photograph the Lawn'),(25,4,4,'Photograph the Amphitheater'),
(26,1,1,'Get food from a Dairy Market vendor'),(26,2,2,'Get dessert at the Dairy Market');

-- 6. tagged_with (41)
INSERT INTO tagged_with (quest_id, tag_id) VALUES
(1,4),
(2,5),
(3,16),(3,6),
(4,1),(4,7),
(5,15),(5,2),
(6,1),
(7,1),(7,6),
(8,1),(8,6),
(9,1),
(10,3),(10,6),
(11,3),(11,6),
(12,3),
(13,15),(13,2),
(14,3),
(15,3),(15,1),
(16,7),
(17,2),(17,14),
(18,8),(18,2),
(19,8),(19,15),
(20,1),(20,6),
(21,9),
(22,12),(22,6),
(23,13),
(24,11),
(25,10),(25,6),
(26,1);

-- 7. participation (55)
-- no user joins a quest they created
INSERT INTO participation (participation_id, user_id, quest_id) VALUES
(1, 1, 1),  (2, 2, 2),  (3, 11, 5), (4, 4, 10),
(5, 5, 7),  (6, 6, 9),  (7, 7, 6),  (8, 8, 10),
(9, 9, 15), (10, 10, 5), (11, 3, 10), (12, 4, 7),
(13, 5, 16), (14, 6, 21),
(15, 1, 14), (16, 2, 11), (17, 7, 1), (18, 13, 17),
(19, 9, 19), (20, 10, 2),
(21, 11, 1),  (22, 12, 2),  (23, 13, 3),  (24, 14, 5),
(25, 15, 6),  (26, 16, 7),  (27, 17, 10), (28, 18, 11),
(29, 19, 12), (30, 20, 13), (31, 11, 17), (32, 12, 18),
(33, 13, 20), (34, 14, 22),
(35, 15, 23), (36, 16, 24), (37, 17, 25), (38, 18, 26),
(39, 19, 14), (40, 20, 16),
(41, 1, 8),   (42, 2, 9),   (43, 3, 12),  (44, 4, 13),
(45, 5, 17),  (46, 6, 18),  (47, 7, 20),  (48, 8, 21),
(49, 9, 22),  (50, 10, 23),
(51, 11, 19), (52, 12, 15), (53, 13, 16), (54, 14, 25), (55, 15, 26);

-- 8. progresses_on (218 rows; 173 done, 45 not done)
-- Participations 1-14 completed
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(1,1,NOW()),(1,2,NOW()),(1,3,NOW()),(1,4,NOW()),(1,5,NOW()),(1,6,NOW()),(1,7,NOW()),(1,8,NOW()),
(2,1,NOW()),(2,2,NOW()),(2,3,NOW()),(2,4,NOW()),(2,5,NOW()),(2,6,NOW()),(2,7,NOW()),
(3,1,NOW()),(3,2,NOW()),(3,3,NOW()),
(4,1,NOW()),(4,2,NOW()),
(5,1,NOW()),(5,2,NOW()),(5,3,NOW()),
(6,1,NOW()),(6,2,NOW()),(6,3,NOW()),
(7,1,NOW()),(7,2,NOW()),(7,3,NOW()),(7,4,NOW()),
(8,1,NOW()),(8,2,NOW()),
(9,1,NOW()),(9,2,NOW()),
(10,1,NOW()),(10,2,NOW()),(10,3,NOW()),
(11,1,NOW()),(11,2,NOW()),
(12,1,NOW()),(12,2,NOW()),(12,3,NOW()),
(13,1,NOW()),(13,2,NOW()),(13,3,NOW()),(13,4,NOW()),(13,5,NOW()),
(14,1,NOW()),(14,2,NOW()),(14,3,NOW()),(14,4,NOW());

-- Participations 15-20 in progress
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(15,1,NOW()),(15,2,NOW()),(15,3,NULL),(15,4,NULL),
(16,1,NOW()),(16,2,NULL),(16,3,NULL),(16,4,NULL),(16,5,NULL),
(17,1,NOW()),(17,2,NOW()),(17,3,NOW()),(17,4,NULL),(17,5,NULL),(17,6,NULL),(17,7,NULL),(17,8,NULL),
(18,1,NOW()),(18,2,NOW()),(18,3,NULL),(18,4,NULL),
(19,1,NULL),(19,2,NULL),(19,3,NULL),
(20,1,NOW()),(20,2,NOW()),(20,3,NOW()),(20,4,NOW()),(20,5,NULL),(20,6,NULL),(20,7,NULL);

-- Participations 21-34 completed
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(21,1,NOW()),(21,2,NOW()),(21,3,NOW()),(21,4,NOW()),(21,5,NOW()),(21,6,NOW()),(21,7,NOW()),(21,8,NOW()),
(22,1,NOW()),(22,2,NOW()),(22,3,NOW()),(22,4,NOW()),(22,5,NOW()),(22,6,NOW()),(22,7,NOW()),
(23,1,NOW()),(23,2,NOW()),(23,3,NOW()),(23,4,NOW()),(23,5,NOW()),(23,6,NOW()),(23,7,NOW()),
(24,1,NOW()),(24,2,NOW()),(24,3,NOW()),
(25,1,NOW()),(25,2,NOW()),(25,3,NOW()),(25,4,NOW()),
(26,1,NOW()),(26,2,NOW()),(26,3,NOW()),
(27,1,NOW()),(27,2,NOW()),
(28,1,NOW()),(28,2,NOW()),(28,3,NOW()),(28,4,NOW()),(28,5,NOW()),
(29,1,NOW()),(29,2,NOW()),(29,3,NOW()),(29,4,NOW()),
(30,1,NOW()),(30,2,NOW()),(30,3,NOW()),
(31,1,NOW()),(31,2,NOW()),(31,3,NOW()),(31,4,NOW()),
(32,1,NOW()),(32,2,NOW()),(32,3,NOW()),
(33,1,NOW()),(33,2,NOW()),(33,3,NOW()),(33,4,NOW()),
(34,1,NOW()),(34,2,NOW()),(34,3,NOW()),(34,4,NOW());

-- Participations 35-40 in progress
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(35,1,NOW()),(35,2,NOW()),(35,3,NULL),(35,4,NULL),
(36,1,NOW()),(36,2,NULL),(36,3,NULL),
(37,1,NOW()),(37,2,NOW()),(37,3,NOW()),(37,4,NULL),
(38,1,NULL),(38,2,NULL),
(39,1,NOW()),(39,2,NULL),(39,3,NULL),(39,4,NULL),
(40,1,NOW()),(40,2,NOW()),(40,3,NOW()),(40,4,NULL),(40,5,NULL);

-- Participations 41-50 completed
-- (participation 44 is NULL: its completion was rejected by an admin, see report 8)
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(41,1,NOW()),(41,2,NOW()),(41,3,NOW()),(41,4,NOW()),
(42,1,NOW()),(42,2,NOW()),(42,3,NOW()),
(43,1,NOW()),(43,2,NOW()),(43,3,NOW()),(43,4,NOW()),
(44,1,NULL),(44,2,NULL),(44,3,NULL),
(45,1,NOW()),(45,2,NOW()),(45,3,NOW()),(45,4,NOW()),
(46,1,NOW()),(46,2,NOW()),(46,3,NOW()),
(47,1,NOW()),(47,2,NOW()),(47,3,NOW()),(47,4,NOW()),
(48,1,NOW()),(48,2,NOW()),(48,3,NOW()),(48,4,NOW()),
(49,1,NOW()),(49,2,NOW()),(49,3,NOW()),(49,4,NOW()),
(50,1,NOW()),(50,2,NOW()),(50,3,NOW()),(50,4,NOW());

-- Participations 51-55 in progress
INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES
(51,1,NOW()),(51,2,NULL),(51,3,NULL),
(52,1,NOW()),(52,2,NULL),
(53,1,NOW()),(53,2,NOW()),(53,3,NULL),(53,4,NULL),(53,5,NULL),
(54,1,NULL),(54,2,NULL),(54,3,NULL),(54,4,NULL),
(55,1,NOW()),(55,2,NULL);

-- 9. review (32)
INSERT INTO review (rating, comment, participation_id) VALUES
(5, 'Alderman and the Music Library were my favorites. Great way to see every library.', 1),
(4, 'Took a few days but a fun way to see all of Grounds from the bus.', 2),
(5, 'The view at sunset was unreal. Get the cider donuts.', 3),
(4, 'Loved the dining hall tour, O-Hill was the surprise winner.', 5),
(3, 'The Route 29 Chipotle was a bit of a drive, but fun overall.', 6),
(5, 'Every truck was great. Got Dumplings is a must.', 7),
(5, 'Classic first-year quest. Do it at golden hour.', 8),
(4, 'Michie Tavern lunch was worth it.', 9),
(5, NULL, 10),
(4, 'Easy and fun, perfect for a free afternoon.', 12),
(2, 'Half the stops were closed or overpriced. Not worth the time.', 13),
(4, 'Found a new favorite coffee spot.', 14),
(5, 'Best way to learn where every library is.', 21),
(1, 'Waited over an hour for the Night Pilot and it never showed. Total waste of an evening.', 22),
(4, 'Cool to finally see all the engineering buildings.', 23),
(4, 'Great intro to the food trucks.', 25),
(3, NULL, 26),
(5, 'The Lawn at night is special.', 27),
(4, 'Loved seeing the Lawn up close.', 28),
(5, 'Worth waking up early for. Carter Mountain was best.', 30),
(4, 'Nice mix of parks, Ivy Creek was a highlight.', 31),
(4, 'Peaceful walks and a good way to see the trail.', 32),
(4, 'Good eats on the Corner.', 33),
(5, 'Loved seeing the stadiums, JPJ was huge.', 34),
(3, 'A couple of the meal swipe spots had stopped taking swipes when I went.', 41),
(1, 'Eating the same burrito three times is not a quest. Felt like a chore.', 42),
(4, 'Really cool history stops.', 43),
(3, 'Fine for a free afternoon but nothing special.', 45),
(2, 'Got lost twice, the trail signs are terrible.', 46),
(5, 'Every stop was good.', 47),
(4, 'Fun coffee crawl.', 48),
(3, 'Some of the museums were closed on the day I went.', 50);

-- 10. report (8)
INSERT INTO report (report_id, reason, user_id) VALUES
(1, 'Single-task quest that is trivially farmable for rank.', 11),
(2, 'Eating at the same chain three times feels low effort.', 12),
(3, 'Two easy tasks, looks designed for quick rank farming.', 15),
(4, 'Some listed spots no longer accept meal swipes.', 3),
(5, 'Completed the whole Chipotle quest suspiciously fast.', 1),
(6, 'Rotunda quest marked complete within seconds of joining.', 6),
(7, 'Finished all four meal swipe stops in one afternoon.', 10),
(8, 'All three sunrises logged within minutes of each other.', 14);

-- 11. targets_quest (4) / targets_completion (4)
INSERT INTO targets_quest (report_id, quest_id) VALUES
(1, 4), (2, 9), (3, 26), (4, 8);

INSERT INTO targets_completion (report_id, participation_id) VALUES
(5, 42), (6, 27), (7, 41), (8, 44);

-- 12. resolves (4; reports 3, 4, 6, 7 stay pending)
INSERT INTO resolves (report_id, user_id, action_taken) VALUES
(1, 2, 'Quest hidden'),
(2, 4, 'Flag rejected - quest allowed'),
(5, 4, 'Flag rejected - completion stands'),
(8, 2, 'Completion rejected');

-- 13. archive tables
INSERT INTO archived_quest (archive_id, original_quest_id, title, description, difficulty) VALUES
(1, 101, 'Hidden Gardens Walk', 'Find the quiet garden spaces tucked behind the Lawn pavilions.', 'easy'),
(2, 102, 'Pizza Slice Showdown', 'Try a slice from four pizza places around Grounds and downtown.', 'medium'),
(3, 103, 'Sunset Summits', 'Catch a sunset from three of the best high points near Charlottesville.', 'hard');

INSERT INTO archived_for (user_id, archive_id, completed_at) VALUES
(3, 1, NOW()), (12, 1, NOW()),
(7, 2, NOW()), (15, 2, NOW()), (18, 2, NOW()),
(10, 3, NOW()), (19, 3, NOW());

INSERT INTO archived_tags (archive_id, archived_tag) VALUES
(1, 'historic'), (1, 'grounds'),
(2, 'food'), (2, 'downtown'),
(3, 'hiking'), (3, 'scenic');

INSERT INTO archived_tasks (archive_id, order_index, task_description) VALUES
(1, 1, 'Visit the Pavilion VII garden'),
(1, 2, 'Visit the Pavilion X garden'),
(1, 3, 'Sit in the East Lawn garden'),
(2, 1, 'Get a slice on the Corner'),
(2, 2, 'Get a slice on the Downtown Mall'),
(2, 3, 'Get a slice near Barracks Road'),
(2, 4, 'Get a slice on Preston Avenue'),
(3, 1, 'Watch a sunset from Carter Mountain'),
(3, 2, 'Watch a sunset from Observatory Hill'),
(3, 3, 'Watch a sunset from Humpback Rock');

-- Expected counts
-- users 20, admin 2, quest 26, task 100, tag 16, tagged_with 41,
-- participation 55, progresses_on 218 (173 done / 45 not done),
-- review 32, report 8, targets_quest 4, targets_completion 4,
-- resolves 4, archived_quest 3, archived_for 7, archived_tags 6, archived_tasks 10
