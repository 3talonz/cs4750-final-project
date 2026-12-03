<?php
/**
 * UVA SideQuest - data access and business rules.
 * Queries are adapted from the Milestone 2 feature_queries.sql.
 */
declare(strict_types=1);

const DIFFICULTIES = ['easy', 'medium', 'hard'];

/* ----------------------------------------------------------------- rank
 * Private rank: Milestone 1 says it is derived from completed live
 * participations + archived_for links. Thresholds are our assumption.
 */
const RANKS = [[0, 'Unranked'], [1, 'Bronze'], [3, 'Silver'], [6, 'Gold'], [10, 'Platinum'], [15, 'Diamond']];

function completed_quest_count(int $userId): int
{
    // Milestone 2 query: completed live participations + archived completions
    return (int)val(
        "SELECT
            (SELECT COUNT(*) FROM participation p
              WHERE p.user_id = :u1
                AND EXISTS (SELECT 1 FROM task t WHERE t.quest_id = p.quest_id)
                AND NOT EXISTS (
                    SELECT 1 FROM task t
                    LEFT JOIN progresses_on po
                           ON po.participation_id = p.participation_id AND po.task_num = t.task_num
                    WHERE t.quest_id = p.quest_id AND po.completed_at IS NULL))
          + (SELECT COUNT(*) FROM archived_for af WHERE af.user_id = :u2) AS completed_quest_count",
        ['u1' => $userId, 'u2' => $userId]
    );
}

function rank_info(int $count): array
{
    $cur = RANKS[0];
    $next = null;
    foreach (RANKS as $i => $r) {
        if ($count >= $r[0]) {
            $cur = $r;
            $next = RANKS[$i + 1] ?? null;
        }
    }
    $pct = 100;
    if ($next) {
        $pct = (int)round(100 * ($count - $cur[0]) / ($next[0] - $cur[0]));
    }
    return ['name' => $cur[1], 'count' => $count, 'next' => $next[1] ?? null,
            'next_at' => $next[0] ?? null, 'to_next' => $next ? $next[0] - $count : 0, 'pct' => $pct];
}

/* ---------------------------------------------------------------- quests */
function quest_find(int $questId): ?array
{
    return one(
        "SELECT q.quest_id, q.status, q.title, q.created_at, q.difficulty, q.description, q.user_id,
                u.username AS creator
         FROM quest q JOIN users u ON u.user_id = q.user_id
         WHERE q.quest_id = ?",
        [$questId]
    );
}

/** Tags for a list of quest ids: [quest_id => [['tag_id'=>..,'name'=>..], ...]] */
function tags_for(array $questIds): array
{
    $questIds = array_values(array_unique(array_map('intval', $questIds)));
    if (!$questIds) return [];
    $in = implode(',', array_fill(0, count($questIds), '?'));
    $out = [];
    foreach (all("SELECT tw.quest_id, t.tag_id, t.name
                  FROM tagged_with tw JOIN tag t ON t.tag_id = tw.tag_id
                  WHERE tw.quest_id IN ($in) ORDER BY t.name", $questIds) as $r) {
        $out[(int)$r['quest_id']][] = $r;
    }
    return $out;
}

function all_tags(): array
{
    return all("SELECT t.tag_id, t.name,
                       (SELECT COUNT(*) FROM tagged_with tw WHERE tw.tag_id = t.tag_id) AS uses
                FROM tag t ORDER BY t.name");
}

function quest_tasks(int $questId): array
{
    return all("SELECT task_num, order_index, task_description FROM task WHERE quest_id = ? ORDER BY order_index", [$questId]);
}

function quest_stats(int $questId): array
{
    return one(
        "SELECT
            (SELECT COUNT(*) FROM participation p WHERE p.quest_id = :q1) AS participant_count,
            (SELECT AVG(r.rating) FROM review r JOIN participation p ON p.participation_id = r.participation_id
              WHERE p.quest_id = :q2) AS avg_rating,
            (SELECT COUNT(*) FROM review r JOIN participation p ON p.participation_id = r.participation_id
              WHERE p.quest_id = :q3) AS review_count,
            (SELECT COUNT(*) FROM task t WHERE t.quest_id = :q4) AS task_count",
        ['q1' => $questId, 'q2' => $questId, 'q3' => $questId, 'q4' => $questId]
    );
}

/** Milestone 2: "Can a creator edit a quest and its tasks right now?" -> locked once anyone has joined */
function quest_is_locked(int $questId): bool
{
    return (bool)val("SELECT 1 FROM participation p WHERE p.quest_id = ?", [$questId]);
}

/** Visibility of hidden quests: creator, admins, and people who already joined. */
function can_view_quest(array $q, ?array $me): bool
{
    if ($q['status'] === 'active') return true;
    if (!$me) return false;
    if ($me['is_admin'] || (int)$q['user_id'] === $me['user_id']) return true;
    return (bool)val("SELECT 1 FROM participation WHERE quest_id = ? AND user_id = ?", [(int)$q['quest_id'], $me['user_id']]);
}

/* --------------------------------------------------------- participation */
function participation_for(int $userId, int $questId): ?array
{
    return one("SELECT participation_id, joined_at FROM participation WHERE user_id = ? AND quest_id = ?", [$userId, $questId]);
}

/** Checklist for one participation (Milestone 2 query). */
function checklist(int $participationId, int $userId): array
{
    return all(
        "SELECT t.task_num, t.order_index, t.task_description, po.completed_at
         FROM participation p
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         WHERE p.participation_id = ? AND p.user_id = ?
         ORDER BY t.order_index",
        [$participationId, $userId]
    );
}

function participation_progress(int $participationId): array
{
    $r = one(
        "SELECT COUNT(t.task_num) AS total,
                SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS done,
                MAX(po.completed_at) AS last_done
         FROM participation p
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         WHERE p.participation_id = ?",
        [$participationId]
    );
    $total = (int)($r['total'] ?? 0);
    $done = (int)($r['done'] ?? 0);
    return ['total' => $total, 'done' => $done, 'pct' => $total ? (int)round(100 * $done / $total) : 0,
            'complete' => $total > 0 && $done === $total, 'last_done' => $r['last_done'] ?? null];
}

/**
 * Lock a quest row until the open transaction ends, so a join and an edit of the same quest run one
 * after the other. Call it before any other read: MySQL then takes its snapshot after the lock is held.
 */
function lock_quest(int $questId): void
{
    $forUpdate = db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';   // SQLite has no row locks
    val("SELECT quest_id FROM quest WHERE quest_id = ?" . $forUpdate, [$questId]);
}

/** Join + initialise one progress row per task, atomically (Milestone 2 transaction). */
function join_quest(int $userId, int $questId): array
{
    return tx(function (PDO $pdo) use ($userId, $questId) {
        lock_quest($questId);
        $q = one("SELECT quest_id, status, user_id FROM quest WHERE quest_id = ?", [$questId]);
        if (!$q) return [false, 'That quest no longer exists.'];
        if ($q['status'] !== 'active') return [false, 'Hidden quests are not accepting new participants.'];
        if ((int)$q['user_id'] === $userId) return [false, "You can't join a quest you created."];
        $ins = q(
            "INSERT INTO participation (joined_at, user_id, quest_id)
             SELECT CURRENT_TIMESTAMP, ?, q.quest_id FROM quest q
             WHERE q.quest_id = ? AND q.status = 'active'
               AND EXISTS (SELECT 1 FROM task t WHERE t.quest_id = q.quest_id)
               AND NOT EXISTS (SELECT 1 FROM participation p WHERE p.user_id = ? AND p.quest_id = q.quest_id)",
            [$userId, $questId, $userId]
        );
        if ($ins->rowCount() !== 1) return [false, "You're already on this quest."];
        $pid = (int)$pdo->lastInsertId();
        q("INSERT INTO progresses_on (participation_id, task_num, completed_at)
           SELECT ?, t.task_num, NULL FROM task t WHERE t.quest_id = ?", [$pid, $questId]);
        return [true, $pid];
    });
}

/**
 * Leave ONLY while at least one task is unfinished (Milestone 2 delete, portable form).
 * Pending flags on this participation go with it: the cascade only removes targets_completion, which would
 * leave a report with no target in the moderation queue. Resolved reports stay as moderation history.
 */
function leave_quest(int $userId, int $participationId): bool
{
    return tx(function () use ($userId, $participationId) {
        $pending = array_column(all(
            "SELECT tc.report_id FROM targets_completion tc
             LEFT JOIN resolves rs ON rs.report_id = tc.report_id
             WHERE tc.participation_id = ? AND rs.report_id IS NULL", [$participationId]), 'report_id');
        $left = q(
            "DELETE FROM participation
             WHERE participation_id = ? AND user_id = ?
               AND EXISTS (
                   SELECT 1 FROM task t
                   LEFT JOIN progresses_on po
                          ON po.participation_id = participation.participation_id AND po.task_num = t.task_num
                   WHERE t.quest_id = participation.quest_id AND po.completed_at IS NULL)",
            [$participationId, $userId]
        )->rowCount() === 1;
        if ($left) {
            foreach ($pending as $rid) {
                q("DELETE FROM report WHERE report_id = ?", [(int)$rid]);
            }
        }
        return $left;
    });
}

/**
 * Check / uncheck a task for the signed-in participant.
 * Ownership is enforced in SQL: the participation must belong to the user.
 * Unchecking a finished quest makes it ineligible for a review, so the review is removed (Milestone 1 rule).
 */
function set_task_done(int $userId, int $participationId, int $taskNum, bool $done): ?array
{
    $owns = one("SELECT p.participation_id, p.quest_id FROM participation p
                 JOIN task t ON t.quest_id = p.quest_id AND t.task_num = ?
                 WHERE p.participation_id = ? AND p.user_id = ?", [$taskNum, $participationId, $userId]);
    if (!$owns) return null;
    return tx(function () use ($participationId, $taskNum, $done) {
        // make sure the row exists (older rows may be missing if tasks were edited before anyone joined)
        if (!val("SELECT 1 FROM progresses_on WHERE participation_id = ? AND task_num = ?", [$participationId, $taskNum])) {
            q("INSERT INTO progresses_on (participation_id, task_num, completed_at) VALUES (?, ?, NULL)", [$participationId, $taskNum]);
        }
        if ($done) {
            q("UPDATE progresses_on SET completed_at = CURRENT_TIMESTAMP
               WHERE participation_id = ? AND task_num = ? AND completed_at IS NULL", [$participationId, $taskNum]);
        } else {
            q("UPDATE progresses_on SET completed_at = NULL WHERE participation_id = ? AND task_num = ?", [$participationId, $taskNum]);
        }
        $prog = participation_progress($participationId);
        $prog['review_removed'] = false;
        if (!$prog['complete']) {
            $prog['review_removed'] = q("DELETE FROM review WHERE participation_id = ?", [$participationId])->rowCount() > 0;
        }
        return $prog;
    });
}

/* ---------------------------------------------------------------- reviews */
function review_for_participation(int $participationId): ?array
{
    return one("SELECT review_id, rating, comment, created_at FROM review WHERE participation_id = ?", [$participationId]);
}

/** Insert only for a completed, non-self, not-yet-reviewed participation (Milestone 2 query). */
function add_review(int $userId, int $participationId, int $rating, ?string $comment): bool
{
    return q(
        "INSERT INTO review (rating, created_at, comment, participation_id)
         SELECT ?, CURRENT_TIMESTAMP, ?, p.participation_id
         FROM participation p JOIN quest q ON q.quest_id = p.quest_id
         WHERE p.participation_id = ? AND p.user_id = ?
           AND q.user_id <> p.user_id
           AND NOT EXISTS (SELECT 1 FROM review r WHERE r.participation_id = p.participation_id)
           AND EXISTS (SELECT 1 FROM task t WHERE t.quest_id = p.quest_id)
           AND NOT EXISTS (
               SELECT 1 FROM task t
               LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
               WHERE t.quest_id = p.quest_id AND po.completed_at IS NULL)",
        [$rating, $comment, $participationId, $userId]
    )->rowCount() === 1;
}

/* ------------------------------------------------------ delete + archive
 * One transaction (Milestone 1 "Quest deletion"):
 *   1. if anyone validly completed it, snapshot into archived_quest / archived_tags /
 *      archived_tasks and link each finisher through archived_for
 *   2. delete reports that target the quest or any of its participations
 *   3. delete the quest; ON DELETE CASCADE removes tasks, tag links,
 *      participations, progress rows and reviews
 */
function delete_quest_with_archive(int $questId): array
{
    return tx(function (PDO $pdo) use ($questId) {
        $q = one("SELECT quest_id, title, description, difficulty FROM quest WHERE quest_id = ?", [$questId]);
        if (!$q) return ['deleted' => false, 'archived_for' => 0];

        $finishers = all(
            "SELECT p.user_id, MAX(po.completed_at) AS completed_at
             FROM participation p
             JOIN task t ON t.quest_id = p.quest_id
             LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
             WHERE p.quest_id = ?
             GROUP BY p.participation_id, p.user_id
             HAVING COUNT(po.completed_at) = COUNT(t.task_num)",
            [$questId]
        );

        if ($finishers) {
            q("INSERT INTO archived_quest (original_quest_id, title, description, difficulty) VALUES (?, ?, ?, ?)",
              [$questId, $q['title'], $q['description'], $q['difficulty']]);
            $archiveId = (int)$pdo->lastInsertId();
            q("INSERT INTO archived_tags (archive_id, archived_tag)
               SELECT ?, t.name FROM tagged_with tw JOIN tag t ON t.tag_id = tw.tag_id WHERE tw.quest_id = ?",
              [$archiveId, $questId]);
            q("INSERT INTO archived_tasks (archive_id, order_index, task_description)
               SELECT ?, order_index, task_description FROM task WHERE quest_id = ?",
              [$archiveId, $questId]);
            foreach ($finishers as $f) {
                q("INSERT INTO archived_for (user_id, archive_id, completed_at) VALUES (?, ?, ?)",
                  [(int)$f['user_id'], $archiveId, $f['completed_at']]);
            }
        }

        // reports aimed at this quest or at completions of it (parent report rows are not cascaded)
        $reportIds = array_column(all(
            "SELECT tq.report_id FROM targets_quest tq WHERE tq.quest_id = ?
             UNION
             SELECT tc.report_id FROM targets_completion tc
             JOIN participation p ON p.participation_id = tc.participation_id
             WHERE p.quest_id = ?", [$questId, $questId]), 'report_id');
        foreach ($reportIds as $rid) {
            q("DELETE FROM report WHERE report_id = ?", [(int)$rid]);
        }

        q("DELETE FROM quest WHERE quest_id = ?", [$questId]);
        return ['deleted' => true, 'archived_for' => count($finishers)];
    });
}

/** Insert/replace tasks and tags inside an open transaction. */
function save_tasks_and_tags(int $questId, array $tasks, array $tagIds): void
{
    q("DELETE FROM task WHERE quest_id = ?", [$questId]);
    $n = 1;
    foreach ($tasks as $desc) {
        q("INSERT INTO task (quest_id, task_num, order_index, task_description) VALUES (?, ?, ?, ?)",
          [$questId, $n, $n, $desc]);
        $n++;
    }
    q("DELETE FROM tagged_with WHERE quest_id = ?", [$questId]);
    foreach ($tagIds as $tid) {
        q("INSERT INTO tagged_with (quest_id, tag_id) SELECT ?, tag_id FROM tag WHERE tag_id = ?", [$questId, $tid]);
    }
}

/* ------------------------------------------------------ dashboard history */
function my_active_quests(int $userId): array
{
    return all(
        "SELECT p.participation_id, q.quest_id, q.title, q.difficulty, q.status, p.joined_at,
                COUNT(t.task_num) AS total_tasks,
                SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS completed_tasks
         FROM participation p
         JOIN quest q ON q.quest_id = p.quest_id
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         WHERE p.user_id = ?
         GROUP BY p.participation_id, q.quest_id, q.title, q.difficulty, q.status, p.joined_at
         HAVING SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END) < COUNT(t.task_num)
         ORDER BY p.joined_at DESC, p.participation_id DESC",
        [$userId]
    );
}

/** Completed live quests UNION archived completions, sortable and filterable by tag name. */
function my_completed_quests(int $userId, string $sort = 'recent', string $tag = ''): array
{
    $orders = [
        'recent'    => 'completed_at DESC, title ASC',
        'oldest'    => 'completed_at ASC, title ASC',
        'easiest'   => 'diff_rank ASC, completed_at DESC',
        'hardest'   => 'diff_rank DESC, completed_at DESC',
        'title'     => 'title ASC',
    ];
    $order = $orders[$sort] ?? $orders['recent'];
    $params = ['u1' => $userId, 'u2' => $userId];
    $liveTag = $archTag = '';
    if ($tag !== '') {
        $liveTag = " AND EXISTS (SELECT 1 FROM tagged_with tw JOIN tag tg ON tg.tag_id = tw.tag_id
                                 WHERE tw.quest_id = q.quest_id AND tg.name = :t1)";
        $archTag = " AND EXISTS (SELECT 1 FROM archived_tags at2
                                 WHERE at2.archive_id = aq.archive_id AND at2.archived_tag = :t2)";
        $params['t1'] = $tag;
        $params['t2'] = $tag;
    }
    return all(
        "SELECT q.quest_id AS ref_id, q.title, q.difficulty,
                CASE q.difficulty WHEN 'easy' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END AS diff_rank,
                MAX(po.completed_at) AS completed_at, 'live' AS source, p.participation_id AS participation_id
         FROM participation p
         JOIN quest q ON q.quest_id = p.quest_id
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         WHERE p.user_id = :u1 $liveTag
         GROUP BY p.participation_id, q.quest_id, q.title, q.difficulty
         HAVING COUNT(po.completed_at) = COUNT(t.task_num)
         UNION ALL
         SELECT aq.archive_id AS ref_id, aq.title, aq.difficulty,
                CASE aq.difficulty WHEN 'easy' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END AS diff_rank,
                af.completed_at, 'archived' AS source, NULL AS participation_id
         FROM archived_for af
         JOIN archived_quest aq ON aq.archive_id = af.archive_id
         WHERE af.user_id = :u2 $archTag
         ORDER BY $order",
        $params
    );
}

/* ------------------------------------------------------------- explore */
function explore(array $f, int $userId, int $limit = 30, int $offset = 0): array
{
    $where = ["q.status = 'active'"];
    $p = ['me' => $userId];
    if ($f['q'] !== '') {
        $where[] = '(q.title LIKE :kw1 OR q.description LIKE :kw2)';
        $p['kw1'] = $p['kw2'] = '%' . $f['q'] . '%';
    }
    if (in_array($f['difficulty'], DIFFICULTIES, true)) {
        $where[] = 'q.difficulty = :diff';
        $p['diff'] = $f['difficulty'];
    }
    if ($f['tags']) {
        $ph = [];
        foreach (array_values($f['tags']) as $i => $tid) {
            $ph[] = ":tag$i";
            $p["tag$i"] = (int)$tid;
        }
        $where[] = 'EXISTS (SELECT 1 FROM tagged_with tw WHERE tw.quest_id = q.quest_id AND tw.tag_id IN (' . implode(',', $ph) . '))';
    }
    if ($f['hide_joined']) {
        $where[] = 'my.participation_id IS NULL AND q.user_id <> :me2';
        $p['me2'] = $userId;
    }
    $orders = [
        'newest'  => 'q.created_at DESC, q.quest_id DESC',
        'rating'  => 'avg_rating DESC, review_count DESC, q.created_at DESC',
        'popular' => 'participant_count DESC, avg_rating DESC, q.created_at DESC',
        'easiest' => "CASE q.difficulty WHEN 'easy' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC, q.title ASC",
        'hardest' => "CASE q.difficulty WHEN 'easy' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END DESC, q.title ASC",
        'title'   => 'q.title ASC',
    ];
    $order = $orders[$f['sort']] ?? $orders['newest'];
    $w = implode(' AND ', $where);
    $from = "FROM quest q
             JOIN users u ON u.user_id = q.user_id
             LEFT JOIN (SELECT p.quest_id, AVG(r.rating) AS avg_rating, COUNT(*) AS review_count
                        FROM review r JOIN participation p ON p.participation_id = r.participation_id
                        GROUP BY p.quest_id) rv ON rv.quest_id = q.quest_id
             LEFT JOIN (SELECT quest_id, COUNT(*) AS participant_count
                        FROM participation GROUP BY quest_id) pc ON pc.quest_id = q.quest_id
             LEFT JOIN participation my ON my.quest_id = q.quest_id AND my.user_id = :me
             WHERE $w";
    $total = (int)val("SELECT COUNT(*) $from", $p);
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $rows = all(
        "SELECT q.quest_id, q.title, q.difficulty, q.description, q.created_at, q.user_id, u.username AS creator,
                ROUND(COALESCE(rv.avg_rating, 0), 1) AS avg_rating,
                COALESCE(rv.review_count, 0) AS review_count,
                COALESCE(pc.participant_count, 0) AS participant_count,
                (SELECT COUNT(*) FROM task t WHERE t.quest_id = q.quest_id) AS task_count,
                my.participation_id AS my_pid
         $from
         ORDER BY $order
         LIMIT $limit OFFSET $offset",
        $p
    );
    return ['total' => $total, 'rows' => $rows, 'tags' => tags_for(array_column($rows, 'quest_id'))];
}
