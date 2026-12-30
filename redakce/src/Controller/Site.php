<?php
declare(strict_types=1);

namespace Redakce\Controller;

use Redakce\App;
use Redakce\Content;
use Redakce\HttpError;
use Redakce\Throttle;

final class Site
{
    public const REPORT_CATEGORIES = ['Komunikace a chodníky', 'Veřejné osvětlení', 'Odpady a čistota', 'Zeleň', 'Mobiliář a hřiště', 'Jiné'];

    public const REPORT_STATUSES = ['new' => 'Přijato', 'progress' => 'Řeší se', 'done' => 'Vyřešeno', 'declined' => 'Zamítnuto'];

    private const PER_PAGE = 10;

    public function __construct(private readonly App $app)
    {
    }

    private function visible(string $type, string $order, int $limit, int $offset = 0, string $extra = '', array $args = []): array
    {
        return $this->app->db->all(
            'SELECT c.*, k.name AS category FROM content c LEFT JOIN categories k ON k.id = c.category_id WHERE c.type = ? AND '
            . Content::VISIBLE . " $extra ORDER BY $order LIMIT ? OFFSET ?",
            [$type, now(), now(), ...$args, $limit, $offset]
        );
    }

    private function upcoming(int $limit): array
    {
        return $this->visible(
            'event',
            "JSON_UNQUOTE(JSON_EXTRACT(c.meta, '$.start'))",
            $limit,
            0,
            "AND COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(c.meta, '$.end')), ''), JSON_UNQUOTE(JSON_EXTRACT(c.meta, '$.start'))) >= ?",
            [date('Y-m-d 00:00:00')]
        );
    }

    public function home(): void
    {
        $this->app->render('site/home', [
            'title' => 'Úvod',
            'news' => $this->visible('news', 'c.pinned DESC, c.publish_at DESC', 6),
            'events' => $this->upcoming(4),
            'notices' => $this->visible('notice', 'c.publish_at DESC', 5),
        ]);
    }

    public function news(): void
    {
        $category = $this->app->db->one('SELECT * FROM categories WHERE slug = ?', [input('rubrika', $_GET)]);
        $page = max(1, min(10000, (int) input('strana', $_GET)));
        $items = $this->visible(
            'news',
            'c.pinned DESC, c.publish_at DESC',
            self::PER_PAGE + 1,
            ($page - 1) * self::PER_PAGE,
            $category ? 'AND c.category_id = ?' : '',
            $category ? [$category['id']] : []
        );
        $this->app->render('site/list', [
            'title' => $category ? $category['name'] : 'Aktuality',
            'items' => array_slice($items, 0, self::PER_PAGE),
            'type' => 'news',
            'page' => $page,
            'more' => count($items) > self::PER_PAGE,
            'category' => $category,
            'categories' => $this->app->db->all('SELECT * FROM categories ORDER BY name'),
        ]);
    }

    public function events(): void
    {
        $this->app->render('site/list', ['title' => 'Kalendář akcí', 'items' => $this->upcoming(100), 'type' => 'event']);
    }

    public function board(): void
    {
        $archive = isset($_GET['archiv']);
        $where = $archive
            ? 'c.posted_at IS NOT NULL AND c.posted_at <= ? AND c.unpublish_at <= ?'
            : Content::VISIBLE;
        $this->app->render('site/board', [
            'title' => $archive ? 'Úřední deska – archiv' : 'Úřední deska',
            'archive' => $archive,
            'items' => $this->app->db->all(
                "SELECT c.*, k.name AS category FROM content c LEFT JOIN categories k ON k.id = c.category_id WHERE c.type = 'notice' AND $where ORDER BY c.publish_at DESC LIMIT 500",
                [now(), now()]
            ),
        ]);
    }

    public function detail(string $type, string $slug): void
    {
        $item = $this->app->db->one('SELECT * FROM content WHERE type = ? AND slug = ?', [$type, $slug]);
        $time = now();
        $live = $item && $item['status'] === 'published' && $item['publish_at'] <= $time && (!$item['unpublish_at'] || $item['unpublish_at'] > $time);
        $archived = $item && $type === 'notice' && $item['posted_at'] && $item['posted_at'] <= $time;
        if (!$live && !$archived) {
            throw new HttpError(404, 'Stránka neexistuje nebo už není zveřejněna.');
        }
        $item['meta'] = json_decode($item['meta'], true) ?: [];
        $this->app->db->run('INSERT INTO views (day, content_id, hits) VALUES (CURDATE(), ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', [$item['id']]);
        $this->app->render('site/detail', [
            'title' => $item['title'], 'description' => $item['perex'], 'item' => $item, 'live' => $live,
            'attachments' => $this->app->content->attachments((int) $item['id']),
        ]);
    }

    public function search(): void
    {
        $query = mb_substr(input('q', $_GET), 0, 100);
        $this->app->render('site/search', ['title' => 'Hledání', 'query' => $query, 'items' => $query === '' ? [] : $this->app->content->search($query)]);
    }

    public function report(): void
    {
        $error = '';
        $code = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ip = 'report:' . ($_SERVER['REMOTE_ADDR'] ?? '');
            $category = input('category');
            $place = mb_substr(input('place'), 0, 200);
            $description = mb_substr(input('description'), 0, 3000);
            $email = input('email');
            try {
                if (input('website') !== '') {
                    throw new HttpError(422, 'Hlášení nebylo přijato.');
                }
                if (Throttle::count($this->app->db, $ip, 3600) >= 5) {
                    throw new HttpError(429, 'Příliš mnoho hlášení z jedné adresy. Zkuste to později.');
                }
                if (!in_array($category, self::REPORT_CATEGORIES, true) || $place === '' || $description === '') {
                    throw new HttpError(422, 'Vyplňte kategorii, místo a popis.');
                }
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                    throw new HttpError(422, 'E-mail nemá správný tvar.');
                }
                $photo = null;
                if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $photo = $this->app->media->store($_FILES['photo'], '', null, true);
                }
                $code = strtoupper(bin2hex(random_bytes(5)));
                $this->app->db->insert('reports', [
                    'code' => $code, 'category' => $category, 'place' => $place, 'description' => $description,
                    'email' => $email, 'photo_id' => $photo, 'response' => '', 'created_at' => now(), 'updated_at' => now(),
                ]);
                Throttle::hit($this->app->db, $ip);
            } catch (HttpError $e) {
                $error = $e->getMessage();
                http_response_code($e->getCode());
            }
        }
        $lookup = strtoupper(input('kod', $_GET));
        $this->app->render('site/report', [
            'title' => 'Hlášení závad', 'error' => $error, 'code' => $code, 'lookup' => $lookup,
            'found' => $lookup === '' ? null : $this->app->db->one('SELECT category, place, status, response, created_at, updated_at FROM reports WHERE code = ?', [$lookup]),
        ], $error ? http_response_code() : 200);
    }

    public function file(int $id): void
    {
        $media = $this->app->db->one('SELECT * FROM media WHERE id = ?', [$id]) ?? throw new HttpError(404, 'Soubor neexistuje.');
        $isReport = (bool) $this->app->db->value('SELECT 1 FROM reports WHERE photo_id = ?', [$id]);
        $allowed = $isReport ? $this->app->auth->can('reports') : ($this->app->auth->user() !== null || $this->isPublicFile($id));
        $path = $this->app->media->path($media);
        if (!$allowed || !is_file($path)) {
            throw new HttpError(404, 'Soubor neexistuje.');
        }
        $inline = str_starts_with($media['mime'], 'image/') || $media['mime'] === 'application/pdf';
        header('Content-Type: ' . $media['mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($media['original']));
        header('Cache-Control: private, max-age=300');
        readfile($path);
    }

    /** A file is public only while something public refers to it. */
    private function isPublicFile(int $id): bool
    {
        return (bool) $this->app->db->value(
            'SELECT 1 FROM content c WHERE ((c.status = \'published\' AND c.publish_at <= ? AND (c.unpublish_at IS NULL OR c.unpublish_at > ?)) '
            . "OR (c.type = 'notice' AND c.posted_at <= ?)) AND (c.image_id = ? OR c.body LIKE ? "
            . 'OR EXISTS (SELECT 1 FROM attachments a WHERE a.content_id = c.id AND a.media_id = ?)) LIMIT 1',
            [now(), now(), now(), $id, '%/soubor/' . $id . '"%', $id]
        );
    }

    private function absolute(string $path): string
    {
        $scheme = empty($_SERVER['HTTPS']) ? 'http' : 'https';
        $host = preg_replace('/[^a-zA-Z0-9.:\[\]-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');

        return "$scheme://$host" . $this->app->url($path);
    }

    public function rss(): void
    {
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>', e($this->app->siteName . ' – aktuality'), '</title><link>', e($this->absolute('/')), '</link><description>Aktuality</description><language>cs</language>';
        foreach ($this->visible('news', 'c.publish_at DESC', 30) as $item) {
            $link = e($this->absolute('/aktuality/' . $item['slug']));
            echo '<item><title>', e($item['title']), '</title><link>', $link, '</link><guid>', $link, '</guid><pubDate>', date(DATE_RSS, strtotime($item['publish_at'])), '</pubDate><description>', e($item['perex']), '</description></item>';
        }
        echo '</channel></rss>';
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $items = $this->app->db->all('SELECT c.type, c.slug, c.updated_at FROM content c WHERE ' . Content::VISIBLE . ' LIMIT 50000', [now(), now()]);
        foreach ($items as $item) {
            echo '<url><loc>', e($this->absolute('/' . Content::TYPES[$item['type']]['path'] . '/' . $item['slug'])), '</loc><lastmod>', substr($item['updated_at'], 0, 10), '</lastmod></url>';
        }
        echo '</urlset>';
    }

    public function calendar(): void
    {
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="akce.ics"');
        $text = static fn (string $v) => str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $v);
        $time = static fn (string $v) => gmdate('Ymd\THis\Z', strtotime($v));
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//redakce//cs'];
        foreach ($this->upcoming(200) as $item) {
            $meta = json_decode($item['meta'], true);
            array_push($lines, 'BEGIN:VEVENT', 'UID:akce-' . $item['id'] . '@redakce', 'DTSTAMP:' . $time($item['updated_at']), 'DTSTART:' . $time($meta['start']));
            if (!empty($meta['end'])) {
                $lines[] = 'DTEND:' . $time($meta['end']);
            }
            array_push($lines, 'SUMMARY:' . $text($item['title']), 'LOCATION:' . $text($meta['place'] ?? ''), 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';
        // RFC 5545 limits lines to 75 octets; continuation lines start with a space.
        foreach ($lines as $line) {
            $first = true;
            while ($line !== '') {
                $part = mb_strcut($line, 0, $first ? 75 : 74);
                echo $first ? '' : ' ', $part, "\r\n";
                $line = substr($line, strlen($part));
                $first = false;
            }
        }
    }
}
