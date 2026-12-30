<?php
// Jen pro vývojový server: php -S localhost:8000 -t public bin/router.php
$file = realpath(__DIR__ . '/../public' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($file && is_file($file) && !str_ends_with($file, '.php') && !str_contains($file, '/.')) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../public/index.php';
