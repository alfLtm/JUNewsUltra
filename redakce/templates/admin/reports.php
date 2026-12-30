<?php use Redakce\Controller\Site; ?>
<?php if (!$items) { ?><p>Zatím žádná hlášení.</p><?php } ?>
<?php foreach ($items as $r) { ?>
    <div class="card"><div class="card-body">
        <h2 class="card-title"><?= e($r['category']) ?> – <?= e($r['place']) ?> <span class="badge bg-azure-lt"><?= e(Site::REPORT_STATUSES[$r['status']]) ?></span></h2>
        <p><?= nl2br(e($r['description'])) ?></p>
        <p class="text-secondary"><?= cz_date($r['created_at'], true) ?> · kód <?= e($r['code']) ?> <?= $r['email'] !== '' ? '· ' . e($r['email']) : '' ?>
            <?php if ($r['photo_id']) { ?> · <a href="<?= e($app->url('/soubor/' . $r['photo_id'])) ?>">fotografie</a><?php } ?></p>
        <form method="post" class="row g-2"><?= $app->csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <div class="col-md-3"><select class="form-select" name="status" aria-label="Stav"><?php foreach (Site::REPORT_STATUSES as $k => $v) { ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php } ?></select></div>
            <div class="col-md-7"><input class="form-control" name="response" value="<?= e($r['response']) ?>" placeholder="Veřejná odpověď občanovi" aria-label="Odpověď"></div>
            <div class="col-md-2"><button class="btn w-100">Uložit</button></div>
        </form>
    </div></div>
<?php } ?>
