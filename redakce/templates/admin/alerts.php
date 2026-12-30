<form method="post" class="card"><div class="card-body row g-2"><?= $app->csrfField() ?>
    <div class="col-12"><input class="form-control" name="message" required maxlength="500" placeholder="Např. Odstávka vody v ulici Školní" aria-label="Text upozornění"></div>
    <div class="col-md-3"><select class="form-select" name="level" aria-label="Závažnost"><option value="info">Informace</option><option value="warning">Varování</option><option value="danger">Krizové</option></select></div>
    <div class="col-md-3"><label class="form-label">Od <input class="form-control" type="datetime-local" name="starts_at"></label></div>
    <div class="col-md-3"><label class="form-label">Do <input class="form-control" type="datetime-local" name="ends_at"></label></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Vyhlásit</button></div>
</div></form>
<div class="card"><table class="table card-table"><tbody>
    <?php foreach ($items as $a) { ?>
        <tr><td><?= e($a['message']) ?></td><td><?= e($a['level']) ?></td><td><?= cz_date($a['starts_at'], true) ?> – <?= cz_date($a['ends_at'], true) ?></td>
            <td class="text-end"><form method="post"><?= $app->csrfField() ?><button class="btn btn-sm btn-outline-danger" name="delete" value="<?= (int) $a['id'] ?>">Ukončit</button></form></td></tr>
    <?php } ?>
</tbody></table></div>
