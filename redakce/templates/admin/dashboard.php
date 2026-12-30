<div class="row row-cards">
    <?php foreach ($counts as $label => $value) { ?>
        <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-secondary"><?= e($label) ?></div><div class="h1 m-0"><?= (int) $value ?></div></div></div></div>
    <?php } ?>
</div>
<div class="card"><div class="card-body"><h2 class="card-title">Zobrazení za 30 dní</h2><canvas data-chart="<?= e(json_encode($series)) ?>" aria-label="Graf návštěvnosti" role="img"></canvas></div></div>
<div class="card"><div class="card-body"><h2 class="card-title">Čeká na schválení</h2>
    <?php if (!$review) { ?><p class="text-secondary">Nic nečeká.</p><?php } ?>
    <ul><?php foreach ($review as $r) { ?><li><a href="<?= e($app->url('/admin/polozka/' . $r['id'])) ?>"><?= e($r['title']) ?></a> – <?= e(Redakce\Content::TYPES[$r['type']]['label']) ?>, <?= e($r['name']) ?></li><?php } ?></ul>
</div></div>
<?php if ($expiring) { ?>
    <div class="card"><div class="card-body"><h2 class="card-title">Do týdne bude sejmuto z desky</h2>
        <ul><?php foreach ($expiring as $r) { ?><li><a href="<?= e($app->url('/admin/polozka/' . $r['id'])) ?>"><?= e($r['title']) ?></a> – <?= cz_date($r['unpublish_at'], true) ?></li><?php } ?></ul>
    </div></div>
<?php } ?>
