<?php
// Zkopírujte jako config.php a doplňte údaje. Proměnné prostředí mají přednost.
return [
    'db_dsn'      => getenv('REDAKCE_DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=redakce;charset=utf8mb4',
    'db_user'     => getenv('REDAKCE_DB_USER') ?: 'redakce',
    'db_password' => getenv('REDAKCE_DB_PASSWORD') ?: '',
    'storage'     => getenv('REDAKCE_STORAGE') ?: __DIR__ . '/storage',
    'timezone'    => 'Europe/Prague',
    'site_name'   => getenv('REDAKCE_SITE_NAME') ?: 'Město',
];
