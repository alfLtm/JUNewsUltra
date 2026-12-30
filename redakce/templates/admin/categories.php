<form method="post" class="row g-2 mb-3"><?= $app->csrfField() ?>
    <div class="col-auto"><input class="form-control" name="name" required placeholder="Název rubriky" aria-label="Název rubriky"></div>
    <div class="col-auto"><button class="btn btn-primary">Přidat</button></div>
</form>
<div class="card"><table class="table card-table"><tbody>
    <?php foreach ($items as $k) { ?>
        <tr><td><?= e($k['name']) ?></td><td><?= (int) $k['used'] ?> položek</td>
            <td class="text-end"><form method="post" data-confirm="Smazat rubriku?"><?= $app->csrfField() ?><button class="btn btn-sm btn-outline-danger" name="delete" value="<?= (int) $k['id'] ?>">Smazat</button></form></td></tr>
    <?php } ?>
</tbody></table></div>
