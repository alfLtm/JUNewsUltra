<?php
/** @var Redakce\App $app */
$auth = $app->auth;
$me = $auth->user();
$path = '/' . trim((string) substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen($app->base)), '/');
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$groups = [];
if ($me) {
    $pending = array_column($app->db->all("SELECT type, COUNT(*) AS n FROM content WHERE status = 'review' GROUP BY type"), 'n', 'type');
    $content = [];
    $icons = ['news' => 'news', 'page' => 'file-text', 'event' => 'calendar-event', 'notice' => 'clipboard-text'];
    foreach (Redakce\Content::TYPES as $key => $info) {
        $content[] = ["/admin/obsah/$key", $info['label'], $icons[$key], $auth->can($key), $auth->canPublish($key) ? (int) ($pending[$key] ?? 0) : 0];
    }
    $content[] = ['/admin/media', 'Soubory', 'photo', $auth->can('media'), 0];
    $groups = [
        '' => [['/admin', 'Přehled', 'layout-dashboard', true, 0]],
        'Obsah' => $content,
        'Komunikace' => [
            ['/admin/hlaseni', 'Hlášení závad', 'message-report', $auth->can('reports'), $auth->can('reports') ? (int) $app->db->value("SELECT COUNT(*) FROM reports WHERE status = 'new'") : 0],
            ['/admin/upozorneni', 'Upozornění', 'alert-triangle', $auth->can('alerts'), 0],
        ],
        'Správa' => [
            ['/admin/kategorie', 'Rubriky', 'tags', $auth->can('categories'), 0],
            ['/admin/menu', 'Menu webu', 'menu-2', $auth->can('menu'), 0],
            ['/admin/uzivatele', 'Uživatelé', 'users', $auth->can('users'), 0],
            ['/admin/protokol', 'Protokol', 'history', $auth->can('audit'), 0],
        ],
    ];
}
?><!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> | Redakce</title>
    <script src="<?= e($app->url('/assets/js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e($app->url('/assets/css/admin.css')) ?>">
    <script src="<?= e($app->url('/assets/vendor/admin.js')) ?>" defer></script>
</head>
<body data-base="<?= e($app->base) ?>" data-csrf="<?= e($app->csrf()) ?>">
<template id="icon-check"><?= icon('circle-check') ?></template>
<template id="icon-error"><?= icon('alert-circle') ?></template>
<?php if (!$me) { ?>
<main class="login"><?= $body ?></main>
<?php } else { ?>
<div class="shell">
    <aside class="side" id="side">
        <a class="logo" href="<?= e($app->url('/admin')) ?>"><i><?= e(initials($app->siteName)) ?></i> <?= e($app->siteName) ?></a>
        <nav aria-label="Administrace">
            <?php foreach ($groups as $heading => $links) {
                $links = array_filter($links, static fn ($l) => $l[3]);
                if (!$links) { continue; }
                if ($heading) { ?><h2><?= e($heading) ?></h2><?php }
                foreach ($links as [$href, $label, $iconName, , $count]) {
                    $current = $href === '/admin' ? $path === '/admin' : str_starts_with($path . '/', $href . '/'); ?>
                    <a href="<?= e($app->url($href)) ?>" <?= $current || ($href === '/admin/obsah/' . ($navType ?? '-')) ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?> <?= e($label) ?><?php if ($count) { ?><span class="count"><?= $count ?></span><?php } ?></a>
                <?php }
            } ?>
        </nav>
    </aside>
    <button class="scrim" data-nav-toggle aria-label="Zavřít menu"></button>
    <div class="grow">
        <header class="top">
            <button class="btn btn-ghost btn-icon menu-toggle" data-nav-toggle aria-label="Menu" aria-controls="side"><?= icon('menu-2') ?></button>
            <form class="search" action="<?= e($app->url('/admin/hledat')) ?>" role="search">
                <?= icon('search') ?><input type="search" name="q" data-global-search placeholder="Hledat v obsahu…" aria-label="Hledat v obsahu" value="<?= e($path === '/admin/hledat' ? input('q', $_GET) : '') ?>"><kbd>/</kbd>
            </form>
            <span class="spacer"></span>
            <?php $creatable = array_filter(array_keys(Redakce\Content::TYPES), static fn ($t) => $auth->can($t)); ?>
            <?php if ($creatable) { ?>
                <details class="dropdown"><summary class="btn btn-primary" aria-label="Vytvořit"><?= icon('plus') ?><span class="hide-s">Vytvořit</span></summary>
                    <div class="pop"><?php foreach ($creatable as $t) { ?><a href="<?= e($app->url("/admin/obsah/$t/novy")) ?>"><?= icon(['news' => 'news', 'page' => 'file-text', 'event' => 'calendar-event', 'notice' => 'clipboard-text'][$t]) ?> <?= ['news' => 'Aktualitu', 'page' => 'Stránku', 'event' => 'Akci', 'notice' => 'Vyvěšení na desku'][$t] ?></a><?php } ?></div>
                </details>
            <?php } ?>
            <a class="btn btn-ghost btn-icon hide-s" href="<?= e($app->url('/')) ?>" target="_blank" rel="noopener" title="Zobrazit web" aria-label="Zobrazit web"><?= icon('external-link') ?></a>
            <button class="btn btn-ghost btn-icon" data-theme-toggle title="Světlý / tmavý režim" aria-label="Přepnout světlý a tmavý režim"><?= icon('moon') ?></button>
            <details class="dropdown"><summary aria-label="Můj účet"><span class="avatar"><?= e(initials($me['name'])) ?></span></summary>
                <div class="pop">
                    <div style="padding:8px 10px"><strong><?= e($me['name']) ?></strong><br><span class="muted small"><?= e(Redakce\Auth::ROLES[$me['role']]) ?></span></div><hr>
                    <a href="<?= e($app->url('/admin/ucet')) ?>"><?= icon('shield-check') ?> Můj účet a zabezpečení</a>
                    <form method="post" action="<?= e($app->url('/admin/logout')) ?>" data-native><?= $app->csrfField() ?><button><?= icon('logout') ?> Odhlásit</button></form>
                </div>
            </details>
        </header>
        <main class="page"><?= $body ?></main>
    </div>
</div>
<?php } ?>
<div class="toasts" aria-live="polite"><?php if ($flash) { ?><div class="toast"><?= icon('circle-check') ?><span><?= e($flash) ?></span></div><?php } ?></div>
<dialog data-confirm-dialog>
    <div class="card-body"><h2 data-confirm-title>Potvrzení</h2><p class="muted" data-confirm-text style="margin-top:8px"></p></div>
    <form method="dialog" class="dialog-foot"><button class="btn" value="no">Zrušit</button><button class="btn btn-primary" value="yes" data-confirm-yes>Potvrdit</button></form>
</dialog>
</body>
</html>
