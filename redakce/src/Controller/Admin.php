<?php
declare(strict_types=1);

namespace Redakce\Controller;

use Redakce\App;
use Redakce\Auth;
use Redakce\Content;
use Redakce\HttpError;
use Redakce\Totp;

final class Admin
{
    public function __construct(private readonly App $app)
    {
    }

    private function post(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    public function login(): void
    {
        $result = '';
        if ($this->post()) {
            $result = $this->app->auth->attempt(input('email'), (string) ($_POST['password'] ?? ''), input('code'), $_SERVER['REMOTE_ADDR'] ?? '');
            if ($result === 'ok') {
                $this->app->log('přihlášení');
                $this->app->redirect('/admin');
            }
        }
        $this->app->render('admin/login', ['title' => 'Přihlášení', 'result' => $result, 'email' => input('email')], in_array($result, ['fail', 'blocked'], true) ? 401 : 200);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->app->redirect('/admin/login');
    }

    public function dashboard(): void
    {
        $db = $this->app->db;
        $auth = $this->app->auth;
        $types = array_values(array_filter(array_keys(Content::TYPES), $auth->can(...)));
        $tasks = $recent = $expiring = [];
        if ($types) {
            $in = implode(',', array_fill(0, count($types), '?'));
            // Work waiting for a decision (for publishers), and my own drafts and returned items.
            $publishable = array_values(array_filter($types, $auth->canPublish(...))) ?: [''];
            $pin = implode(',', array_fill(0, count($publishable), '?'));
            $tasks = $db->all(
                "SELECT c.*, u.name FROM content c JOIN users u ON u.id = c.author_id WHERE (c.status = 'review' AND c.type IN ($pin)) "
                . "OR (c.author_id = ? AND c.status IN ('draft', 'rejected') AND c.type IN ($in)) "
                . "ORDER BY FIELD(c.status, 'review', 'rejected', 'draft'), c.updated_at DESC LIMIT 10",
                [...$publishable, $auth->id(), ...$types]
            );
            $recent = $db->all("SELECT * FROM content WHERE author_id = ? AND type IN ($in) ORDER BY updated_at DESC LIMIT 5", [$auth->id(), ...$types]);
        }
        if ($auth->can('notice')) {
            $expiring = $db->all(
                "SELECT id, title, unpublish_at FROM content WHERE type = 'notice' AND status = 'published' AND unpublish_at BETWEEN ? AND ? ORDER BY unpublish_at",
                [now(), date('Y-m-d H:i:s', time() + 7 * 86400)]
            );
        }
        $hits = array_column($db->all('SELECT day, SUM(hits) AS hits FROM views WHERE day > ? GROUP BY day', [date('Y-m-d', time() - 30 * 86400)]), 'hits', 'day');
        $series = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $series[date('j. n.', strtotime($day))] = (int) ($hits[$day] ?? 0);
        }
        $stats = [];
        if ($auth->can('news')) {
            $stats[] = ['Publikované aktuality', $db->value("SELECT COUNT(*) FROM content WHERE type = 'news' AND status = 'published'"), 'news', '/admin/obsah/news?stav=published', ''];
        }
        if ($auth->can('notice')) {
            $stats[] = ['Na úřední desce', $db->value("SELECT COUNT(*) FROM content c WHERE c.type = 'notice' AND " . Content::VISIBLE, [now(), now()]), 'clipboard-text', '/admin/obsah/notice?stav=published', 'ok'];
        }
        if ($auth->can('publish')) {
            $stats[] = ['Čeká na schválení', $db->value("SELECT COUNT(*) FROM content WHERE status = 'review'"), 'clock', null, 'warn'];
        }
        if ($auth->can('reports')) {
            $stats[] = ['Nová hlášení', $db->value("SELECT COUNT(*) FROM reports WHERE status = 'new'"), 'message-report', '/admin/hlaseni?stav=new', 'danger'];
        }
        $this->app->render('admin/dashboard', ['title' => 'Přehled'] + compact('tasks', 'recent', 'expiring', 'series', 'stats'));
    }

    public function list(string $type): void
    {
        $this->app->auth->require($type);
        $this->listing($type, [$type]);
    }

    public function search(): void
    {
        $this->listing(null, array_values(array_filter(array_keys(Content::TYPES), $this->app->auth->can(...))) ?: ['']);
    }

    private function listing(?string $type, array $types): void
    {
        $db = $this->app->db;
        $status = input('stav', $_GET);
        $status = isset(Content::STATUSES[$status]) ? $status : '';
        $query = mb_substr(input('q', $_GET), 0, 100);
        $where = 'c.type IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
        $args = $types;
        if ($query !== '') {
            $where .= ' AND c.title LIKE ?';
            $args[] = '%' . addcslashes($query, '%_\\') . '%';
        }
        $counts = array_column($db->all("SELECT c.status, COUNT(*) AS n FROM content c WHERE $where GROUP BY c.status", $args), 'n', 'status');
        if ($status !== '') {
            $where .= ' AND c.status = ?';
            $args[] = $status;
        }
        $total = (int) ($status === '' ? array_sum($counts) : ($counts[$status] ?? 0));
        $pages = max(1, (int) ceil($total / 25));
        $page = max(1, min($pages, (int) input('strana', $_GET)));
        $this->app->render('admin/list', [
            'title' => $type ? Content::TYPES[$type]['label'] : 'Hledání',
            'items' => $db->all(
                "SELECT c.*, u.name AS author, k.name AS category FROM content c JOIN users u ON u.id = c.author_id LEFT JOIN categories k ON k.id = c.category_id WHERE $where ORDER BY c.updated_at DESC, c.id DESC LIMIT 25 OFFSET ?",
                [...$args, ($page - 1) * 25]
            ),
        ] + compact('type', 'status', 'query', 'counts', 'total', 'page', 'pages'));
    }

    public function create(string $type): void
    {
        $this->app->auth->require($type);
        if ($this->post()) {
            $this->store(null, $type);
        }
        $this->form(['id' => null, 'type' => $type, 'status' => 'draft', 'title' => '', 'perex' => '', 'body' => '', 'meta' => [],
            'publish_at' => null, 'unpublish_at' => null, 'category_id' => null, 'image_id' => null, 'pinned' => 0, 'version' => 1, 'posted_at' => null, 'slug' => '']);
    }

    private function item(string $id): array
    {
        $item = $this->app->content->find((int) $id);
        $this->app->auth->require($item['type']);

        return $item;
    }

    public function edit(string $id): void
    {
        $item = $this->item($id);
        if ($this->post()) {
            if (!$this->app->auth->canEdit($item)) {
                throw new HttpError(403, 'Tuto položku už upravit nemůžete.');
            }
            $this->store((int) $id, $item['type']);
        }
        $this->form($item);
    }

    private function store(?int $id, string $type): never
    {
        $meta = match ($type) {
            'event' => ['start' => (string) parse_local($_POST['start'] ?? ''), 'end' => (string) parse_local($_POST['end'] ?? ''), 'place' => mb_substr(input('place'), 0, 200)],
            'notice' => ['reference' => mb_substr(input('reference'), 0, 80), 'origin' => mb_substr(input('origin'), 0, 200)],
            default => [],
        };
        if ($type === 'event' && ($meta['start'] === '' || ($meta['end'] !== '' && $meta['end'] < $meta['start']))) {
            throw new HttpError(422, 'Vyplňte začátek akce; konec nesmí být před začátkem.');
        }
        $image = (int) input('image_id');
        if ($image && !$this->app->db->value("SELECT 1 FROM media WHERE id = ? AND mime LIKE 'image/%' AND id NOT IN (SELECT photo_id FROM reports WHERE photo_id IS NOT NULL)", [$image])) {
            $image = 0;
        }
        $data = [
            'title' => input('title'), 'perex' => input('perex'), 'body' => (string) ($_POST['body'] ?? ''),
            'category_id' => (int) input('category_id'), 'image_id' => $image, 'pinned' => !empty($_POST['pinned']),
            'publish_at' => parse_local($_POST['publish_at'] ?? ''), 'unpublish_at' => parse_local($_POST['unpublish_at'] ?? ''),
            'meta' => $meta, 'version' => (int) input('version'),
        ];

        $then = input('then');
        $saved = $this->app->db->transaction(function () use ($id, $type, $data, $then) {
            $saved = $this->app->content->save($id, $type, $data, $this->app->auth->id());
            $keep = array_map('intval', (array) ($_POST['attachments'] ?? []));
            $this->app->db->run('DELETE FROM attachments WHERE content_id = ?', [$saved]);
            foreach (array_unique($keep) as $mediaId) {
                $this->app->db->run('INSERT INTO attachments (content_id, media_id) SELECT ?, id FROM media WHERE id = ? AND id NOT IN (SELECT photo_id FROM reports WHERE photo_id IS NOT NULL)', [$saved, $mediaId]);
            }
            $files = $_FILES['files'] ?? ['name' => []];
            foreach ($files['name'] as $i => $name) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $mediaId = $this->app->media->store(array_combine(['name', 'tmp_name', 'error', 'size'], [$name, $files['tmp_name'][$i], $files['error'][$i], $files['size'][$i]]), '', $this->app->auth->id());
                $this->app->db->insert('attachments', ['content_id' => $saved, 'media_id' => $mediaId]);
            }

            // "Publish" and "send for approval" save first, so nothing typed is left behind; both succeed or neither does.
            if (in_array($then, ['review', 'published'], true)) {
                $this->app->content->transition($saved, $then, $this->app->auth);
            }

            return $saved;
        });
        $this->app->log('uložení', "$type #$saved", $data['title']);
        $message = match ($then) {
            'published' => 'Uloženo a publikováno.',
            'review' => 'Uloženo a odesláno ke schválení.',
            default => 'Uloženo.',
        };
        if (in_array($then, ['review', 'published'], true)) {
            $this->app->log('stav: ' . Content::STATUSES[$then], "$type #$saved", $data['title']);
        }
        $this->app->redirect("/admin/polozka/$saved", $message);
    }

    private function form(array $item): void
    {
        $db = $this->app->db;
        $id = $item['id'];
        $locked = $id && $this->app->auth->canEdit($item) ? $this->app->content->lock((int) $id, $this->app->auth->id()) : null;
        $this->app->render('admin/edit', [
            'title' => $id ? $item['title'] : 'Nová položka: ' . Content::TYPES[$item['type']]['label'],
            'item' => $item,
            'navType' => $item['type'],
            'sealed' => Content::isSealed($item),
            'editable' => !$id || $this->app->auth->canEdit($item),
            'lockedBy' => $locked,
            'publisher' => $this->app->auth->canPublish($item['type']),
            'categories' => $db->all('SELECT * FROM categories ORDER BY name'),
            'images' => $db->all("SELECT id, original FROM media WHERE mime LIKE 'image/%' AND id NOT IN (SELECT photo_id FROM reports WHERE photo_id IS NOT NULL) ORDER BY id DESC LIMIT 300"),
            'attachments' => $id ? $this->app->content->attachments((int) $id) : [],
            'revisions' => $id ? $db->all('SELECT r.id, r.version, r.created_at, r.data, u.name FROM revisions r LEFT JOIN users u ON u.id = r.user_id WHERE r.content_id = ? ORDER BY r.id DESC LIMIT 20', [$id]) : [],
            'comments' => $id ? $db->all('SELECT m.*, u.name FROM comments m JOIN users u ON u.id = m.user_id WHERE m.content_id = ? ORDER BY m.id', [$id]) : [],
        ]);
    }

    public function status(string $id): void
    {
        $item = $this->item($id);
        $to = input('to');
        $this->app->content->transition((int) $id, $to, $this->app->auth);
        $note = mb_substr(input('note'), 0, 2000);
        if ($note !== '') {
            $this->app->db->insert('comments', ['content_id' => (int) $id, 'user_id' => $this->app->auth->id(), 'body' => $note, 'created_at' => now()]);
        }
        $this->app->log('stav: ' . (Content::STATUSES[$to] ?? $to), "{$item['type']} #$id", $item['title']);
        $this->app->redirect("/admin/polozka/$id", 'Stav změněn: ' . Content::STATUSES[$to]);
    }

    public function delete(string $id): void
    {
        $item = $this->item($id);
        if (!$this->app->auth->canEdit($item)) {
            throw new HttpError(403, 'Tuto položku nemůžete smazat.');
        }
        $this->app->content->delete((int) $id);
        $this->app->log('smazání', "{$item['type']} #$id", $item['title']);
        $this->app->redirect('/admin/obsah/' . $item['type'], 'Smazáno.');
    }

    public function restore(string $id): void
    {
        $item = $this->item($id);
        if (!$this->app->auth->canEdit($item)) {
            throw new HttpError(403, 'Tuto položku nemůžete upravit.');
        }
        $this->app->content->restore((int) $id, (int) input('revision'), $this->app->auth->id());
        $this->app->log('obnovení verze', "{$item['type']} #$id", $item['title']);
        $this->app->redirect("/admin/polozka/$id", 'Starší verze obnovena.');
    }

    public function comment(string $id): void
    {
        $this->item($id);
        $body = mb_substr(input('body'), 0, 2000);
        if ($body !== '') {
            $this->app->db->insert('comments', ['content_id' => (int) $id, 'user_id' => $this->app->auth->id(), 'body' => $body, 'created_at' => now()]);
        }
        $this->app->redirect("/admin/polozka/$id#komentare");
    }

    public function lock(string $id): void
    {
        $item = $this->item($id);
        header('Content-Type: application/json');
        $holder = $this->app->auth->canEdit($item) ? $this->app->content->lock((int) $id, $this->app->auth->id()) : null;
        echo json_encode(['lockedBy' => $holder]);
    }

    public function preview(string $id): void
    {
        $item = $this->item($id);
        $this->app->render('site/detail', ['title' => 'Náhled: ' . $item['title'], 'item' => $item, 'live' => true, 'preview' => true,
            'attachments' => $this->app->content->attachments((int) $id)]);
    }

    public function media(): void
    {
        $this->app->auth->require('media');
        if ($this->post()) {
            $id = $this->app->media->store($_FILES['file'] ?? [], input('alt'), $this->app->auth->id());
            $this->app->log('nahrání souboru', "#$id");
            $this->app->redirect('/admin/media', 'Soubor nahrán.');
        }
        $this->app->render('admin/media', ['title' => 'Soubory', 'items' => $this->app->db->all(
            'SELECT * FROM media WHERE id NOT IN (SELECT photo_id FROM reports WHERE photo_id IS NOT NULL) ORDER BY id DESC LIMIT 200'
        )]);
    }

    /** Image upload from the text editor. */
    public function upload(): void
    {
        $this->app->auth->require('media');
        header('Content-Type: application/json');
        $id = $this->app->media->store($_FILES['file'] ?? [], input('alt'), $this->app->auth->id(), true);
        echo json_encode(['id' => $id, 'url' => $this->app->url("/soubor/$id")]);
    }

    public function updateMedia(string $id): void
    {
        $this->app->auth->require('media');
        $this->app->db->run('UPDATE media SET alt = ? WHERE id = ? AND id NOT IN (SELECT photo_id FROM reports WHERE photo_id IS NOT NULL)', [mb_substr(input('alt'), 0, 300), (int) $id]);
        $this->app->log('popis souboru', "#$id");
        $this->app->redirect('/admin/media', 'Popis uložen.');
    }

    public function deleteMedia(string $id): void
    {
        $this->app->auth->require('edit.any');
        $db = $this->app->db;
        $media = $db->one('SELECT * FROM media WHERE id = ?', [(int) $id]) ?? throw new HttpError(404, 'Soubor neexistuje.');
        // The id must not be followed by another digit (soubor/1 is not soubor/12).
        $reference = 'soubor/' . $media['id'] . '([^0-9]|$)';
        $used = $db->value('SELECT 1 FROM attachments WHERE media_id = ?', [$media['id']])
            || $db->value('SELECT 1 FROM content WHERE image_id = ? OR body REGEXP ?', [$media['id'], $reference])
            || $db->value('SELECT 1 FROM revisions WHERE CAST(data AS CHAR) REGEXP ?', [$reference])
            || $db->value('SELECT 1 FROM reports WHERE photo_id = ?', [$media['id']]);
        if ($used) {
            throw new HttpError(422, 'Soubor je někde použit, nelze ho smazat.');
        }
        $db->run('DELETE FROM media WHERE id = ?', [$media['id']]);
        @unlink($this->app->media->path($media));
        $this->app->log('smazání souboru', "#$id", $media['original']);
        $this->app->redirect('/admin/media', 'Soubor smazán.');
    }

    public function categories(): void
    {
        $this->app->auth->require('categories');
        if ($this->post()) {
            if ($delete = (int) input('delete')) {
                $this->app->db->run('UPDATE content SET category_id = NULL WHERE category_id = ?', [$delete]);
                $this->app->db->run('DELETE FROM categories WHERE id = ?', [$delete]);
            } elseif ($name = mb_substr(input('name'), 0, 100)) {
                $this->app->db->run('INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)', [$name, slugify($name)]);
            }
            $this->app->log('rubriky');
            $this->app->redirect('/admin/kategorie', 'Uloženo.');
        }
        $this->app->render('admin/categories', ['title' => 'Rubriky', 'items' => $this->app->db->all(
            'SELECT k.*, (SELECT COUNT(*) FROM content c WHERE c.category_id = k.id) AS used FROM categories k ORDER BY k.name'
        )]);
    }

    public function menu(): void
    {
        $this->app->auth->require('menu');
        $db = $this->app->db;
        if ($this->post()) {
            if ($delete = (int) input('delete')) {
                $db->run('DELETE FROM menu WHERE id = ?', [$delete]);
            } elseif (isset($_POST['order'])) {
                foreach (array_values(array_filter(explode(',', input('order')))) as $position => $id) {
                    $db->update('menu', (int) $id, ['position' => $position]);
                }
            } else {
                $label = mb_substr(input('label'), 0, 80);
                $url = mb_substr(input('url'), 0, 300);
                if ($label === '' || !preg_match('~^(/(?!/)|https?://)~', $url)) {
                    throw new HttpError(422, 'Zadejte název a adresu začínající / nebo https://');
                }
                $db->insert('menu', ['label' => $label, 'url' => $url, 'position' => (int) $db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM menu')]);
            }
            $this->app->log('úprava menu');
            $this->app->redirect('/admin/menu', isset($_POST['order']) ? '' : 'Uloženo.');
        }
        $this->app->render('admin/menu', [
            'title' => 'Menu webu',
            'items' => $db->all('SELECT * FROM menu ORDER BY position, id'),
            'pages' => $db->all("SELECT title, slug FROM content WHERE type = 'page' AND status = 'published' ORDER BY title"),
        ]);
    }

    public function alerts(): void
    {
        $this->app->auth->require('alerts');
        if ($this->post()) {
            if ($delete = (int) input('delete')) {
                $this->app->db->run('DELETE FROM alerts WHERE id = ?', [$delete]);
            } else {
                $message = mb_substr(input('message'), 0, 500);
                $level = in_array(input('level'), ['info', 'warning', 'danger'], true) ? input('level') : 'info';
                if ($message === '') {
                    throw new HttpError(422, 'Vyplňte text upozornění.');
                }
                $this->app->db->insert('alerts', ['message' => $message, 'level' => $level, 'starts_at' => parse_local($_POST['starts_at'] ?? ''), 'ends_at' => parse_local($_POST['ends_at'] ?? '')]);
            }
            $this->app->log('upozornění', '', input('message'));
            $this->app->redirect('/admin/upozorneni', 'Uloženo.');
        }
        $this->app->render('admin/alerts', ['title' => 'Krizová upozornění', 'items' => $this->app->db->all('SELECT * FROM alerts ORDER BY id DESC LIMIT 50')]);
    }

    public function reports(): void
    {
        $this->app->auth->require('reports');
        if ($this->post()) {
            $status = input('status');
            if (!isset(Site::REPORT_STATUSES[$status])) {
                throw new HttpError(422, 'Neplatný stav.');
            }
            $id = (int) input('id');
            $this->app->db->update('reports', $id, ['status' => $status, 'response' => mb_substr(input('response'), 0, 2000), 'updated_at' => now()]);
            $this->app->log('hlášení: ' . Site::REPORT_STATUSES[$status], "#$id");
            $this->app->redirect('/admin/hlaseni', 'Uloženo.');
        }
        $db = $this->app->db;
        $status = input('stav', $_GET);
        $status = isset(Site::REPORT_STATUSES[$status]) ? $status : '';
        $this->app->render('admin/reports', [
            'title' => 'Hlášení závad',
            'status' => $status,
            'counts' => array_column($db->all('SELECT status, COUNT(*) AS n FROM reports GROUP BY status'), 'n', 'status'),
            'items' => $db->all(
                "SELECT * FROM reports WHERE ? IN ('', status) ORDER BY FIELD(status, 'new', 'progress', 'done', 'declined'), id DESC LIMIT 200",
                [$status]
            ),
        ]);
    }

    public function users(): void
    {
        $this->app->auth->require('users');
        $db = $this->app->db;
        if ($this->post()) {
            $id = (int) input('id');
            $role = input('role');
            if (!isset(Auth::ROLES[$role])) {
                throw new HttpError(422, 'Neplatná role.');
            }
            $password = (string) ($_POST['password'] ?? '');
            if (($password !== '' || !$id) && mb_strlen($password) < 12) {
                throw new HttpError(422, 'Heslo musí mít alespoň 12 znaků.');
            }
            if ($id) {
                $user = $db->one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpError(404, 'Účet neexistuje.');
                $active = (int) !empty($_POST['active']);
                if ($id === $this->app->auth->id() && ($role !== 'admin' || !$active)) {
                    throw new HttpError(422, 'Sami sobě nemůžete odebrat správcovská práva.');
                }
                $data = ['role' => $role, 'active' => $active];
                if ($password !== '') {
                    $data += ['password' => password_hash($password, PASSWORD_DEFAULT), 'session_version' => $user['session_version'] + 1];
                }
                if (!empty($_POST['reset_totp'])) {
                    $data['totp_secret'] = null;
                }
                $db->update('users', $id, $data);
                if ($id === $this->app->auth->id() && $password !== '') {
                    $_SESSION['sv'] = $data['session_version'];
                }
            } else {
                $email = input('email');
                $name = mb_substr(input('name'), 0, 120);
                if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $db->value('SELECT 1 FROM users WHERE email = ?', [$email])) {
                    throw new HttpError(422, 'Zadejte jméno a dosud nepoužitý e-mail.');
                }
                $id = $db->insert('users', ['email' => $email, 'name' => $name, 'role' => $role, 'password' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => now()]);
            }
            $this->app->log('správa účtu', "#$id", $role);
            $this->app->redirect('/admin/uzivatele', 'Uloženo.');
        }
        $this->app->render('admin/users', ['title' => 'Uživatelé', 'items' => $db->all('SELECT * FROM users ORDER BY name')]);
    }

    public function account(): void
    {
        $user = $this->app->auth->user();
        if ($this->post()) {
            if (!password_verify((string) ($_POST['current'] ?? ''), $user['password'])) {
                throw new HttpError(422, 'Současné heslo nesouhlasí.');
            }
            $data = [];
            $action = input('action');
            if ($action === 'password') {
                $password = (string) ($_POST['password'] ?? '');
                if (mb_strlen($password) < 12) {
                    throw new HttpError(422, 'Heslo musí mít alespoň 12 znaků.');
                }
                $data = ['password' => password_hash($password, PASSWORD_DEFAULT), 'session_version' => $user['session_version'] + 1];
            } elseif ($action === 'totp_on') {
                $secret = $_SESSION['totp_new'] ?? '';
                $step = $secret ? Totp::verify($secret, input('code')) : null;
                if ($step === null) {
                    throw new HttpError(422, 'Kód nesouhlasí, zkuste to znovu.');
                }
                $data = ['totp_secret' => $secret, 'totp_last' => $step];
                unset($_SESSION['totp_new']);
            } elseif ($action === 'totp_off') {
                $data = ['totp_secret' => null];
            }
            if ($data) {
                $this->app->db->update('users', (int) $user['id'], $data);
                $_SESSION['sv'] = $data['session_version'] ?? $_SESSION['sv'];
                $this->app->log('změna zabezpečení účtu');
            }
            $this->app->redirect('/admin/ucet', 'Uloženo.');
        }
        $secret = $user['totp_secret'] ? '' : ($_SESSION['totp_new'] ??= Totp::secret());
        $this->app->render('admin/account', ['title' => 'Můj účet', 'user' => $user, 'secret' => $secret]);
    }

    public function audit(): void
    {
        $this->app->auth->require('audit');
        $this->app->render('admin/audit', ['title' => 'Protokol', 'items' => $this->app->db->all(
            'SELECT a.*, u.name FROM audit a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300'
        )]);
    }
}
