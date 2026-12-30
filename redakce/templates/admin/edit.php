<?php
use Redakce\Content;
$id = $item['id'];
$type = $item['type'];
$meta = $item['meta'];
$status = $item['status'];
$writable = $editable && !$sealed && !$lockedBy;
$act = static fn (string $suffix) => $app->url("/admin/polozka/$id$suffix");
$publishLabel = $type === 'notice' ? 'Vyvěsit' : 'Publikovat';
$canPublishNow = $publisher && $status !== 'published' && !$sealed && !$lockedBy;
$canSubmit = !$publisher && $writable && in_array($status, ['draft', 'rejected'], true);
$steps = ['draft' => 'Koncept', 'review' => 'Schválení', 'published' => $type === 'notice' ? 'Vyvěšeno' : 'Publikováno', 'archived' => 'Archiv'];
$position = array_search($status === 'rejected' ? 'draft' : $status, array_keys($steps), true);
$public = '/' . Content::TYPES[$type]['path'] . '/';
$image = null;
foreach ($images as $m) { if ($m['id'] == $item['image_id']) { $image = $m; } }
?>
<div class="editbar">
    <a class="btn btn-ghost btn-icon" href="<?= e($app->url("/admin/obsah/$type")) ?>" title="Zpět na seznam" aria-label="Zpět na seznam"><?= icon('arrow-left') ?></a>
    <strong><?= $id ? e(Content::TYPES[$type]['label']) : 'Nová položka' ?></strong>
    <?= state_badge($item) ?>
    <span class="save-state" data-save-state role="status"><?= $id ? 'Uloženo ' . ago($item['updated_at']) : 'Zatím neuloženo' ?></span>
    <span class="spacer"></span>
    <?php if ($id) { ?><a class="btn btn-ghost" href="<?= e($app->url("/admin/nahled/$id")) ?>" target="_blank" rel="noopener"><?= icon('eye') ?><span class="hide-s">Náhled</span></a><?php } ?>
    <?php
    $menu = [];
    if ($id) {
        if ($publisher && $status === 'review') { $menu['rejected'] = ['arrow-back-up', 'Vrátit autorovi']; }
        if (!$sealed && $status !== 'draft' && ($publisher || $status === 'review')) { $menu['draft'] = ['pencil', 'Zpět do konceptu']; }
        if ($publisher && $status !== 'archived') { $menu['archived'] = ['archive', $type === 'notice' ? 'Sejmout do archivu' : 'Archivovat']; }
    }
    $deletable = $id && $editable && !$sealed;
    if ($menu || $deletable) { ?>
        <details class="dropdown"><summary class="btn btn-icon" aria-label="Další akce" title="Další akce"><?= icon('dots') ?></summary>
            <div class="pop">
                <?php foreach ($menu as $to => [$iconName, $label]) { ?>
                    <button type="submit" form="status-form" name="to" value="<?= $to ?>"
                        <?= $to === 'rejected' ? 'data-note' : '' ?>
                        <?= $to === 'archived' ? 'data-confirm="' . e($label) . '?" data-confirm-text="' . ($type === 'notice' ? 'Dokument zmizí z aktuální desky. Vyvěšený zůstane v archivu.' : 'Položka zmizí z webu.') . '"' : '' ?>><?= icon($iconName) ?> <?= e($label) ?></button>
                <?php } ?>
                <?php if ($deletable) { ?><hr><button type="submit" form="delete-form" class="btn-danger" data-confirm="Smazat natrvalo?" data-confirm-text="Položku ani její historii už nepůjde obnovit."><?= icon('trash') ?> Smazat</button><?php } ?>
            </div>
        </details>
    <?php } ?>
    <?php if ($writable) { ?><button class="btn <?= $canPublishNow || $canSubmit ? '' : 'btn-primary' ?>" form="editor-form" title="Ctrl+S" data-save><?= icon('device-floppy') ?><?= $status === 'published' ? 'Uložit změny' : 'Uložit' ?></button><?php } ?>
    <?php if ($canSubmit) { ?><button class="btn btn-primary" form="editor-form" name="then" value="review"><?= icon('send') ?> Odeslat ke schválení</button><?php } ?>
    <?php if ($canPublishNow) { ?>
        <button class="btn btn-primary" form="<?= $writable ? 'editor-form' : 'status-form' ?>" name="<?= $writable ? 'then' : 'to' ?>" value="published"
            data-confirm="<?= $publishLabel ?> na webu?" data-confirm-text="<?= $type === 'notice' ? 'Po vyvěšení už dokument nepůjde upravit ani smazat.' : 'Změny se uloží a obsah se zveřejní (nebo naplánuje podle data).' ?>"><?= icon('check') ?><?= $publishLabel ?></button>
    <?php } ?>
</div>
<?php if ($id) { ?>
    <form id="status-form" method="post" action="<?= e($act('/stav')) ?>"><?= $app->csrfField() ?></form>
    <form id="delete-form" method="post" action="<?= e($act('/smazat')) ?>"><?= $app->csrfField() ?></form>
<?php } ?>

<div class="banner warn" data-lock-warning <?= $lockedBy ? '' : 'hidden' ?>><?= icon('lock') ?><span>Položku právě upravuje <strong data-lock-name><?= e($lockedBy) ?></strong>. Úpravy jsou zablokované, zkuste to za chvíli.</span></div>
<?php if ($sealed) { ?><div class="banner"><?= icon('lock') ?> Dokument už byl vyvěšen, jeho obsah nelze měnit. Lze ho jen sejmout do archivu.</div><?php } ?>
<?php if (!$editable && !$sealed) { ?><div class="banner"><?= icon('info-circle') ?> Položka čeká na schválení nebo je zveřejněná. Upravit ji může šéfredaktor.</div><?php } ?>
<?php if ($status === 'rejected') { ?><div class="banner danger"><?= icon('arrow-back-up') ?> Vráceno k přepracování. Důvod najdete v poznámkách pod textem.</div><?php } ?>
<?php if ($type === 'notice' && $item['publish_at'] && $item['unpublish_at'] && strtotime($item['unpublish_at']) - strtotime($item['publish_at']) < 15 * 86400) { ?>
    <div class="banner warn"><?= icon('alert-triangle') ?> Doba vyvěšení je kratší než 15 dní. Ověřte, že to předpis pro tento dokument dovoluje.</div>
<?php } ?>
<div class="banner" data-draft-offer hidden><?= icon('history') ?><span class="grow">V tomto prohlížeči zůstala neuložená rozpracovaná verze.</span><button type="button" class="btn btn-sm" data-draft-restore>Obnovit</button><button type="button" class="btn btn-sm btn-ghost" data-draft-discard>Zahodit</button></div>

<div class="edit-grid">
    <div class="stack">
        <form id="editor-form" method="post" enctype="multipart/form-data" data-editor-form
            <?= $writable && $id ? 'data-lock="' . (int) $id . '"' : '' ?> data-draft="<?= e($type . '-' . ($id ?: 'new') . '-' . $item['version']) ?>">
            <?= $app->csrfField() ?>
            <input type="hidden" name="version" value="<?= (int) $item['version'] ?>">
        </form>
        <fieldset class="card" <?= $writable ? '' : 'disabled' ?>><div class="card-body">
            <textarea class="title-input" form="editor-form" name="title" required maxlength="200" rows="1" placeholder="Nadpis" aria-label="Nadpis" <?= $id ? '' : 'autofocus' ?>><?= e($item['title']) ?></textarea>
            <div class="slug"><?= icon('link') ?><span data-slug data-prefix="<?= e($app->url($public)) ?>" <?= $id ? 'data-fixed' : '' ?>><?= e($app->url($public) . $item['slug']) ?></span></div>
            <div class="stack">
                <label class="field"><span>Perex <small data-counter="perex"></small></span><textarea form="editor-form" name="perex" rows="2" maxlength="600" placeholder="Jedna až dvě věty, které uvidí čtenář ve výpisu."><?= e($item['perex']) ?></textarea></label>
                <div class="editor" data-editor <?= $writable ? '' : 'data-readonly' ?>><textarea form="editor-form" name="body" rows="16" aria-label="Text"><?= e($item['body']) ?></textarea></div>
            </div>
        </div></fieldset>

        <?php if ($id) { ?>
            <section class="card" id="komentare" data-tabs>
                <div class="tabs" role="tablist">
                    <button type="button" role="tab" aria-selected="true" data-tab="notes"><?= icon('message') ?> Poznámky redakce <b><?= count($comments) ?></b></button>
                    <button type="button" role="tab" aria-selected="false" data-tab="history"><?= icon('history') ?> Historie verzí <b><?= count($revisions) ?></b></button>
                </div>
                <div class="card-body" role="tabpanel" data-panel="notes">
                    <?php foreach ($comments as $c) { ?>
                        <div class="note"><span class="avatar"><?= e(initials($c['name'])) ?></span><div><strong><?= e($c['name']) ?></strong> <span class="muted small"><?= ago($c['created_at']) ?></span><br><?= nl2br(e($c['body'])) ?></div></div>
                    <?php } ?>
                    <form method="post" action="<?= e($act('/komentar')) ?>" class="stack"><?= $app->csrfField() ?>
                        <textarea name="body" rows="2" required aria-label="Nová poznámka" placeholder="Napište kolegům poznámku (na webu se nezobrazí)"></textarea>
                        <div><button class="btn btn-sm">Přidat poznámku</button></div></form>
                </div>
                <div class="card-body" role="tabpanel" data-panel="history" hidden>
                    <?php if (!$revisions) { ?><p class="muted">Po prvním přepsání se tu objeví předchozí verze.</p><?php } ?>
                    <?php foreach ($revisions as $r) { $old = json_decode($r['data'], true); ?>
                        <details class="rev"><summary>Verze <?= (int) $r['version'] ?> <span class="muted small">· nahrazena <?= ago($r['created_at']) ?> · <?= e($r['name']) ?></span></summary>
                            <p class="muted small" style="margin-top:8px">Červeně je, co od této verze ubylo, zeleně co přibylo.</p>
                            <div data-diff data-old="<?= e(Redakce\Sanitizer::text($old['title'] . ' <br> ' . $old['perex'] . ' ' . $old['body'])) ?>" data-new="<?= e(Redakce\Sanitizer::text($item['title'] . ' <br> ' . $item['perex'] . ' ' . $item['body'])) ?>"></div>
                            <?php if ($writable) { ?>
                                <form method="post" action="<?= e($act('/obnovit')) ?>" style="margin-top:10px"><?= $app->csrfField() ?><button class="btn btn-sm" name="revision" value="<?= (int) $r['id'] ?>" data-confirm="Obnovit tuto verzi?" data-confirm-text="Nadpis, perex a text se vrátí do podoby z této verze."><?= icon('arrow-back-up') ?> Obnovit tuto verzi</button></form>
                            <?php } ?>
                        </details>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>
    </div>

    <fieldset class="stack" <?= $writable ? '' : 'disabled' ?>>
        <section class="card">
            <div class="card-head"><h2><?= icon('send') ?> Zveřejnění</h2></div>
            <div class="card-body stack">
                <ol class="steps"><?php $n = 0; foreach ($steps as $label) { ?><li <?= $n < $position ? 'class="done"' : ($n === $position ? 'aria-current="step"' : '') ?>><?= $label ?></li><?php $n++; } ?></ol>
                <label class="field"><span><?= $type === 'notice' ? 'Vyvěsit od' : 'Zveřejnit od' ?></span><input form="editor-form" type="datetime-local" name="publish_at" value="<?= local_value($item['publish_at']) ?>"><small>Prázdné = hned po publikování.</small></label>
                <label class="field"><span><?= $type === 'notice' ? 'Sejmout dne' : 'Stáhnout dne' ?></span><input form="editor-form" type="datetime-local" name="unpublish_at" value="<?= local_value($item['unpublish_at']) ?>"><small>Prázdné = bez omezení.</small></label>
                <?php if ($type === 'notice') { ?><div class="row"><span class="muted small">Sejmout za:</span><?php foreach ([15, 30, 60] as $days) { ?><button type="button" class="btn btn-sm" data-days="<?= $days ?>"><?= $days ?> dní</button><?php } ?></div><?php } ?>
            </div>
        </section>
        <?php if ($type === 'event') { ?>
            <section class="card"><div class="card-head"><h2><?= icon('calendar-event') ?> Termín a místo</h2></div><div class="card-body stack">
                <label class="field"><span>Začátek</span><input form="editor-form" type="datetime-local" name="start" required value="<?= local_value($meta['start'] ?? null) ?>"></label>
                <label class="field"><span>Konec</span><input form="editor-form" type="datetime-local" name="end" value="<?= local_value($meta['end'] ?? null) ?>"></label>
                <label class="field"><span>Místo</span><input form="editor-form" name="place" value="<?= e($meta['place'] ?? '') ?>" placeholder="Náměstí, kulturní dům…"></label>
            </div></section>
        <?php } elseif ($type === 'notice') { ?>
            <section class="card"><div class="card-head"><h2><?= icon('clipboard-text') ?> Údaje dokumentu</h2></div><div class="card-body stack">
                <label class="field"><span>Číslo jednací</span><input form="editor-form" name="reference" value="<?= e($meta['reference'] ?? '') ?>"></label>
                <label class="field"><span>Původce</span><input form="editor-form" name="origin" value="<?= e($meta['origin'] ?? '') ?>" placeholder="Městský úřad, odbor…"></label>
            </div></section>
        <?php } ?>
        <section class="card">
            <div class="card-head"><h2><?= icon('tags') ?> Zařazení</h2></div>
            <div class="card-body stack">
                <label class="field"><span>Rubrika</span><select form="editor-form" name="category_id"><option value="0">Bez rubriky</option>
                    <?php foreach ($categories as $k) { ?><option value="<?= (int) $k['id'] ?>" <?= $item['category_id'] == $k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option><?php } ?></select></label>
                <?php if ($type === 'news') { ?><label class="switch"><input form="editor-form" type="checkbox" name="pinned" value="1" <?= $item['pinned'] ? 'checked' : '' ?>> Připnout na začátek</label><?php } ?>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2><?= icon('photo') ?> Úvodní obrázek</h2></div>
            <div class="card-body">
                <input type="hidden" form="editor-form" name="image_id" value="<?= (int) ($image['id'] ?? 0) ?>">
                <img class="image-preview" data-image-preview alt="" <?= $image ? 'src="' . e($app->url('/soubor/' . $image['id'])) . '"' : 'hidden' ?>>
                <div class="row">
                    <button type="button" class="btn btn-sm" data-open="image-picker"><?= icon('photo-plus') ?> Vybrat obrázek</button>
                    <button type="button" class="btn btn-sm btn-ghost" data-image-clear <?= $image ? '' : 'hidden' ?>>Odebrat</button>
                </div>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2><?= icon('paperclip') ?> Přílohy</h2></div>
            <div class="card-body">
                <ul class="files">
                    <?php foreach ($attachments as $f) { ?>
                        <li><input type="checkbox" form="editor-form" name="attachments[]" value="<?= (int) $f['id'] ?>" checked aria-label="Ponechat přílohu <?= e($f['original']) ?>">
                            <a href="<?= e($app->url('/soubor/' . $f['id'])) ?>" target="_blank"><?= e($f['original']) ?></a><span class="muted small"><?= number_format($f['size'] / 1024, 0, ',', ' ') ?> kB</span></li>
                    <?php } ?>
                </ul>
                <ul class="files" data-new-files></ul>
                <label class="dropzone" data-dropzone><?= icon('upload') ?><strong>Přetáhněte sem soubory</strong><span class="small">nebo klikněte · PDF, DOCX, XLSX, ODT, obrázky do 15 MB</span>
                    <input type="file" form="editor-form" name="files[]" multiple></label>
            </div>
        </section>
    </fieldset>
</div>

<dialog class="wide" id="image-picker">
    <div class="card-head"><h2>Vyberte úvodní obrázek</h2><button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Zavřít"><?= icon('x') ?></button></div>
    <div class="card-body stack">
        <label class="dropzone" data-dropzone><?= icon('upload') ?><strong>Nahrát nový obrázek</strong><input type="file" accept="image/jpeg,image/png,image/webp" data-picker-upload></label>
        <div class="media-grid picker" data-picker>
            <?php foreach ($images as $m) { ?><label><input type="radio" name="pick" value="<?= (int) $m['id'] ?>" <?= $item['image_id'] == $m['id'] ? 'checked' : '' ?>><img src="<?= e($app->url('/soubor/' . $m['id'])) ?>" alt="<?= e($m['original']) ?>" loading="lazy"></label><?php } ?>
        </div>
    </div>
</dialog>
