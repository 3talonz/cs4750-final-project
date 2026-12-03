<?php
/**
 * UVA SideQuest - request handlers (one function per route).
 */
declare(strict_types=1);

/* =================================================================== auth */

function home(): void
{
    redirect(current_user() ? '/dashboard' : '/login');
}

function login_form(): void
{
    if (current_user()) redirect('/dashboard');
    render('login', ['title' => 'Sign in'], false);
}

function login_submit(): void
{
    $login = post_str('login', 100);
    $password = (string)($_POST['password'] ?? '');

    // simple per-session throttle against password guessing
    $fails = $_SESSION['login_fails'] ?? 0;
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;
    if ($lockedUntil > time()) {
        flash('error', 'Too many attempts. Wait a minute and try again.');
        redirect('/login');
    }

    $row = one("SELECT user_id, username, password_hash FROM users WHERE username = ? OR email = ?",
               [$login, strtolower($login)]);
    $ok = false;
    if ($row) {
        $stored = $row['password_hash'];
        if (password_verify($password, $stored)) {
            $ok = true;
            if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                q("UPDATE users SET password_hash = ? WHERE user_id = ?", [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
            }
        } elseif (preg_match('/^[0-9a-f]{64}$/', $stored) && hash_equals($stored, hash('sha256', $password))) {
            // Milestone 2 seed accounts were stored as SHA2(pw,256). Accept once, then upgrade to bcrypt.
            $ok = true;
            q("UPDATE users SET password_hash = ? WHERE user_id = ?", [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
        }
    } else {
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // equalise timing
    }

    if (!$ok) {
        $_SESSION['login_fails'] = ++$fails;
        if ($fails >= 5) {
            $_SESSION['login_locked_until'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
        flash('error', 'That username/email and password do not match.');
        $_SESSION['old_login'] = $login;
        redirect('/login');
    }
    unset($_SESSION['login_fails'], $_SESSION['login_locked_until'], $_SESSION['old_login']);
    $isAdmin = (bool)val("SELECT 1 FROM admin WHERE user_id = ?", [(int)$row['user_id']]);
    login_user($row, $isAdmin);
    flash('ok', 'Welcome back, ' . $row['username'] . '.');
    redirect('/dashboard');
}

function register_form(): void
{
    if (current_user()) redirect('/dashboard');
    render('register', ['title' => 'Create account'], false);
}

function register_submit(): void
{
    $username = strtolower(post_str('username', 50));
    $email = strtolower(post_str('email', 100));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    $_SESSION['old_reg'] = ['username' => $username, 'email' => $email];

    $err = null;
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) $err = 'Usernames are 3–30 characters: letters, numbers and underscores.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
    elseif (strlen($password) < 8) $err = 'Use at least 8 characters for your password.';
    elseif ($password !== $confirm) $err = 'The two passwords do not match.';
    if ($err) { flash('error', $err); redirect('/register'); }

    try {
        // The @virginia.edu rule is enforced by the database CHECK constraint chk_users_email.
        q("INSERT INTO users (username, email, password_hash, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)",
          [$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if (is_check_violation($e)) { flash('error', 'SideQuest is for UVA students: sign up with your @virginia.edu email.'); redirect('/register'); }
        if (is_duplicate($e)) { flash('error', 'That username or email is already registered.'); redirect('/register'); }
        throw $e;
    }
    unset($_SESSION['old_reg']);
    $row = one("SELECT user_id, username FROM users WHERE username = ?", [$username]);
    login_user($row, false);
    flash('ok', 'Account created. Find your first quest on Explore.');
    redirect('/dashboard');
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
    session_start();
    flash('ok', 'You are signed out.');
    redirect('/login');
}

/* ============================================================== dashboard */

function dashboard(): void
{
    $me = require_login();
    $sort = (string)($_GET['sort'] ?? 'recent');
    $tag = (string)($_GET['tag'] ?? '');
    $completed = my_completed_quests($me['user_id'], $sort, $tag);
    render('dashboard', [
        'title' => 'Dashboard',
        'tab' => 'dashboard',
        'rank' => rank_info(completed_quest_count($me['user_id'])),
        'active' => my_active_quests($me['user_id']),
        'completed' => $completed,
        'sort' => $sort,
        'tagFilter' => $tag,
        'tags' => all_tags(),
        'createdCount' => (int)val("SELECT COUNT(*) FROM quest WHERE user_id = ?", [$me['user_id']]),
        'reviewCount' => (int)val("SELECT COUNT(*) FROM review r JOIN participation p ON p.participation_id = r.participation_id WHERE p.user_id = ?", [$me['user_id']]),
    ]);
}

/* ================================================================ explore */

function explore_filters(): array
{
    $tags = $_GET['tags'] ?? [];
    if (!is_array($tags)) $tags = [$tags];
    return [
        'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
        'difficulty' => (string)($_GET['difficulty'] ?? ''),
        'tags' => array_values(array_filter(array_map('intval', $tags))),
        'sort' => (string)($_GET['sort'] ?? 'newest'),
        'hide_joined' => !empty($_GET['hide_joined']),
    ];
}

function explore_page(): void
{
    $me = require_login();
    $f = explore_filters();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = 12;
    $res = explore($f, $me['user_id'], $per * $page, 0);
    $vars = ['f' => $f, 'res' => $res, 'page' => $page, 'per' => $per];
    if (!empty($_GET['partial'])) {           // dynamic update without page reload
        header('Content-Type: text/html; charset=utf-8');
        render('explore_results', $vars, false);
        return;
    }
    render('explore', $vars + ['title' => 'Explore', 'tab' => 'explore', 'allTags' => all_tags()]);
}

/* ================================================================= quests */

function my_quests(): void
{
    $me = require_login();
    $rows = all(
        "SELECT q.quest_id, q.status, q.title, q.difficulty, q.created_at,
                (SELECT COUNT(*) FROM participation p WHERE p.quest_id = q.quest_id) AS participant_count,
                (SELECT COUNT(*) FROM task t WHERE t.quest_id = q.quest_id) AS task_count,
                (SELECT ROUND(AVG(r.rating), 1) FROM review r JOIN participation p ON p.participation_id = r.participation_id
                  WHERE p.quest_id = q.quest_id) AS avg_rating
         FROM quest q WHERE q.user_id = ?
         ORDER BY q.created_at DESC, q.quest_id DESC",
        [$me['user_id']]
    );
    render('mine', ['title' => 'My quests', 'tab' => 'mine', 'rows' => $rows, 'tags' => tags_for(array_column($rows, 'quest_id'))]);
}

function quest_show(int $id): void
{
    $me = require_login();
    $q = quest_find($id);
    if (!$q || !can_view_quest($q, $me)) {
        http_response_code(404);
        render('error', ['title' => 'Quest not found', 'message' => 'That quest was removed or is not visible.']);
        return;
    }
    $mine = (int)$q['user_id'] === $me['user_id'];
    $part = participation_for($me['user_id'], $id);
    $progress = $part ? participation_progress((int)$part['participation_id']) : null;
    $finishers = all(
        "SELECT p.participation_id, u.user_id, u.username, MAX(po.completed_at) AS completed_at
         FROM participation p
         JOIN users u ON u.user_id = p.user_id
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         WHERE p.quest_id = ?
         GROUP BY p.participation_id, u.user_id, u.username
         HAVING COUNT(po.completed_at) = COUNT(t.task_num)
         ORDER BY completed_at DESC
         LIMIT 12", [$id]);
    render('quest', [
        'title' => $q['title'],
        'tab' => 'explore',
        'q' => $q,
        'mine' => $mine,
        'locked' => quest_is_locked($id),
        'tags' => tags_for([$id])[$id] ?? [],
        'tasks' => $part ? checklist((int)$part['participation_id'], $me['user_id']) : quest_tasks($id),
        'stats' => quest_stats($id),
        'part' => $part,
        'progress' => $progress,
        'myReview' => $part ? review_for_participation((int)$part['participation_id']) : null,
        'reviews' => all(
            "SELECT r.review_id, u.username, r.rating, r.comment, r.created_at, p.user_id
             FROM review r JOIN participation p ON p.participation_id = r.participation_id
             JOIN users u ON u.user_id = p.user_id
             WHERE p.quest_id = ? ORDER BY r.created_at DESC, r.review_id DESC", [$id]),
        'finishers' => $finishers,
        'reportedQuest' => (bool)val(
            "SELECT 1 FROM report r JOIN targets_quest tq ON tq.report_id = r.report_id
             LEFT JOIN resolves rs ON rs.report_id = r.report_id
             WHERE r.user_id = ? AND tq.quest_id = ? AND rs.report_id IS NULL", [$me['user_id'], $id]),
    ]);
}

/** Validate the create/edit form. Returns [data, error]. */
function quest_form_input(): array
{
    $d = [
        'title' => post_str('title', 100),
        'description' => post_str('description', 4000),
        'difficulty' => post_str('difficulty', 10),
        'tags' => array_values(array_unique(array_filter(array_map('intval', (array)($_POST['tags'] ?? []))))),
        'tasks' => array_values(array_filter(array_map(fn($t) => mb_substr(trim((string)$t), 0, 255), (array)($_POST['tasks'] ?? [])), 'strlen')),
    ];
    $err = null;
    if (mb_strlen($d['title']) < 3) $err = 'Give the quest a title (at least 3 characters).';
    elseif (mb_strlen($d['description']) < 10) $err = 'Describe the quest in at least a sentence.';
    elseif (!in_array($d['difficulty'], DIFFICULTIES, true)) $err = 'Pick a difficulty.';
    elseif (count($d['tasks']) < 1) $err = 'A quest needs at least one task.';
    elseif (count($d['tasks']) > 25) $err = 'Keep it to 25 tasks or fewer.';
    elseif (count($d['tags']) > 5) $err = 'Choose up to 5 tags.';
    return [$d, $err];
}

function quest_new(): void
{
    require_login();
    render('quest_form', ['title' => 'New quest', 'tab' => 'mine', 'mode' => 'new',
        'd' => $_SESSION['old_quest'] ?? ['title' => '', 'description' => '', 'difficulty' => 'easy', 'tags' => [], 'tasks' => ['', '', '']],
        'allTags' => all_tags()]);
    unset($_SESSION['old_quest']);
}

function quest_create(): void
{
    $me = require_login();
    [$d, $err] = quest_form_input();
    if ($err) { $_SESSION['old_quest'] = $d; flash('error', $err); redirect('/quest/new'); }
    $id = tx(function (PDO $pdo) use ($d, $me) {
        q("INSERT INTO quest (status, title, created_at, difficulty, description, user_id)
           VALUES ('active', ?, CURRENT_TIMESTAMP, ?, ?, ?)",
          [$d['title'], $d['difficulty'], $d['description'], $me['user_id']]);
        $id = (int)$pdo->lastInsertId();
        save_tasks_and_tags($id, $d['tasks'], $d['tags']);
        return $id;
    });
    flash('ok', 'Quest published. It now shows up on Explore.');
    redirect("/quest/$id");
}

function owned_quest_or_403(int $id, array $me): array
{
    $q = quest_find($id);
    if (!$q || (int)$q['user_id'] !== $me['user_id']) {
        http_response_code(403);
        render('error', ['title' => 'Not your quest', 'message' => 'Only the creator can change this quest.']);
        exit;
    }
    return $q;
}

function quest_edit(int $id): void
{
    $me = require_login();
    $q = owned_quest_or_403($id, $me);
    if (quest_is_locked($id)) {
        flash('error', 'Someone has already joined this quest, so it can no longer be edited.');
        redirect("/quest/$id");
    }
    $d = $_SESSION['old_quest'] ?? [
        'title' => $q['title'], 'description' => $q['description'], 'difficulty' => $q['difficulty'],
        'tags' => array_map(fn($t) => (int)$t['tag_id'], tags_for([$id])[$id] ?? []),
        'tasks' => array_column(quest_tasks($id), 'task_description'),
    ];
    unset($_SESSION['old_quest']);
    render('quest_form', ['title' => 'Edit quest', 'tab' => 'mine', 'mode' => 'edit', 'q' => $q, 'd' => $d, 'allTags' => all_tags()]);
}

function quest_update(int $id): void
{
    $me = require_login();
    owned_quest_or_403($id, $me);
    [$d, $err] = quest_form_input();
    if ($err) { $_SESSION['old_quest'] = $d; flash('error', $err); redirect("/quest/$id/edit"); }
    $ok = tx(function () use ($id, $d, $me) {
        // re-check inside the transaction: someone may have joined since the form was opened
        lock_quest($id);
        if (quest_is_locked($id)) return false;
        q("UPDATE quest SET title = ?, difficulty = ?, description = ? WHERE quest_id = ? AND user_id = ?",
          [$d['title'], $d['difficulty'], $d['description'], $id, $me['user_id']]);
        save_tasks_and_tags($id, $d['tasks'], $d['tags']);
        return true;
    });
    if (!$ok) { flash('error', 'Someone joined while you were editing, so the quest is now locked.'); redirect("/quest/$id"); }
    flash('ok', 'Quest updated.');
    redirect("/quest/$id");
}

function quest_delete(int $id): void
{
    $me = require_login();
    owned_quest_or_403($id, $me);
    $r = delete_quest_with_archive($id);
    flash('ok', $r['archived_for'] > 0
        ? "Quest deleted. {$r['archived_for']} finisher(s) keep it in their archive."
        : 'Quest deleted.');
    redirect('/mine');
}

function quest_join(int $id): void
{
    $me = require_login();
    try {
        [$ok, $msg] = join_quest($me['user_id'], $id);
    } catch (PDOException $e) {
        if (!is_duplicate($e)) throw $e;          // two tabs racing: UNIQUE(user_id, quest_id) wins
        [$ok, $msg] = [false, "You're already on this quest."];
    }
    flash($ok ? 'ok' : 'error', $ok ? 'Quest added to your dashboard. Check off stops as you go.' : $msg);
    redirect("/quest/$id");
}

function quest_leave(int $id): void
{
    $me = require_login();
    $part = participation_for($me['user_id'], $id);
    if ($part && leave_quest($me['user_id'], (int)$part['participation_id'])) {
        flash('ok', 'You left the quest. Your progress on it was removed.');
    } else {
        flash('error', "Finished quests stay on your record, so you can't leave this one.");
    }
    redirect("/quest/$id");
}

function api_progress(): void
{
    $me = require_login();
    header('Content-Type: application/json');
    $prog = set_task_done($me['user_id'], post_int('participation_id'), post_int('task_num'), post_int('done') === 1);
    if ($prog === null) {
        http_response_code(403);
        echo json_encode(['error' => 'Not your quest.']);
        return;
    }
    echo json_encode($prog + ['rank' => rank_info(completed_quest_count($me['user_id']))]);
}

/* ================================================================ reviews */

function review_save(int $questId): void
{
    $me = require_login();
    $part = participation_for($me['user_id'], $questId);
    $rating = post_int('rating');
    $comment = post_str('comment', 1000);
    $comment = $comment === '' ? null : $comment;
    if (!$part) { flash('error', 'Join and finish the quest before reviewing it.'); redirect("/quest/$questId"); }
    $pid = (int)$part['participation_id'];
    try {
        $existing = review_for_participation($pid);
        if ($existing) {
            q("UPDATE review SET rating = ?, comment = ? WHERE review_id = ? AND participation_id = ?",
              [$rating, $comment, (int)$existing['review_id'], $pid]);
            flash('ok', 'Review updated.');
        } elseif (add_review($me['user_id'], $pid, $rating, $comment)) {
            flash('ok', 'Thanks for the review.');
        } else {
            flash('error', 'You can review a quest once, after finishing every task, and not your own quest.');
        }
    } catch (PDOException $e) {
        if (!is_check_violation($e)) throw $e;     // chk_review_rating: rating BETWEEN 1 AND 5
        flash('error', 'Pick a rating from 1 to 5 stars.');
    }
    redirect("/quest/$questId#reviews");
}

function review_delete(int $reviewId): void
{
    $me = require_login();
    $qid = val("SELECT p.quest_id FROM review r JOIN participation p ON p.participation_id = r.participation_id
                WHERE r.review_id = ? AND p.user_id = ?", [$reviewId, $me['user_id']]);
    if ($qid) {
        q("DELETE FROM review WHERE review_id = ? AND participation_id IN
             (SELECT participation_id FROM participation WHERE user_id = ?)", [$reviewId, $me['user_id']]);
        flash('ok', 'Review deleted.');
        redirect("/quest/$qid#reviews");
    }
    flash('error', 'That review is not yours.');
    back();
}

/* ================================================================ reports */

function report_create(): void
{
    $me = require_login();
    $type = post_str('target_type', 20);
    $reason = post_str('reason', 255);
    $targetId = post_int('target_id');
    $questId = post_int('quest_id');
    if (mb_strlen($reason) < 5) { flash('error', 'Tell the moderators what looks wrong (a few words at least).'); redirect("/quest/$questId"); }

    if ($type === 'quest') {
        $q = quest_find($targetId);
        if (!$q || (int)$q['user_id'] === $me['user_id']) { flash('error', "You can't flag that quest."); redirect("/quest/$questId"); }
        $dup = val("SELECT 1 FROM report r JOIN targets_quest tq ON tq.report_id = r.report_id
                    LEFT JOIN resolves rs ON rs.report_id = r.report_id
                    WHERE r.user_id = ? AND tq.quest_id = ? AND rs.report_id IS NULL", [$me['user_id'], $targetId]);
    } elseif ($type === 'completion') {
        $p = one("SELECT participation_id, user_id, quest_id FROM participation WHERE participation_id = ?", [$targetId]);
        // must be someone else's participation that is complete right now (Milestone 1 rule)
        if (!$p || (int)$p['user_id'] === $me['user_id'] || !participation_progress($targetId)['complete']) {
            flash('error', "You can only flag another person's finished quest."); redirect("/quest/$questId");
        }
        $dup = val("SELECT 1 FROM report r JOIN targets_completion tc ON tc.report_id = r.report_id
                    LEFT JOIN resolves rs ON rs.report_id = r.report_id
                    WHERE r.user_id = ? AND tc.participation_id = ? AND rs.report_id IS NULL", [$me['user_id'], $targetId]);
    } else {
        flash('error', 'Unknown report type.'); redirect("/quest/$questId");
    }
    if ($dup) { flash('info', 'You already flagged this; a moderator will look at it.'); redirect("/quest/$questId"); }

    tx(function (PDO $pdo) use ($me, $reason, $type, $targetId) {
        q("INSERT INTO report (created_at, reason, user_id) VALUES (CURRENT_TIMESTAMP, ?, ?)", [$reason, $me['user_id']]);
        $rid = (int)$pdo->lastInsertId();
        if ($type === 'quest') {
            q("INSERT INTO targets_quest (report_id, quest_id) VALUES (?, ?)", [$rid, $targetId]);
        } else {
            q("INSERT INTO targets_completion (report_id, participation_id) VALUES (?, ?)", [$rid, $targetId]);
        }
    });
    flash('ok', 'Flag sent to the moderators. Thanks for keeping quests honest.');
    redirect("/quest/$questId");
}

/* ================================================================ archive */

function archive_show(int $archiveId): void
{
    $me = require_login();
    $a = one("SELECT aq.archive_id, aq.original_quest_id, aq.title, aq.description, aq.difficulty, af.completed_at
              FROM archived_quest aq JOIN archived_for af ON af.archive_id = aq.archive_id
              WHERE aq.archive_id = ? AND af.user_id = ?", [$archiveId, $me['user_id']]);
    if (!$a && $me['is_admin']) {
        $a = one("SELECT archive_id, original_quest_id, title, description, difficulty, NULL AS completed_at
                  FROM archived_quest WHERE archive_id = ?", [$archiveId]);
    }
    if (!$a) {
        http_response_code(404);
        render('error', ['title' => 'Not in your archive', 'message' => 'Archives are only visible to the people who finished the quest.']);
        return;
    }
    render('archive', [
        'title' => $a['title'], 'tab' => 'dashboard', 'a' => $a,
        'tasks' => all("SELECT order_index, task_description FROM archived_tasks WHERE archive_id = ? ORDER BY order_index", [$archiveId]),
        'tags' => array_column(all("SELECT archived_tag FROM archived_tags WHERE archive_id = ? ORDER BY archived_tag", [$archiveId]), 'archived_tag'),
        'finisherCount' => (int)val("SELECT COUNT(*) FROM archived_for WHERE archive_id = ?", [$archiveId]),
    ]);
}

/* ================================================================= export */

function export_history(): void
{
    $me = require_login();
    $format = ($_GET['format'] ?? 'csv') === 'json' ? 'json' : 'csv';
    $live = all(
        "SELECT q.quest_id, q.title, q.difficulty, p.joined_at,
                COUNT(t.task_num) AS tasks_total,
                SUM(CASE WHEN po.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS tasks_done,
                MAX(po.completed_at) AS last_activity,
                r.rating AS my_rating, r.comment AS my_review
         FROM participation p
         JOIN quest q ON q.quest_id = p.quest_id
         JOIN task t ON t.quest_id = p.quest_id
         LEFT JOIN progresses_on po ON po.participation_id = p.participation_id AND po.task_num = t.task_num
         LEFT JOIN review r ON r.participation_id = p.participation_id
         WHERE p.user_id = ?
         GROUP BY p.participation_id, q.quest_id, q.title, q.difficulty, p.joined_at, r.rating, r.comment
         ORDER BY p.joined_at", [$me['user_id']]);
    $tags = tags_for(array_column($live, 'quest_id'));
    $rows = [];
    foreach ($live as $r) {
        $done = (int)$r['tasks_done'];
        $total = (int)$r['tasks_total'];
        $rows[] = [
            'source' => 'live', 'quest_id' => (int)$r['quest_id'], 'title' => $r['title'], 'difficulty' => $r['difficulty'],
            'tags' => implode('; ', array_column($tags[(int)$r['quest_id']] ?? [], 'name')),
            'joined_at' => $r['joined_at'], 'status' => $done === $total ? 'completed' : 'in progress',
            'completed_at' => $done === $total ? $r['last_activity'] : null,
            'tasks_done' => $done, 'tasks_total' => $total,
            'my_rating' => $r['my_rating'] !== null ? (int)$r['my_rating'] : null, 'my_review' => $r['my_review'],
        ];
    }
    foreach (all("SELECT aq.archive_id, aq.original_quest_id, aq.title, aq.difficulty, af.completed_at
                  FROM archived_for af JOIN archived_quest aq ON aq.archive_id = af.archive_id
                  WHERE af.user_id = ? ORDER BY af.completed_at", [$me['user_id']]) as $a) {
        $atags = array_column(all("SELECT archived_tag FROM archived_tags WHERE archive_id = ? ORDER BY archived_tag", [(int)$a['archive_id']]), 'archived_tag');
        $n = (int)val("SELECT COUNT(*) FROM archived_tasks WHERE archive_id = ?", [(int)$a['archive_id']]);
        $rows[] = [
            'source' => 'archived', 'quest_id' => (int)$a['original_quest_id'], 'title' => $a['title'], 'difficulty' => $a['difficulty'],
            'tags' => implode('; ', $atags), 'joined_at' => null, 'status' => 'completed (quest deleted)',
            'completed_at' => $a['completed_at'], 'tasks_done' => $n, 'tasks_total' => $n, 'my_rating' => null, 'my_review' => null,
        ];
    }
    $fname = 'sidequest-' . preg_replace('/[^a-z0-9_]/', '', $me['username']) . '-' . date('Ymd');
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"$fname.json\"");
        echo json_encode([
            'user' => $me['username'],
            'exported_at' => gmdate('c'),
            'rank' => rank_info(completed_quest_count($me['user_id'])),
            'quests' => $rows,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$fname.csv\"");
    $out = fopen('php://output', 'w');
    fputcsv($out, array_keys($rows[0] ?? ['source' => 1, 'quest_id' => 1, 'title' => 1, 'difficulty' => 1, 'tags' => 1, 'joined_at' => 1,
        'status' => 1, 'completed_at' => 1, 'tasks_done' => 1, 'tasks_total' => 1, 'my_rating' => 1, 'my_review' => 1]));
    foreach ($rows as $r) {
        // neutralise spreadsheet formula injection
        $r = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r);
        fputcsv($out, $r);
    }
    fclose($out);
}

/* ================================================================ account */

function account_form(): void
{
    $me = require_login();
    render('account', ['title' => 'Account', 'tab' => '',
        'u' => one("SELECT user_id, username, email, created_at FROM users WHERE user_id = ?", [$me['user_id']])]);
}

function account_update(): void
{
    $me = require_login();
    $username = strtolower(post_str('username', 50));
    $email = strtolower(post_str('email', 100));
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) { flash('error', 'Usernames are 3–30 characters: letters, numbers and underscores.'); redirect('/account'); }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error', 'Enter a valid email address.'); redirect('/account'); }
    try {
        q("UPDATE users SET username = ?, email = ? WHERE user_id = ?", [$username, $email, $me['user_id']]);
    } catch (PDOException $e) {
        if (is_check_violation($e)) { flash('error', 'Your email must be an @virginia.edu address.'); redirect('/account'); }
        if (is_duplicate($e)) { flash('error', 'That username or email is taken.'); redirect('/account'); }
        throw $e;
    }
    $_SESSION['username'] = $username;
    flash('ok', 'Account details saved.');
    redirect('/account');
}

function account_password(): void
{
    $me = require_login();
    $current = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $stored = (string)val("SELECT password_hash FROM users WHERE user_id = ?", [$me['user_id']]);
    $valid = password_verify($current, $stored)
        || (preg_match('/^[0-9a-f]{64}$/', $stored) && hash_equals($stored, hash('sha256', $current)));
    if (!$valid) { flash('error', 'Your current password is not right.'); redirect('/account'); }
    if (strlen($new) < 8) { flash('error', 'Use at least 8 characters for the new password.'); redirect('/account'); }
    q("UPDATE users SET password_hash = ? WHERE user_id = ?", [password_hash($new, PASSWORD_DEFAULT), $me['user_id']]);
    session_regenerate_id(true);
    flash('ok', 'Password changed.');
    redirect('/account');
}

/* ================================================================== admin */

function admin_page(): void
{
    require_admin();
    $pending = all(
        "SELECT r.report_id, r.created_at, r.reason, u.username AS reporter,
                CASE WHEN tq.report_id IS NOT NULL THEN 'quest'
                     WHEN tc.report_id IS NOT NULL THEN 'completion'
                     ELSE 'missing target' END AS target_type,
                tq.quest_id AS target_quest_id, tc.participation_id,
                COALESCE(q1.title, q2.title) AS quest_title,
                COALESCE(q1.quest_id, q2.quest_id) AS quest_id,
                COALESCE(q1.status, q2.status) AS quest_status,
                cu.username AS completer
         FROM report r
         JOIN users u ON u.user_id = r.user_id
         LEFT JOIN resolves rs ON rs.report_id = r.report_id
         LEFT JOIN targets_quest tq ON tq.report_id = r.report_id
         LEFT JOIN quest q1 ON q1.quest_id = tq.quest_id
         LEFT JOIN targets_completion tc ON tc.report_id = r.report_id
         LEFT JOIN participation p ON p.participation_id = tc.participation_id
         LEFT JOIN quest q2 ON q2.quest_id = p.quest_id
         LEFT JOIN users cu ON cu.user_id = p.user_id
         WHERE rs.report_id IS NULL
         ORDER BY r.created_at ASC, r.report_id ASC");
    foreach ($pending as &$r) {
        if ($r['target_type'] === 'completion') {
            $r['progress'] = participation_progress((int)$r['participation_id']);
            $r['joined_at'] = val("SELECT joined_at FROM participation WHERE participation_id = ?", [(int)$r['participation_id']]);
        }
    }
    unset($r);
    render('admin', [
        'title' => 'Moderation', 'tab' => 'admin',
        'pending' => $pending,
        'resolved' => all(
            "SELECT r.report_id, r.reason, rs.action_taken, rs.resolved_at, a.username AS admin_name, u.username AS reporter
             FROM resolves rs JOIN report r ON r.report_id = rs.report_id
             JOIN users a ON a.user_id = rs.user_id JOIN users u ON u.user_id = r.user_id
             ORDER BY rs.resolved_at DESC, r.report_id DESC LIMIT 25"),
        'hidden' => all("SELECT q.quest_id, q.title, u.username AS creator, q.created_at FROM quest q
                         JOIN users u ON u.user_id = q.user_id WHERE q.status = 'hidden' ORDER BY q.title"),
        'tags' => all_tags(),
        'counts' => one("SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM quest) AS quests,
                                (SELECT COUNT(*) FROM participation) AS participations,
                                (SELECT COUNT(*) FROM archived_quest) AS archives"),
    ]);
}

function admin_resolve(int $reportId): void
{
    $me = require_admin();
    $action = post_str('action', 30);
    $r = one("SELECT r.report_id, tq.quest_id, tc.participation_id
              FROM report r
              LEFT JOIN resolves rs ON rs.report_id = r.report_id
              LEFT JOIN targets_quest tq ON tq.report_id = r.report_id
              LEFT JOIN targets_completion tc ON tc.report_id = r.report_id
              WHERE r.report_id = ? AND rs.report_id IS NULL", [$reportId]);
    if (!$r) { flash('error', 'That report was already handled.'); redirect('/admin'); }

    $resolve = function (string $text) use ($reportId, $me) {
        // Milestone 2 "resolve a report" insert; resolves.user_id must reference admin(user_id)
        q("INSERT INTO resolves (report_id, user_id, action_taken, resolved_at)
           SELECT r.report_id, a.user_id, ?, CURRENT_TIMESTAMP
           FROM report r JOIN admin a ON a.user_id = ?
           WHERE r.report_id = ? AND NOT EXISTS (SELECT 1 FROM resolves rs WHERE rs.report_id = r.report_id)",
          [$text, $me['user_id'], $reportId]);
    };

    $qid = $r['quest_id'] ? (int)$r['quest_id'] : null;
    $pid = $r['participation_id'] ? (int)$r['participation_id'] : null;
    switch ($action) {
        case 'dismiss':
            tx(fn() => $resolve($qid ? 'Flag rejected - quest allowed' : 'Flag rejected - completion stands'));
            flash('ok', 'Flag dismissed.');
            break;
        case 'hide':
            if (!$qid) break;
            tx(function () use ($qid, $resolve) {
                q("UPDATE quest SET status = 'hidden' WHERE quest_id = ?", [$qid]);
                $resolve('Quest hidden');
            });
            flash('ok', 'Quest hidden from Explore. Existing participants keep their progress.');
            break;
        case 'delete':
            if (!$qid) break;
            $resolve('Quest deleted');        // recorded, then removed with the quest's reports
            $res = delete_quest_with_archive($qid);
            flash('ok', 'Quest deleted' . ($res['archived_for'] ? " and archived for {$res['archived_for']} finisher(s)." : '.'));
            break;
        case 'reject':
            if (!$pid) break;
            // reset every task and remove the review (Milestone 1 "Moderation")
            tx(function () use ($pid, $resolve) {
                q("UPDATE progresses_on SET completed_at = NULL WHERE participation_id = ?", [$pid]);
                q("DELETE FROM review WHERE participation_id = ?", [$pid]);
                $resolve('Completion rejected');
            });
            flash('ok', 'Completion rejected: progress reset and review removed.');
            break;
        default:
            flash('error', 'Unknown action.');
    }
    redirect('/admin');
}

function admin_quest_status(int $questId): void
{
    require_admin();
    $status = post_str('status', 10) === 'hidden' ? 'hidden' : 'active';
    q("UPDATE quest SET status = ? WHERE quest_id = ?", [$status, $questId]);
    flash('ok', $status === 'active' ? 'Quest restored to Explore.' : 'Quest hidden.');
    back('/admin');
}

function admin_tag_create(): void
{
    require_admin();
    $name = strtolower(post_str('name', 50));
    if (!preg_match('/^[a-z0-9][a-z0-9 \-]{1,29}$/', $name)) { flash('error', 'Tags are 2–30 lowercase letters, numbers, spaces or dashes.'); redirect('/admin#tags'); }
    try {
        q("INSERT INTO tag (name) VALUES (?)", [$name]);
        flash('ok', "Tag “{$name}” added.");
    } catch (PDOException $e) {
        if (!is_duplicate($e)) throw $e;
        flash('error', 'That tag already exists.');
    }
    redirect('/admin#tags');
}

function admin_tag_update(int $tagId): void
{
    require_admin();
    $name = strtolower(post_str('name', 50));
    if (!preg_match('/^[a-z0-9][a-z0-9 \-]{1,29}$/', $name)) { flash('error', 'Tags are 2–30 lowercase letters, numbers, spaces or dashes.'); redirect('/admin#tags'); }
    try {
        q("UPDATE tag SET name = ? WHERE tag_id = ?", [$name, $tagId]);
        flash('ok', 'Tag renamed.');
    } catch (PDOException $e) {
        if (!is_duplicate($e)) throw $e;
        flash('error', 'Another tag already has that name.');
    }
    redirect('/admin#tags');
}

function admin_tag_delete(int $tagId): void
{
    require_admin();
    try {
        // tagged_with.tag_id has no ON DELETE CASCADE, so the FK blocks deleting a tag in use
        q("DELETE FROM tag WHERE tag_id = ?", [$tagId]);
        flash('ok', 'Tag deleted.');
    } catch (PDOException $e) {
        if (!is_fk_violation($e)) throw $e;
        flash('error', 'That tag is still on some quests, so it cannot be deleted.');
    }
    redirect('/admin#tags');
}
