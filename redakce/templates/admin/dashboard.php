<?php
$hour = (int) date('G');
$first = preg_split('/\s+/', $app->auth->user()['name'])[0];
$total = array_sum($series);
?>
<div class="page-head"><div>
    <h1><?= $hour < 10 ? 'Dobré ráno' : ($hour < 18 ? 'Dobrý den' : 'Dobrý večer') ?>, <?= e($first) ?></h1>
    <p><?= ['neděle', 'pondělí', 'úterý', 'středa', 'čtvrtek', 'pátek', 'sobota'][(int) date('w')] ?> <?= date('j. n. Y') ?></p>
</div></div>

<div class="stats">
    <?php foreach ($stats as [$label, $value, $iconName, $href, $tone]) { ?>
        <<?= $href ? 'a href="' . e($app->url($href)) . '"' : 'div' ?> class="card stat">
            <span class="bubble <?= $tone ?>"><?= icon($iconName) ?></span>
            <span><strong><?= (int) $value ?></strong><span class="muted"><?= e($label) ?></span></span>
        </<?= $href ? 'a' : 'div' ?>>
    <?php } ?>
</div>

<div class="cols">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2><?= icon('inbox') ?> Vyžaduje vaši pozornost</h2></div>
            <?php if (!$tasks) { ?>
                <div class="empty"><?= icon('circle-check') ?><h3>Všechno je hotové</h3>Nic nečeká na schválení ani na vaši úpravu.</div>
            <?php } else { ?>
                <ul class="items">
                    <?php foreach ($tasks as $t) { ?>
                        <li><?= state_badge($t) ?><a class="grow" href="<?= e($app->url('/admin/polozka/' . $t['id'])) ?>"><?= e($t['title']) ?></a>
                            <span class="muted small"><?= e($t['name']) ?> · <?= ago($t['updated_at']) ?></span></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
        <section class="card">
            <div class="card-head"><h2><?= icon('eye') ?> Návštěvnost za 30 dní</h2><span class="muted small"><?= plural($total, 'zobrazení', 'zobrazení', 'zobrazení') ?></span></div>
            <?php if (!$total) { ?><div class="empty"><?= icon('eye') ?><h3>Zatím žádná data</h3>Graf se objeví, jakmile někdo otevře publikovaný obsah.</div>
            <?php } else { ?><div class="card-body chart"><canvas data-chart="<?= e(json_encode($series)) ?>" aria-label="Zobrazení po dnech" role="img"></canvas></div><?php } ?>
        </section>
    </div>
    <div class="stack">
        <?php if ($app->auth->can('notice')) { ?>
            <section class="card">
                <div class="card-head"><h2><?= icon('clock') ?> Z desky do 7 dnů</h2></div>
                <?php if (!$expiring) { ?><div class="card-body muted">Nic se brzy nesnímá.</div><?php } else { ?>
                    <ul class="items"><?php foreach ($expiring as $r) { ?><li><a class="grow" href="<?= e($app->url('/admin/polozka/' . $r['id'])) ?>"><?= e($r['title']) ?></a><span class="badge warn"><?= cz_date($r['unpublish_at']) ?></span></li><?php } ?></ul>
                <?php } ?>
            </section>
        <?php } ?>
        <section class="card">
            <div class="card-head"><h2><?= icon('history') ?> Moje poslední úpravy</h2></div>
            <?php if (!$recent) { ?><div class="card-body muted">Zatím jste nic neupravili.</div><?php } else { ?>
                <ul class="items"><?php foreach ($recent as $r) { ?><li><span class="grow"><a href="<?= e($app->url('/admin/polozka/' . $r['id'])) ?>" style="color:inherit;font-weight:550"><?= e($r['title']) ?></a><br><span class="muted small"><?= e(Redakce\Content::TYPES[$r['type']]['label']) ?> · <?= ago($r['updated_at']) ?></span></span><?= state_badge($r) ?></li><?php } ?></ul>
            <?php } ?>
        </section>
    </div>
</div>
