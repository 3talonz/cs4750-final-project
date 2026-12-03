<?php
/**
 * UVA SideQuest - core: config, session, security headers, DB access, helpers.
 * CS 4750 Final Deliverable.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

/* ------------------------------------------------------------------ session
 * Cookie is HttpOnly (JS cannot read it), SameSite=Lax (blocks cross-site POSTs),
 * and Secure whenever the request came in over HTTPS (always true on App Engine).
 */
$isHttps = (($_SERVER['HTTPS'] ?? '') === 'on')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('sq_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/* -------------------------------------------------------- security headers */
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; img-src 'self' data:; "
    . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

/* -------------------------------------------------------------- database
 * Two MySQL accounts with different privileges (see sql/04_security.sql):
 *   sq_app_user  - regular users and anonymous visitors (login / register)
 *   sq_app_admin - only used while an admin is signed in
 * The account is chosen from the server-side session, never from user input.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
    ];
    if (env('DB_DRIVER', 'mysql') === 'sqlite') {          // local automated tests only
        $pdo = new PDO('sqlite:' . env('SQLITE_PATH'), null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }
    $isAdmin = !empty($_SESSION['is_admin']);
    $user = $isAdmin ? env('DB_ADMIN_USER', env('DB_APP_USER')) : env('DB_APP_USER');
    $pass = $isAdmin ? env('DB_ADMIN_PASS', env('DB_APP_PASS')) : env('DB_APP_PASS');
    $name = env('DB_NAME', 'sidequest');
    $socket = env('DB_SOCKET');            // App Engine: /cloudsql/PROJECT:REGION:INSTANCE
    $dsn = $socket
        ? "mysql:unix_socket={$socket};dbname={$name};charset=utf8mb4"
        : 'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306')
          . ";dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, $opts);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

/** Run a prepared statement. Every query in the app goes through here: no string-built SQL with user input. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $key = is_int($k) ? $k + 1 : (str_starts_with($k, ':') ? $k : ':' . $k);
        $type = is_int($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue($key, $v, $type);
    }
    $st->execute();
    return $st;
}
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $p = []): mixed { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

function tx(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $out = $fn($pdo);
        $pdo->commit();
        return $out;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** CHECK constraint violated (MySQL 3819 / SQLite). */
function is_check_violation(PDOException $e): bool
{
    return (int)($e->errorInfo[1] ?? 0) === 3819 || str_contains($e->getMessage(), 'CHECK constraint failed');
}
/** UNIQUE / PRIMARY KEY violated (MySQL 1062 / SQLite). */
function is_duplicate(PDOException $e): bool
{
    return (int)($e->errorInfo[1] ?? 0) === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed');
}
/** Foreign key restrict violated (MySQL 1451 / SQLite). */
function is_fk_violation(PDOException $e): bool
{
    return (int)($e->errorInfo[1] ?? 0) === 1451 || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed');
}

/* ----------------------------------------------------------------- helpers */
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function back(string $fallback = '/dashboard'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    // only same-origin paths, never an open redirect
    if ($ref && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        $path = parse_url($ref, PHP_URL_PATH) ?: $fallback;
        $qs = parse_url($ref, PHP_URL_QUERY);
        redirect($path . ($qs ? '?' . $qs : ''));
    }
    redirect($fallback);
}

/* -------------------------------------------------------------------- CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function require_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/* ------------------------------------------------------------------- auth */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return ['user_id' => (int)$_SESSION['user_id'], 'username' => $_SESSION['username'], 'is_admin' => !empty($_SESSION['is_admin'])];
}
function uid(): int { return (int)($_SESSION['user_id'] ?? 0); }
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Sign in to continue.');
        redirect('/login');
    }
    return $u;
}
function require_admin(): array
{
    $u = require_login();
    // re-check against the admin table on every admin request, not just the session flag
    if (!$u['is_admin'] || !val('SELECT 1 FROM admin WHERE user_id = ?', [$u['user_id']])) {
        http_response_code(403);
        render('error', ['title' => 'Not allowed', 'message' => 'That page is for moderators only.']);
        exit;
    }
    return $u;
}
function login_user(array $row, bool $isAdmin): void
{
    session_regenerate_id(true);           // prevent session fixation
    $_SESSION['user_id'] = (int)$row['user_id'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['is_admin'] = $isAdmin;
    unset($_SESSION['csrf']);
}

/* ------------------------------------------------------------------ views */
function render(string $view, array $vars = [], bool $layout = true): void
{
    extract($vars, EXTR_SKIP);
    $me = current_user();
    ob_start();
    require APP_ROOT . "/views/{$view}.php";
    $content = ob_get_clean();
    if ($layout) {
        require APP_ROOT . '/views/layout.php';
    } else {
        echo $content;
    }
}

function post_str(string $k, int $max = 10000): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function post_int(string $k): int { return (int)($_POST[$k] ?? 0); }

function fmt_date(?string $dt): string
{
    if (!$dt) return '—';
    $t = strtotime($dt . ' UTC');
    return $t ? date('M j, Y', $t) : e($dt);
}
