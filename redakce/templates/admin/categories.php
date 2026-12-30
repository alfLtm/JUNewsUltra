<div class="page-head"><div><h1>Rubriky</h1><p>Třídí aktuality a další obsah na webu.</p></div></div>
<div class="cols">
    <div class="card">
        <?php if (!$items) { ?><div class="empty"><?= icon('tags') ?><h3>Zatím žádné rubriky</h3></div><?php } ?>
        <ul class="items">
            <?php foreach ($items as $k) { ?>
                <li><?= icon('tags') ?><strong class="grow"><?= e($k['name']) ?></strong><span class="muted small"><?= plural((int) $k['used'], 'položka', 'položky', 'položek') ?></span>
                    <form method="post"><?= $app->csrfField() ?><button class="btn btn-ghost btn-icon btn-sm btn-danger" name="delete" value="<?= (int) $k['id'] ?>" aria-label="Smazat <?= e($k['name']) ?>" data-confirm="Smazat rubriku?" data-confirm-text="Obsah zůstane, jen bude bez rubriky."><?= icon('trash') ?></button></form></li>
            <?php } ?>
        </ul>
    </div>
    <form method="post" class="card"><div class="card-head"><h2>Nová rubrika</h2></div><div class="card-body stack"><?= $app->csrfField() ?>
        <label class="field"><span>Název</span><input name="name" required maxlength="100"></label>
        <button class="btn btn-primary"><?= icon('plus') ?> Přidat</button>
    </div></form>
</div>
