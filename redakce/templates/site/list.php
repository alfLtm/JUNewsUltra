<h1><?= e($title) ?></h1>
<?php if (!empty($categories)) { ?>
    <p class="chips">
        <a href="<?= e($app->url('/aktuality')) ?>">Vše</a>
        <?php foreach ($categories as $k) { ?><a href="<?= e($app->url('/aktuality?rubrika=' . $k['slug'])) ?>"><?= e($k['name']) ?></a><?php } ?>
    </p>
<?php } ?>
<?php if ($type === 'event') { ?><p><a href="<?= e($app->url('/akce.ics')) ?>">Přidat do kalendáře (iCal)</a></p><?php } ?>
<div class="cards"><?php foreach ($items as $item) { require __DIR__ . '/_card.php'; } ?></div>
<?php if (!$items) { ?><p>Nic k zobrazení.</p><?php } ?>
<?php if ($type === 'news') { $suffix = $category ? '&rubrika=' . $category['slug'] : ''; ?>
    <nav class="pager" aria-label="Stránkování">
        <?php if ($page > 1) { ?><a href="<?= e($app->url('/aktuality?strana=' . ($page - 1) . $suffix)) ?>">← Novější</a><?php } ?>
        <?php if ($more) { ?><a href="<?= e($app->url('/aktuality?strana=' . ($page + 1) . $suffix)) ?>">Starší →</a><?php } ?>
    </nav>
<?php } ?>
