<?php
declare(strict_types=1);

namespace Redakce;

final class App
{
    public readonly Db $db;
    public readonly Auth $auth;
    public readonly Content $content;
    public readonly Media $media;
    public readonly string $base;
    public readonly string $siteName;

    public function __construct(array $config)
    {
        date_default_timezone_set($config['timezone']);
        $uploads = $config['storage'] . '/uploads';
        if (!is_dir($uploads)) {
            mkdir($uploads, 0750, true);
        }
        $this->siteName = $config['site_name'] ?? 'Město';
        $this->db = new Db($config['db_dsn'], $config['db_user'], $config['db_password']);
        $this->base = PHP_SAPI === 'cli' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $this->auth = new Auth($this->db);
        $this->content = new Content($this->db);
        $this->media = new Media($this->db, $uploads);
    }

    public static function config(): array
    {
        $root = dirname(__DIR__);

        return require is_file("$root/config.php") ? "$root/config.php" : "$root/config.sample.php";
    }

    public function url(string $path = '/'): string
    {
        return $this->base . $path;
    }

    public function log(string $action, string $subject = '', string $detail = ''): void
    {
        $this->db->insert('audit', [
            'user_id' => $this->auth->id() ?: null, 'action' => $action,
            'subject' => mb_substr($subject, 0, 190), 'detail' => mb_substr($detail, 0, 500), 'created_at' => now(),
        ]);
    }

    public function render(string $template, array $vars = [], int $status = 200): void
    {
        http_response_code($status);
        $app = $this;
        extract($vars);
        ob_start();
        require __DIR__ . "/../templates/$template.php";
        $body = ob_get_clean();
        require __DIR__ . '/../templates/' . (str_starts_with($template, 'admin/') ? 'admin' : 'site') . '/layout.php';
    }

    public function redirect(string $path, string $flash = ''): never
    {
        if ($flash !== '') {
            $_SESSION['flash'] = $flash;
        }
        // The admin script submits forms itself, so that a validation error never throws away what was typed.
        if (self::wantsJson()) {
            header('Content-Type: application/json');
            echo json_encode(['redirect' => $this->url($path)]);
            exit;
        }
        header('Location: ' . $this->url($path), true, 303);
        exit;
    }

    public static function wantsJson(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    public function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . $this->csrf() . '">';
    }
}
