<?php
/**
 * UVA SideQuest - front controller.
 * App Engine's PHP runtime sends every request to index.php; static files under
 * /assets are served by app.yaml handlers (and by the built-in server locally).
 *
 * Local:  php -S localhost:8080 index.php
 */
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// built-in dev server: let it serve real static files
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path) && str_starts_with($path, '/assets/')) {
    return false;
}

date_default_timezone_set('America/New_York');
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/model.php';
require __DIR__ . '/src/handlers.php';
require __DIR__ . '/views/partials.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim($path, '/') ?: '/';

$routes = [
    ['GET',  '#^/$#',                         'home'],
    ['GET',  '#^/login$#',                    'login_form'],
    ['POST', '#^/login$#',                    'login_submit'],
    ['GET',  '#^/register$#',                 'register_form'],
    ['POST', '#^/register$#',                 'register_submit'],
    ['POST', '#^/logout$#',                   'logout'],
    ['GET',  '#^/dashboard$#',                'dashboard'],
    ['GET',  '#^/explore$#',                  'explore_page'],
    ['GET',  '#^/mine$#',                     'my_quests'],
    ['GET',  '#^/quest/new$#',                'quest_new'],
    ['POST', '#^/quest/new$#',                'quest_create'],
    ['GET',  '#^/quest/(\d+)$#',              'quest_show'],
    ['GET',  '#^/quest/(\d+)/edit$#',         'quest_edit'],
    ['POST', '#^/quest/(\d+)/edit$#',         'quest_update'],
    ['POST', '#^/quest/(\d+)/delete$#',       'quest_delete'],
    ['POST', '#^/quest/(\d+)/join$#',         'quest_join'],
    ['POST', '#^/quest/(\d+)/leave$#',        'quest_leave'],
    ['POST', '#^/quest/(\d+)/review$#',       'review_save'],
    ['POST', '#^/review/(\d+)/delete$#',      'review_delete'],
    ['POST', '#^/report$#',                   'report_create'],
    ['POST', '#^/api/progress$#',             'api_progress'],
    ['GET',  '#^/archive/(\d+)$#',            'archive_show'],
    ['GET',  '#^/export$#',                   'export_history'],
    ['GET',  '#^/account$#',                  'account_form'],
    ['POST', '#^/account$#',                  'account_update'],
    ['POST', '#^/account/password$#',         'account_password'],
    ['GET',  '#^/admin$#',                    'admin_page'],
    ['POST', '#^/admin/report/(\d+)$#',       'admin_resolve'],
    ['POST', '#^/admin/quest/(\d+)/status$#', 'admin_quest_status'],
    ['POST', '#^/admin/tags$#',               'admin_tag_create'],
    ['POST', '#^/admin/tags/(\d+)$#',         'admin_tag_update'],
    ['POST', '#^/admin/tags/(\d+)/delete$#',  'admin_tag_delete'],
];

try {
    foreach ($routes as [$m, $re, $fn]) {
        if (preg_match($re, $path, $mm)) {
            if ($m !== $method) {
                continue;
            }
            if ($method === 'POST') {
                require_csrf();
            }
            $args = array_map('intval', array_slice($mm, 1));
            $fn(...$args);
            exit;
        }
    }
    http_response_code(404);
    render('error', ['title' => 'Off the map', 'message' => "There's no stop at that address."]);
} catch (PDOException $e) {
    error_log('DB error: ' . $e->getMessage());
    http_response_code(500);
    render('error', ['title' => 'Database unavailable',
        'message' => 'Something went wrong talking to the database. Please try again.']);
} catch (Throwable $e) {
    error_log('App error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    render('error', ['title' => 'Something broke', 'message' => 'An unexpected error occurred.']);
}
