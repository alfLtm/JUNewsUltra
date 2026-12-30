<h1 class="sr-only">Úvodní stránka</h1>
<div class="columns">
    <section>
        <h2>Aktuality</h2>
        <div class="cards">
            <?php foreach ($news as $item) { $type = 'news'; require __DIR__ . '/_card.php'; } ?>
        </div>
        <?php if (!$news) { ?><p>Zatím žádné aktuality.</p><?php } ?>
        <p><a href="<?= e($app->url('/aktuality')) ?>">Všechny aktuality →</a></p>
    </section>
    <aside>
        <h2>Úřední deska</h2>
        <ul class="plain">
            <?php foreach ($notices as $item) { ?>
                <li><a href="<?= e($app->url('/uredni-deska/' . $item['slug'])) ?>"><?= e($item['title']) ?></a><br><small>Vyvěšeno <?= cz_date($item['publish_at']) ?></small></li>
            <?php } ?>
        </ul>
        <p><a href="<?= e($app->url('/uredni-deska')) ?>">Celá deska →</a></p>
        <h2>Nejbližší akce</h2>
        <ul class="plain">
            <?php foreach ($events as $item) { $meta = json_decode($item['meta'], true); ?>
                <li><a href="<?= e($app->url('/akce/' . $item['slug'])) ?>"><?= e($item['title']) ?></a><br><small><?= cz_date($meta['start'], true) ?>, <?= e($meta['place']) ?></small></li>
            <?php } ?>
        </ul>
        <p><a href="<?= e($app->url('/akce')) ?>">Kalendář akcí →</a></p>
        <p><a class="button" href="<?= e($app->url('/hlaseni')) ?>">Nahlásit závadu</a></p>
    </aside>
</div>
