<?php use Redakce\Controller\Site; ?>
<h1>Hlášení závad</h1>
<?php if ($code) { ?>
    <p class="note" role="status">Děkujeme. Vaše hlášení má kód <strong><?= e($code) ?></strong>. Uschovejte si ho, podle něj zjistíte stav.</p>
<?php } else { ?>
    <?php if ($error) { ?><p class="note error" role="alert"><?= e($error) ?></p><?php } ?>
    <form method="post" enctype="multipart/form-data" class="stack">
        <?= $app->csrfField() ?>
        <label>Kategorie
            <select name="category" required><?php foreach (Site::REPORT_CATEGORIES as $c) { ?><option <?= input('category') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php } ?></select>
        </label>
        <label>Místo (ulice, číslo, popis) <input name="place" required maxlength="200" value="<?= e(input('place')) ?>"></label>
        <label>Co se stalo <textarea name="description" rows="5" required maxlength="3000"><?= e(input('description')) ?></textarea></label>
        <label>Fotografie (nepovinné) <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <label>Váš e-mail (nepovinný, uvidí ho jen úřad) <input type="email" name="email" value="<?= e(input('email')) ?>"></label>
        <label class="hp" aria-hidden="true">Nevyplňujte <input name="website" tabindex="-1" autocomplete="off"></label>
        <button>Odeslat hlášení</button>
    </form>
<?php } ?>
<h2>Stav hlášení</h2>
<form class="inline"><input name="kod" value="<?= e($lookup) ?>" aria-label="Kód hlášení" placeholder="Kód hlášení"><button>Zjistit stav</button></form>
<?php if ($found) { ?>
    <dl>
        <dt>Stav</dt><dd><?= e(Site::REPORT_STATUSES[$found['status']]) ?> (<?= cz_date($found['updated_at'], true) ?>)</dd>
        <dt>Hlášeno</dt><dd><?= cz_date($found['created_at'], true) ?> – <?= e($found['category']) ?>, <?= e($found['place']) ?></dd>
        <?php if ($found['response'] !== '') { ?><dt>Odpověď úřadu</dt><dd><?= nl2br(e($found['response'])) ?></dd><?php } ?>
    </dl>
<?php } elseif ($lookup !== '') { ?><p>Hlášení s tímto kódem neexistuje.</p><?php } ?>
