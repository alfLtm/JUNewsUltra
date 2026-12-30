<?php
declare(strict_types=1);

use Redakce\App;
use Redakce\Controller\Admin;
use Redakce\Controller\Site;
use Redakce\HttpError;

require dirname(__DIR__) . '/vendor/autoload.php';

header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

session_name('redakce');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', '1');
session_start();

try {
    $app = new App(App::config());
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(503);
    exit('Web je dočasně nedostupný (databáze neodpovídá).');
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($app->base !== '' && str_starts_with($path, $app->base)) {
    $path = substr($path, strlen($app->base));
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];
$site = new Site($app);
$admin = new Admin($app);
$types = 'news|page|event|notice';

$routes = [
    ['GET', '/', $site->home(...)],
    ['GET', '/aktuality', $site->news(...)],
    ['GET', '/akce', $site->events(...)],
    ['GET', '/akce\.ics', $site->calendar(...)],
    ['GET', '/uredni-deska', $site->board(...)],
    ['GET', '/aktuality/([a-z0-9-]+)', fn ($s) => $site->detail('news', $s)],
    ['GET', '/akce/([a-z0-9-]+)', fn ($s) => $site->detail('event', $s)],
    ['GET', '/uredni-deska/([a-z0-9-]+)', fn ($s) => $site->detail('notice', $s)],
    ['GET', '/stranka/([a-z0-9-]+)', fn ($s) => $site->detail('page', $s)],
    ['GET', '/hledat', $site->search(...)],
    ['GET|POST', '/hlaseni', $site->report(...)],
    ['GET', '/soubor/(\d+)', fn ($id) => $site->file((int) $id)],
    ['GET', '/rss\.xml', $site->rss(...)],
    ['GET', '/sitemap\.xml', $site->sitemap(...)],

    ['GET|POST', '/admin/login', $admin->login(...)],
    ['POST', '/admin/logout', $admin->logout(...)],
    ['GET', '/admin', $admin->dashboard(...)],
    ['GET', '/admin/hledat', $admin->search(...)],
    ['GET', "/admin/obsah/($types)", $admin->list(...)],
    ['GET|POST', "/admin/obsah/($types)/novy", $admin->create(...)],
    ['GET|POST', '/admin/polozka/(\d+)', $admin->edit(...)],
    ['POST', '/admin/polozka/(\d+)/stav', $admin->status(...)],
    ['POST', '/admin/polozka/(\d+)/smazat', $admin->delete(...)],
    ['POST', '/admin/polozka/(\d+)/obnovit', $admin->restore(...)],
    ['POST', '/admin/polozka/(\d+)/komentar', $admin->comment(...)],
    ['POST', '/admin/polozka/(\d+)/zamek', $admin->lock(...)],
    ['GET', '/admin/nahled/(\d+)', $admin->preview(...)],
    ['GET|POST', '/admin/media', $admin->media(...)],
    ['POST', '/admin/media/(\d+)', $admin->updateMedia(...)],
    ['POST', '/admin/media/(\d+)/smazat', $admin->deleteMedia(...)],
    ['POST', '/admin/upload', $admin->upload(...)],
    ['GET|POST', '/admin/kategorie', $admin->categories(...)],
    ['GET|POST', '/admin/menu', $admin->menu(...)],
    ['GET|POST', '/admin/upozorneni', $admin->alerts(...)],
    ['GET|POST', '/admin/hlaseni', $admin->reports(...)],
    ['GET|POST', '/admin/uzivatele', $admin->users(...)],
    ['GET|POST', '/admin/ucet', $admin->account(...)],
    ['GET', '/admin/protokol', $admin->audit(...)],
];

try {
    if ($method === 'HEAD') {
        $method = 'GET';
    }
    // An oversized upload arrives with an empty $_POST, which would otherwise look like a CSRF failure.
    if ($method === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw new HttpError(413, 'Odesílaná data jsou příliš velká.');
    }
    if ($method === 'POST' && !hash_equals($app->csrf(), input('_csrf'))) {
        throw new HttpError(419, 'Platnost formuláře vypršela, načtěte stránku znovu.');
    }
    foreach ($routes as [$methods, $pattern, $handler]) {
        if (!in_array($method, explode('|', $methods), true) || !preg_match("~^$pattern$~D", $path, $m)) {
            continue;
        }
        if (str_starts_with($path, '/admin') && $path !== '/admin/login' && !$app->auth->user()) {
            $app->redirect('/admin/login');
        }
        $handler(...array_slice($m, 1));
        exit;
    }
    throw new HttpError(404, 'Stránka nenalezena.');
} catch (Throwable $e) {
    $status = $e instanceof HttpError ? $e->getCode() : 500;
    if ($status === 500) {
        error_log((string) $e);
    }
    $message = $status === 500 ? 'Došlo k chybě na serveru.' : $e->getMessage();
    if (App::wantsJson()) {
        http_response_code($status);
        header('Content-Type: application/json');
        exit(json_encode(['error' => $message]));
    }
    $admin = str_starts_with($path, '/admin') && $app->auth->user();
    $app->render($admin ? 'admin/error' : 'site/error', ['title' => 'Chyba', 'message' => $message], $status);
}
