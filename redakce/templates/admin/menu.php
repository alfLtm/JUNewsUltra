<div class="page-head"><div><h1>Menu webu</h1><p>Pořadí změníte přetažením, ukládá se samo.</p></div></div>
<div class="cols">
    <div class="card">
        <?php if (!$items) { ?><div class="empty"><?= icon('menu-2') ?><h3>Menu je prázdné</h3></div><?php } ?>
        <ul class="items" data-sortable>
            <?php foreach ($items as $m) { ?>
                <li data-id="<?= (int) $m['id'] ?>"><span class="drag muted" style="cursor:grab" title="Přetáhnout"><?= icon('grip-vertical') ?></span><span class="grow"><strong><?= e($m['label']) ?></strong><br><span class="muted small"><?= e($m['url']) ?></span></span>
                    <form method="post"><?= $app->csrfField() ?><button class="btn btn-ghost btn-icon btn-sm btn-danger" name="delete" value="<?= (int) $m['id'] ?>" aria-label="Odebrat <?= e($m['label']) ?>" data-confirm="Odebrat z menu?" data-confirm-text="Samotná stránka se nesmaže."><?= icon('trash') ?></button></form></li>
            <?php } ?>
        </ul>
    </div>
    <form method="post" class="card"><div class="card-head"><h2>Nová položka</h2></div><div class="card-body stack"><?= $app->csrfField() ?>
        <label class="field"><span>Název</span><input name="label" required maxlength="80"></label>
        <label class="field"><span>Adresa</span><input name="url" required placeholder="/stranka/kontakty" list="pages"><small>Vyberte stránku, nebo napište adresu začínající / či https://</small></label>
        <datalist id="pages"><?php foreach ($pages as $p) { ?><option value="/stranka/<?= e($p['slug']) ?>"><?= e($p['title']) ?></option><?php } ?><option value="/aktuality">Aktuality</option><option value="/uredni-deska">Úřední deska</option><option value="/akce">Akce</option><option value="/hlaseni">Hlášení závad</option></datalist>
        <button class="btn btn-primary"><?= icon('plus') ?> Přidat do menu</button>
    </div></form>
</div>
