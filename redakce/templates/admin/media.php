<form method="post" enctype="multipart/form-data" class="card"><div class="card-body row g-2">
    <?= $app->csrfField() ?>
    <div class="col-md-5"><input class="form-control" type="file" name="file" required aria-label="Soubor"></div>
    <div class="col-md-5"><input class="form-control" name="alt" placeholder="Alternativní popis obrázku (pro nevidomé)" aria-label="Alternativní popis"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Nahrát</button></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Náhled</th><th>Název</th><th>Popis</th><th>Velikost</th><th></th></tr></thead>
    <tbody><?php foreach ($items as $m) { ?>
        <tr>
            <td><?php if (str_starts_with($m['mime'], 'image/')) { ?><img class="thumb" src="<?= e($app->url('/soubor/' . $m['id'])) ?>" alt="<?= e($m['alt']) ?>" loading="lazy"><?php } ?></td>
            <td><a href="<?= e($app->url('/soubor/' . $m['id'])) ?>"><?= e($m['original']) ?></a></td>
            <td><?= e($m['alt']) ?></td><td><?= number_format($m['size'] / 1024, 0, ',', ' ') ?> kB</td>
            <td><?php if ($app->auth->can('edit.any')) { ?><form method="post" action="<?= e($app->url('/admin/media/' . $m['id'] . '/smazat')) ?>" data-confirm="Smazat soubor?"><?= $app->csrfField() ?><button class="btn btn-sm btn-outline-danger">Smazat</button></form><?php } ?></td>
        </tr>
    <?php } ?></tbody>
</table></div></div>
