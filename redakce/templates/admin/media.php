<div class="page-head"><div><h1>Soubory</h1><p><?= plural(count($items), 'soubor', 'soubory', 'souborů') ?></p></div></div>
<form method="post" enctype="multipart/form-data" class="stack" style="margin-bottom:18px" data-upload-form>
    <?= $app->csrfField() ?>
    <label class="dropzone" data-dropzone><?= icon('upload') ?><strong>Přetáhněte soubory kamkoli sem</strong><span class="small">nebo klikněte a vyberte · až 15 MB na soubor</span>
        <input type="file" name="file" multiple data-auto-upload></label>
</form>
<?php if (!$items) { ?><div class="card empty"><?= icon('photo') ?><h3>Zatím žádné soubory</h3>Nahrané obrázky a dokumenty se objeví tady.</div><?php } ?>
<div class="media-grid">
    <?php foreach ($items as $m) { $isImage = str_starts_with($m['mime'], 'image/'); $url = $app->url('/soubor/' . $m['id']); ?>
        <button type="button" class="tile" data-media data-id="<?= (int) $m['id'] ?>" data-url="<?= e($url) ?>" data-name="<?= e($m['original']) ?>" data-alt="<?= e($m['alt']) ?>" data-image="<?= $isImage ? 1 : 0 ?>"
            data-info="<?= e(number_format($m['size'] / 1024, 0, ',', ' ') . ' kB · ' . cz_date($m['created_at'])) ?>">
            <span class="preview"><?php if ($isImage) { ?><img src="<?= e($url) ?>" alt="<?= e($m['alt']) ?>" loading="lazy"><?php } else { echo icon('file'); } ?></span>
            <span class="meta"><span><?= e($m['original']) ?></span><?php if ($isImage && $m['alt'] === '') { ?><span class="badge warn">chybí popis</span><?php } else { ?><small class="muted"><?= strtoupper(pathinfo($m['filename'], PATHINFO_EXTENSION)) ?></small><?php } ?></span>
        </button>
    <?php } ?>
</div>
<dialog id="media-detail">
    <div class="card-head"><h2 data-media-name></h2><button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Zavřít"><?= icon('x') ?></button></div>
    <div class="card-body stack">
        <img class="image-preview" data-media-preview alt="" style="object-fit:contain;aspect-ratio:auto;max-height:45vh">
        <span class="muted small" data-media-info></span>
        <form method="post" class="stack" data-media-edit><?= $app->csrfField() ?>
            <label class="field"><span>Alternativní popis</span><input name="alt" maxlength="300" placeholder="Co je na obrázku – čtou to nevidomí a vyhledávače"></label>
            <div class="row"><button class="btn btn-primary">Uložit popis</button><button type="button" class="btn" data-copy><?= icon('copy') ?> Kopírovat odkaz</button><a class="btn btn-ghost" data-media-open target="_blank"><?= icon('external-link') ?> Otevřít</a></div>
        </form>
    </div>
    <?php if ($app->auth->can('edit.any')) { ?>
        <form method="post" class="dialog-foot" data-media-delete><?= $app->csrfField() ?><button class="btn btn-danger" data-confirm="Smazat soubor?" data-confirm-text="Smazat lze jen soubor, který se nikde nepoužívá."><?= icon('trash') ?> Smazat soubor</button></form>
    <?php } ?>
</dialog>
