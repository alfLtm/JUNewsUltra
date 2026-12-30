<?php
/**
 * End-to-end tests against a real web server and MySQL. They DROP all tables of the test database.
 *   REDAKCE_DB_DSN='mysql:host=127.0.0.1;dbname=redakce_test;charset=utf8mb4' REDAKCE_DB_USER=... REDAKCE_DB_PASSWORD=... php tests/run.php
 */
declare(strict_types=1);

use Redakce\Db;
use Redakce\Totp;

$root = dirname(__DIR__);
require "$root/vendor/autoload.php";

$dsn = (string) getenv('REDAKCE_DB_DSN');
if (!preg_match('/dbname=\w*_test\b/', $dsn)) {
    exit("REDAKCE_DB_DSN must point to a database whose name ends with _test.\n");
}
$db = new Db($dsn, (string) getenv('REDAKCE_DB_USER'), (string) getenv('REDAKCE_DB_PASSWORD'));
$db->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($db->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $db->pdo->exec("DROP TABLE `$table`");
}
$db->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$storage = sys_get_temp_dir() . '/redakce-test-' . bin2hex(random_bytes(4));
mkdir("$storage/sessions", 0700, true);
putenv("REDAKCE_STORAGE=$storage");
$password = 'dlouhe-testovaci-heslo';
putenv("REDAKCE_ADMIN_PASSWORD=$password");
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/bin/install.php") . ' admin@test.cz Admin --demo', $code);
if ($code !== 0) {
    exit(1);
}

$port = random_int(20000, 40000);
$server = proc_open(
    [PHP_BINARY, '-d', "session.save_path=$storage/sessions", '-S', "127.0.0.1:$port", '-t', "$root/public", "$root/bin/router.php"],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', "$storage/server.log", 'w']],
    $pipes
);
usleep(400000);

$failed = 0;
$passed = 0;
function check(bool $ok, string $what): void
{
    global $failed, $passed;
    $ok ? $passed++ : $failed++;
    if (!$ok) {
        echo "FAIL: $what\n";
    }
}

/** A browser with its own cookie jar. */
final class Client
{
    private string $jar;

    public function __construct(private readonly string $url)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    public function get(string $path): array
    {
        return $this->request($path);
    }

    public function post(string $path, array $data, bool $csrf = true): array
    {
        if ($csrf) {
            preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->request('/admin/ucet', follow: true)['body'] . $this->request('/hlaseni')['body'], $m);
            $data['_csrf'] = $m[1] ?? '';
        }
        $multipart = array_filter($data, static fn ($v) => $v instanceof CURLFile);

        return $this->request($path, $multipart ? $data : http_build_query($data));
    }

    private function request(string $path, mixed $post = null, bool $follow = false): array
    {
        $curl = curl_init($this->url . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_PROXY => '']);
        if ($post !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
        }
        $raw = (string) curl_exec($curl);
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $result = ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'headers' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
        curl_close($curl);

        return $result;
    }
}

$url = "http://127.0.0.1:$port";
$anon = new Client($url);
$admin = new Client($url);
$editor = new Client($url);
$clerk = new Client($url);
$login = static fn (Client $c, string $email, string $pass, string $code = '') => $c->post('/admin/login', ['email' => $email, 'password' => $pass, 'code' => $code]);
$newId = static fn (array $r) => preg_match('~/admin/polozka/(\d+)~', $r['headers'], $m) ? (int) $m[1] : 0;
$row = static fn (int $id) => $db->one('SELECT * FROM content WHERE id = ?', [$id]);
$fields = static fn (array $extra = []) => $extra + ['title' => 'Zpráva', 'perex' => '', 'body' => '<p>Text</p>', 'version' => 1, 'category_id' => 0, 'image_id' => 0, 'publish_at' => '', 'unpublish_at' => ''];

// Public pages
foreach (['/', '/aktuality', '/akce', '/uredni-deska', '/uredni-deska?archiv=1', '/hlaseni', '/hledat?q=most', '/rss.xml', '/sitemap.xml', '/akce.ics', '/stranka/kontakty'] as $path) {
    $r = $anon->get($path);
    check($r['status'] === 200 && !preg_match('/(Warning|Fatal error|Notice):/', $r['body']), "GET $path: {$r['status']}");
}
check(str_contains($anon->get('/hledat?q=mostu')['body'], 'Oprava mostu'), 'search matches inflected word');
check(str_contains($anon->get('/hledat?q=pozemek')['body'], 'pronájmu'), 'search matches without exact form');
check($anon->get('/hledat?q=%22%2B-*%28')['status'] === 200, 'search survives operator characters');
check($anon->get('/neexistuje')['status'] === 404, '404');

// Access control
check(str_contains($anon->get('/admin')['headers'], '/admin/login'), 'admin requires login');
check($anon->post('/admin/login', ['email' => 'admin@test.cz', 'password' => $password], false)['status'] === 419, 'CSRF enforced');
check($login($admin, 'admin@test.cz', 'spatne')['status'] === 401, 'wrong password');
check($login($admin, 'admin@test.cz', $password)['status'] === 303, 'login');
foreach (['/admin', '/admin/obsah/news', '/admin/obsah/notice/novy', '/admin/media', '/admin/menu', '/admin/kategorie', '/admin/upozorneni', '/admin/hlaseni', '/admin/uzivatele', '/admin/ucet', '/admin/protokol'] as $path) {
    $r = $admin->get($path);
    check($r['status'] === 200 && !preg_match('/(Warning|Fatal error|Notice):/', $r['body']), "GET $path: {$r['status']}");
}
foreach (['editor' => 'redaktor@test.cz', 'clerk' => 'deska@test.cz'] as $role => $email) {
    $admin->post('/admin/uzivatele', ['name' => $role, 'email' => $email, 'password' => $password, 'role' => $role]);
}
$login($editor, 'redaktor@test.cz', $password);
$login($clerk, 'deska@test.cz', $password);
check($editor->get('/admin/uzivatele')['status'] === 403, 'editor cannot manage users');
check($editor->get('/admin/obsah/notice')['status'] === 403, 'editor cannot open notice board');

// Workflow, sanitising, revisions
$id = $newId($editor->post('/admin/obsah/news/novy', $fields(['title' => 'Tajný koncept', 'body' => '<p onclick="x()">Ahoj</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>'])));
check($id > 0, 'editor creates draft');
check(!preg_match('/onclick|<script|javascript:/i', $row($id)['body']), 'body sanitised: ' . $row($id)['body']);
check($anon->get('/aktuality/tajny-koncept')['status'] === 404, 'draft is not public');
check($editor->post("/admin/polozka/$id/stav", ['to' => 'published'])['status'] === 422, 'editor cannot publish');
check($editor->post("/admin/polozka/$id/stav", ['to' => 'review'])['status'] === 303, 'submit for review');
check($editor->post("/admin/polozka/$id", $fields(['version' => $row($id)['version']]))['status'] === 403, 'author cannot edit during review');
check($admin->post("/admin/polozka/$id/stav", ['to' => 'published'])['status'] === 303, 'admin publishes');
check($anon->get('/aktuality/tajny-koncept')['status'] === 200, 'published is public');
check($editor->post("/admin/polozka/$id/smazat", [])['status'] === 403, 'author cannot delete published');
$version = $row($id)['version'];
check($admin->post("/admin/polozka/$id", $fields(['title' => 'Nový nadpis', 'version' => $version]))['status'] === 303, 'edit published');
check($admin->post("/admin/polozka/$id", $fields(['version' => $version]))['status'] === 409, 'stale version rejected');
$revision = (int) $db->value('SELECT id FROM revisions WHERE content_id = ? ORDER BY id DESC LIMIT 1', [$id]);
$admin->post("/admin/polozka/$id/obnovit", ['revision' => $revision]);
check($row($id)['title'] === 'Tajný koncept', 'revision restored');
check(str_contains($admin->get("/admin/polozka/$id")['body'], 'Historie verzí'), 'edit page shows history');
$admin->post("/admin/polozka/$id/komentar", ['body' => 'Poznámka']);
check(str_contains($admin->get("/admin/polozka/$id")['body'], 'Poznámka'), 'comment');

// Scheduling
$future = $newId($admin->post('/admin/obsah/news/novy', $fields(['title' => 'Budouci', 'publish_at' => date('Y-m-d\TH:i', time() + 86400)])));
$admin->post("/admin/polozka/$future/stav", ['to' => 'published']);
check($anon->get('/aktuality/budouci')['status'] === 404, 'scheduled item hidden until its time');

// Notice board with attachment
$pdf = "$storage/vyhlaska.pdf";
file_put_contents($pdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
$notice = $newId($clerk->post('/admin/obsah/notice/novy', $fields(['title' => 'Vyhláška', 'reference' => 'MU/5', 'origin' => 'MÚ', 'files[0]' => new CURLFile($pdf, 'application/pdf', 'vyhlaska.pdf')])));
check($notice > 0, 'clerk creates notice');
$media = (int) $db->value('SELECT media_id FROM attachments WHERE content_id = ?', [$notice]);
check($media > 0 && $anon->get("/soubor/$media")['status'] === 404, 'attachment of a draft is private');
check($clerk->post("/admin/polozka/$notice/stav", ['to' => 'published'])['status'] === 303, 'clerk posts notice');
check($anon->get("/soubor/$media")['status'] === 200, 'attachment of posted notice is public');
check(str_contains($anon->get('/uredni-deska/vyhlaska')['body'], 'SHA-256'), 'notice detail lists hash');
check($admin->post("/admin/polozka/$notice", $fields(['title' => 'Změna', 'version' => $row($notice)['version']]))['status'] === 422, 'posted notice is immutable');
check($admin->post("/admin/polozka/$notice/smazat", [])['status'] === 422, 'posted notice cannot be deleted');
check($admin->post("/admin/polozka/$notice/stav", ['to' => 'draft'])['status'] === 422, 'posted notice cannot return to draft');
check($admin->post("/admin/media/$media/smazat", [])['status'] === 422, 'used file cannot be deleted');
sleep(1);
$clerk->post("/admin/polozka/$notice/stav", ['to' => 'archived']);
check(str_contains($anon->get('/uredni-deska?archiv=1')['body'], 'Vyhláška'), 'taken down notice is in the archive');
check(!str_contains($anon->get('/uredni-deska')['body'], 'Vyhláška'), 'and not on the current board');
check($anon->get('/uredni-deska/vyhlaska')['status'] === 200 && $anon->get("/soubor/$media")['status'] === 200, 'archived notice stays readable');
check($admin->post("/admin/polozka/$notice/smazat", [])['status'] === 422, 'archived notice cannot be deleted');

$planned = $newId($clerk->post('/admin/obsah/notice/novy', $fields(['title' => 'Planovana', 'publish_at' => date('Y-m-d\TH:i', time() + 86400)])));
$clerk->post("/admin/polozka/$planned/stav", ['to' => 'published']);
$clerk->post("/admin/polozka/$planned", $fields(['title' => 'Planovana', 'publish_at' => '2020-01-01T00:00', 'version' => $row($planned)['version']]));
check($row($planned)['publish_at'] >= date('Y-m-d H:i:s', time() - 60) && $row($planned)['posted_at'] === $row($planned)['publish_at'], 'scheduled notice cannot be backdated');
$cancelled = $newId($clerk->post('/admin/obsah/notice/novy', $fields(['title' => 'Zrusena', 'publish_at' => date('Y-m-d\TH:i', time() + 86400)])));
$clerk->post("/admin/polozka/$cancelled/stav", ['to' => 'published']);
$clerk->post("/admin/polozka/$cancelled/stav", ['to' => 'archived']);
check($row($cancelled)['status'] === 'archived' && $row($cancelled)['posted_at'] === null, 'cancelled notice is never posted');

// One-step save and publish / submit
$direct = $newId($admin->post('/admin/obsah/news/novy', $fields(['title' => 'Primo', 'then' => 'published'])));
check($direct > 0 && $row($direct)['status'] === 'published', 'save and publish in one step');
check($editor->post('/admin/obsah/news/novy', $fields(['title' => 'Obchazeni', 'then' => 'published']))['status'] === 422, 'editor cannot publish through the save button');
check(!$db->value("SELECT 1 FROM content WHERE title = 'Obchazeni'"), 'and nothing is half saved');
$sent = $newId($editor->post('/admin/obsah/news/novy', $fields(['title' => 'Ke schvaleni', 'then' => 'review'])));
check($sent > 0 && $row($sent)['status'] === 'review', 'save and submit in one step');
$admin->post("/admin/polozka/$sent/stav", ['to' => 'rejected', 'note' => 'Doplnte termin']);
check($row($sent)['status'] === 'rejected' && (bool) $db->value("SELECT 1 FROM comments WHERE content_id = ? AND body = 'Doplnte termin'", [$sent]), 'return with a note');
check(str_contains($admin->get('/admin/hledat?q=Primo')['body'], "/admin/polozka/$direct"), 'admin search');
foreach (['/admin/obsah/news?stav=published&strana=99', '/admin/hlaseni?stav=new', '/admin/hledat?q=%25'] as $path) {
    check($admin->get($path)['status'] === 200, "GET $path");
}
$admin->post("/admin/media/$media", ['alt' => 'Popis souboru']);
check($db->value('SELECT alt FROM media WHERE id = ?', [$media]) === 'Popis souboru', 'alt text edit');

// Events
check($admin->post('/admin/obsah/event/novy', $fields(['title' => 'Bez data', 'start' => '', 'end' => '', 'place' => '']))['status'] === 422, 'event needs a start');

// Citizen reports
$report = ['category' => 'Jiné', 'place' => 'Náměstí', 'description' => 'Rozbitá lavička', 'email' => 'obcan@example.com', 'website' => ''];
check($anon->post('/hlaseni', ['website' => 'spam'] + $report)['status'] === 422, 'honeypot');
$r = $anon->post('/hlaseni', $report);
$code = (string) $db->value('SELECT code FROM reports');
check($r['status'] === 200 && $code !== '' && str_contains($r['body'], $code), 'report accepted');
$admin->post('/admin/hlaseni', ['id' => $db->value('SELECT id FROM reports'), 'status' => 'done', 'response' => 'Opraveno']);
$status = $anon->get("/hlaseni?kod=$code")['body'];
check(str_contains($status, 'Opraveno') && !str_contains($status, 'obcan@example.com'), 'status lookup without personal data');

// Menu, alerts, categories
$admin->post('/admin/menu', ['label' => 'Zlý', 'url' => 'javascript:alert(1)']);
check(!$db->value("SELECT 1 FROM menu WHERE label = 'Zlý'"), 'menu rejects javascript: URL');
$admin->post('/admin/upozorneni', ['message' => 'Odstávka vody', 'level' => 'danger']);
check(str_contains($anon->get('/')['body'], 'Odstávka vody'), 'alert on site');
$admin->post('/admin/kategorie', ['name' => 'Životní prostředí']);
check((bool) $db->value("SELECT 1 FROM categories WHERE slug = 'zivotni-prostredi'"), 'category');

// Two-factor login and lockout
$secret = Totp::secret();
$db->run("UPDATE users SET totp_secret = ? WHERE email = 'deska@test.cz'", [$secret]);
$second = new Client($url);
check(str_contains($login($second, 'deska@test.cz', $password)['body'], 'ověřovací aplikace'), '2FA code requested');
$totp = Totp::code($secret, intdiv(time(), 30));
check($login($second, 'deska@test.cz', $password, $totp)['status'] === 303, '2FA login');
check($login(new Client($url), 'deska@test.cz', $password, $totp)['status'] === 401, '2FA code cannot be replayed');
for ($i = 0; $i < 6; $i++) {
    $r = $login(new Client($url), 'redaktor@test.cz', 'spatne');
}
check(str_contains($r['body'], 'Příliš mnoho pokusů'), 'brute force lockout');

// Disabled account loses its session
$editorId = $db->value("SELECT id FROM users WHERE email = 'redaktor@test.cz'");
$admin->post('/admin/uzivatele', ['id' => $editorId, 'role' => 'editor']);
check($editor->get('/admin')['status'] === 303, 'deactivated user is logged out');

proc_terminate($server);
$log = (string) file_get_contents("$storage/server.log");
check(!preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|Exception/', $log), "server log clean:\n$log");

echo "$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
