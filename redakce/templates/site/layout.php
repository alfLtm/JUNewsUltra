<?php
/** @var Redakce\App $app */
$menu = $app->db->all('SELECT * FROM menu ORDER BY position, id');
$alerts = $app->db->all('SELECT * FROM alerts WHERE active = 1 AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?) ORDER BY id DESC', [now(), now()]);
$link = static fn (string $u) => str_starts_with($u, '/') ? $app->url($u) : $u;
?><!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($app->siteName) ?></title>
    <?php if (!empty($description)) { ?><meta name="description" content="<?= e($description) ?>"><?php } ?>
    <link rel="stylesheet" href="<?= e($app->url('/assets/css/site.css')) ?>">
    <link rel="alternate" type="application/rss+xml" title="Aktuality" href="<?= e($app->url('/rss.xml')) ?>">
</head>
<body>
<a class="skip" href="#obsah">Přeskočit na obsah</a>
<?php foreach ($alerts as $alert) { ?>
    <div class="alert alert-<?= e($alert['level']) ?>" role="alert"><div class="wrap"><?= e($alert['message']) ?></div></div>
<?php } ?>
<header class="top">
    <div class="wrap">
        <a class="brand" href="<?= e($app->url('/')) ?>"><?= e($app->siteName) ?></a>
        <form action="<?= e($app->url('/hledat')) ?>" role="search">
            <input type="search" name="q" aria-label="Hledat na webu" placeholder="Hledat…">
            <button>Hledat</button>
        </form>
    </div>
    <nav aria-label="Hlavní menu"><ul class="wrap">
        <?php foreach ($menu as $entry) { ?><li><a href="<?= e($link($entry['url'])) ?>"><?= e($entry['label']) ?></a></li><?php } ?>
    </ul></nav>
</header>
<main id="obsah" class="wrap">
    <?= $body ?>
</main>
<footer><div class="wrap">
    <a href="<?= e($app->url('/stranka/prohlaseni-o-pristupnosti')) ?>">Prohlášení o přístupnosti</a>
    <a href="<?= e($app->url('/rss.xml')) ?>">RSS</a>
    <a href="<?= e($app->url('/admin')) ?>">Pro redakci</a>
</div></footer>
</body>
</html>
