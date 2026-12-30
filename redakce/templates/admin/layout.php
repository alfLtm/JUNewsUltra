<?php
/** @var Redakce\App $app */
$auth = $app->auth;
$nav = [['/admin', 'Přehled', true]];
foreach (Redakce\Content::TYPES as $key => $info) {
    $nav[] = ["/admin/obsah/$key", $info['label'], $auth->can($key)];
}
array_push($nav,
    ['/admin/media', 'Soubory', $auth->can('media')], ['/admin/hlaseni', 'Hlášení závad', $auth->can('reports')],
    ['/admin/upozorneni', 'Upozornění', $auth->can('alerts')], ['/admin/kategorie', 'Rubriky', $auth->can('categories')],
    ['/admin/menu', 'Menu webu', $auth->can('menu')], ['/admin/uzivatele', 'Uživatelé', $auth->can('users')],
    ['/admin/protokol', 'Protokol', $auth->can('audit')], ['/admin/ucet', 'Můj účet', true]
);
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?><!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> | Redakce</title>
    <link rel="stylesheet" href="<?= e($app->url('/assets/vendor/tabler.min.css')) ?>">
    <link rel="stylesheet" href="<?= e($app->url('/assets/css/admin.css')) ?>">
    <script src="<?= e($app->url('/assets/vendor/admin.js')) ?>" defer></script>
</head>
<body data-base="<?= e($app->base) ?>" data-csrf="<?= e($app->csrf()) ?>">
<?php if ($auth->user()) { ?>
<div class="shell">
    <aside class="side">
        <a class="h2" href="<?= e($app->url('/')) ?>">Redakce města</a>
        <nav><?php foreach ($nav as [$href, $label, $show]) { if ($show) { ?><a href="<?= e($app->url($href)) ?>"><?= e($label) ?></a><?php } } ?></nav>
        <div class="text-secondary small"><?= e($auth->user()['name']) ?> · <?= e(Redakce\Auth::ROLES[$auth->user()['role']]) ?></div>
        <form method="post" action="<?= e($app->url('/admin/logout')) ?>"><?= $app->csrfField() ?><button class="btn btn-sm">Odhlásit</button></form>
    </aside>
    <main class="content">
        <h1><?= e($title) ?></h1>
        <?php if ($flash) { ?><div class="alert alert-success" role="status"><?= e($flash) ?></div><?php } ?>
        <?= $body ?>
    </main>
</div>
<?php } else { ?>
<main class="container-tight py-5"><?= $body ?></main>
<?php } ?>
</body>
</html>
