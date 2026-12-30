<p class="text-secondary">Pořadí změníte přetažením. Vlastní stránky mají adresu /stranka/nazev.</p>
<div class="list-group mb-3" data-sortable>
    <?php foreach ($items as $m) { ?>
        <div class="list-group-item d-flex gap-3 align-items-center" data-id="<?= (int) $m['id'] ?>">
            <span class="drag" aria-hidden="true">⠿</span><strong><?= e($m['label']) ?></strong><span class="text-secondary"><?= e($m['url']) ?></span>
            <form method="post" class="ms-auto"><?= $app->csrfField() ?><button class="btn btn-sm btn-outline-danger" name="delete" value="<?= (int) $m['id'] ?>">Odebrat</button></form>
        </div>
    <?php } ?>
</div>
<form method="post" class="mb-3" data-order-form><?= $app->csrfField() ?><input type="hidden" name="order" value="<?= e(implode(',', array_column($items, 'id'))) ?>"><button class="btn">Uložit pořadí</button></form>
<form method="post" class="row g-2"><?= $app->csrfField() ?>
    <div class="col-md-4"><input class="form-control" name="label" required placeholder="Název" aria-label="Název položky"></div>
    <div class="col-md-6"><input class="form-control" name="url" required placeholder="/stranka/kontakty" aria-label="Adresa"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Přidat</button></div>
</form>
