<form class="row g-2 mb-3">
    <div class="col-auto"><input class="form-control" type="search" name="q" value="<?= e($query) ?>" placeholder="Hledat v nadpisech" aria-label="Hledat"></div>
    <div class="col-auto"><select class="form-select" name="stav" aria-label="Stav"><option value="">Všechny stavy</option>
        <?php foreach (Redakce\Content::STATUSES as $k => $v) { ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option><?php } ?></select></div>
    <div class="col-auto"><button class="btn">Filtrovat</button></div>
    <div class="col-auto ms-auto"><a class="btn btn-primary" href="<?= e($app->url("/admin/obsah/$type/novy")) ?>">Nová položka</a></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Nadpis</th><th>Stav</th><th>Autor</th><th>Zveřejnění</th><th>Upraveno</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i) { ?>
        <tr>
            <td><a href="<?= e($app->url('/admin/polozka/' . $i['id'])) ?>"><?= e($i['title']) ?></a></td>
            <td><?= e(Redakce\Content::STATUSES[$i['status']]) ?>
                <?php if ($i['status'] === 'published' && $i['publish_at'] > now()) { ?><span class="badge bg-azure-lt">naplánováno</span><?php } ?>
                <?php if ($i['status'] === 'published' && $i['unpublish_at'] && $i['unpublish_at'] <= now()) { ?><span class="badge bg-secondary-lt">staženo</span><?php } ?></td>
            <td><?= e($i['author']) ?></td><td><?= cz_date($i['publish_at'], true) ?></td><td><?= cz_date($i['updated_at'], true) ?></td>
        </tr>
    <?php } ?>
    </tbody>
</table></div></div>
