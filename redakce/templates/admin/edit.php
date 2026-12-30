<?php
use Redakce\Content;
$id = $item['id'];
$type = $item['type'];
$meta = $item['meta'];
$writable = $editable && !$sealed && !$lockedBy;
$act = static fn (string $suffix) => $app->url("/admin/polozka/$id$suffix");
?>
<p>Stav: <strong><?= e(Content::STATUSES[$item['status']]) ?></strong>
    <?php if ($id) { ?> · <a href="<?= e($app->url("/admin/nahled/$id")) ?>" target="_blank" rel="noopener">Náhled</a><?php } ?></p>
<div class="alert alert-warning" data-lock-warning <?= $lockedBy ? '' : 'hidden' ?>>Položku právě upravuje <strong data-lock-name><?= e($lockedBy) ?></strong>. Uložení je zablokované.</div>
<?php if ($sealed) { ?><div class="alert alert-info">Dokument už byl vyvěšen, jeho obsah nelze měnit. Lze ho jen stáhnout do archivu.</div><?php } ?>
<?php if ($type === 'notice' && $item['publish_at'] && $item['unpublish_at'] && strtotime($item['unpublish_at']) - strtotime($item['publish_at']) < 15 * 86400) { ?>
    <div class="alert alert-warning">Doba vyvěšení je kratší než 15 dní. Ověřte, že to předpis pro tento dokument dovoluje.</div>
<?php } ?>

<form method="post" enctype="multipart/form-data" data-editor-form <?= $writable && $id ? 'data-lock="' . (int) $id . '"' : '' ?> data-draft="<?= e($type . '-' . ($id ?: 'new') . '-' . $item['version']) ?>">
    <?= $app->csrfField() ?>
    <input type="hidden" name="version" value="<?= (int) $item['version'] ?>">
    <div class="alert alert-info" data-draft-offer hidden>V prohlížeči je neuložená rozpracovaná verze. <button type="button" class="btn btn-sm" data-draft-restore>Obnovit ji</button></div>
    <fieldset <?= $writable ? '' : 'disabled' ?>>
    <div class="row">
        <div class="col-lg-8">
            <div class="card"><div class="card-body">
                <label class="form-label">Nadpis <input class="form-control" name="title" required maxlength="200" value="<?= e($item['title']) ?>"></label>
                <label class="form-label">Perex <textarea class="form-control" name="perex" rows="3" maxlength="600"><?= e($item['perex']) ?></textarea></label>
                <div class="form-label">Text</div>
                <div class="editor" data-editor <?= $writable ? '' : 'data-readonly' ?>><textarea class="form-control" name="body" rows="12"><?= e($item['body']) ?></textarea></div>
            </div></div>
            <div class="card"><div class="card-body">
                <h2 class="card-title">Přílohy</h2>
                <?php foreach ($attachments as $f) { ?>
                    <label class="form-check"><input class="form-check-input" type="checkbox" name="attachments[]" value="<?= (int) $f['id'] ?>" checked>
                        <span><a href="<?= e($app->url('/soubor/' . $f['id'])) ?>"><?= e($f['original']) ?></a></span></label>
                <?php } ?>
                <input class="form-control" type="file" name="files[]" multiple aria-label="Přidat přílohy">
                <div class="form-hint">PDF, DOCX, XLSX, ODT nebo obrázek, nejvýše 15 MB na soubor.</div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <?php if ($type === 'event') { ?>
                    <label class="form-label">Začátek <input class="form-control" type="datetime-local" name="start" required value="<?= local_value($meta['start'] ?? null) ?>"></label>
                    <label class="form-label">Konec <input class="form-control" type="datetime-local" name="end" value="<?= local_value($meta['end'] ?? null) ?>"></label>
                    <label class="form-label">Místo <input class="form-control" name="place" value="<?= e($meta['place'] ?? '') ?>"></label>
                <?php } elseif ($type === 'notice') { ?>
                    <label class="form-label">Číslo jednací <input class="form-control" name="reference" value="<?= e($meta['reference'] ?? '') ?>"></label>
                    <label class="form-label">Původce <input class="form-control" name="origin" value="<?= e($meta['origin'] ?? '') ?>"></label>
                <?php } ?>
                <label class="form-label"><?= $type === 'notice' ? 'Vyvěsit od' : 'Zveřejnit od' ?> <input class="form-control" type="datetime-local" name="publish_at" value="<?= local_value($item['publish_at']) ?>"></label>
                <label class="form-label"><?= $type === 'notice' ? 'Sejmout dne' : 'Stáhnout dne' ?> <input class="form-control" type="datetime-local" name="unpublish_at" value="<?= local_value($item['unpublish_at']) ?>"></label>
                <label class="form-label">Rubrika <select class="form-select" name="category_id"><option value="0">—</option>
                    <?php foreach ($categories as $k) { ?><option value="<?= (int) $k['id'] ?>" <?= $item['category_id'] == $k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option><?php } ?></select></label>
                <label class="form-label">Úvodní obrázek <select class="form-select" name="image_id"><option value="0">—</option>
                    <?php foreach ($images as $m) { ?><option value="<?= (int) $m['id'] ?>" <?= $item['image_id'] == $m['id'] ? 'selected' : '' ?>><?= e($m['original']) ?></option><?php } ?></select></label>
                <?php if ($type === 'news') { ?><label class="form-check"><input class="form-check-input" type="checkbox" name="pinned" value="1" <?= $item['pinned'] ? 'checked' : '' ?>> <span>Připnout nahoru</span></label><?php } ?>
                <button class="btn btn-primary w-100">Uložit</button>
            </div></div>
        </div>
    </div>
    </fieldset>
</form>

<?php if ($id) { ?>
    <div class="btn-list mb-3">
        <?php
        $buttons = [];
        if (in_array($item['status'], ['draft', 'rejected'], true) && $editable) { $buttons['review'] = 'Odeslat ke schválení'; }
        if ($publisher && $item['status'] !== 'published' && !$sealed) { $buttons['published'] = $type === 'notice' ? 'Vyvěsit' : 'Publikovat'; }
        if ($publisher && $item['status'] === 'review') { $buttons['rejected'] = 'Vrátit autorovi'; }
        if (!$sealed && $item['status'] !== 'draft' && ($publisher || $item['status'] === 'review')) { $buttons['draft'] = 'Zpět do konceptu'; }
        if ($publisher && $item['status'] !== 'archived') { $buttons['archived'] = $type === 'notice' ? 'Sejmout do archivu' : 'Archivovat'; }
        foreach ($buttons as $to => $label) { ?>
            <form method="post" action="<?= e($act('/stav')) ?>" <?= in_array($to, ['published', 'archived'], true) ? 'data-confirm="Opravdu: ' . e($label) . '? Zkontrolujte, že jsou změny uložené."' : '' ?>>
                <?= $app->csrfField() ?><button class="btn" name="to" value="<?= $to ?>"><?= e($label) ?></button></form>
        <?php } ?>
        <?php if ($editable && !$sealed) { ?>
            <form method="post" action="<?= e($act('/smazat')) ?>" data-confirm="Smazat natrvalo?"><?= $app->csrfField() ?><button class="btn btn-outline-danger">Smazat</button></form>
        <?php } ?>
    </div>

    <div class="card" id="komentare"><div class="card-body">
        <h2 class="card-title">Interní poznámky</h2>
        <?php foreach ($comments as $c) { ?><p><strong><?= e($c['name']) ?></strong> <span class="text-secondary"><?= cz_date($c['created_at'], true) ?></span><br><?= nl2br(e($c['body'])) ?></p><?php } ?>
        <form method="post" action="<?= e($act('/komentar')) ?>"><?= $app->csrfField() ?>
            <textarea class="form-control mb-2" name="body" rows="2" required aria-label="Nová poznámka"></textarea><button class="btn">Přidat poznámku</button></form>
    </div></div>

    <?php if ($revisions) { ?>
        <div class="card"><div class="card-body">
            <h2 class="card-title">Historie verzí</h2>
            <?php foreach ($revisions as $r) { $old = json_decode($r['data'], true); ?>
                <details class="mb-2"><summary>Verze <?= (int) $r['version'] ?> · nahrazena <?= cz_date($r['created_at'], true) ?> · <?= e($r['name']) ?></summary>
                    <p class="mt-2"><strong><?= e($old['title']) ?></strong></p>
                    <div data-diff data-old="<?= e(Redakce\Sanitizer::text($old['title'] . ' <br> ' . $old['perex'] . ' ' . $old['body'])) ?>" data-new="<?= e(Redakce\Sanitizer::text($item['title'] . ' <br> ' . $item['perex'] . ' ' . $item['body'])) ?>"></div>
                    <?php if ($writable) { ?>
                        <form method="post" action="<?= e($act('/obnovit')) ?>" data-confirm="Obnovit text z této verze?"><?= $app->csrfField() ?><button class="btn btn-sm" name="revision" value="<?= (int) $r['id'] ?>">Obnovit tuto verzi</button></form>
                    <?php } ?>
                </details>
            <?php } ?>
        </div></div>
    <?php } ?>
<?php } ?>
