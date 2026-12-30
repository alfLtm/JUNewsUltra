<?php
use Redakce\Controller\Site;
$tone = ['new' => 'danger', 'progress' => 'warn', 'done' => 'ok', 'declined' => ''];
?>
<div class="page-head"><div><h1>Hlášení závad</h1><p>Podněty od občanů. Odpověď uvidí oznamovatel pod svým kódem.</p></div></div>
<div class="card" style="margin-bottom:18px"><nav class="tabs" aria-label="Filtr podle stavu" style="border:0">
    <a href="<?= e($app->url('/admin/hlaseni')) ?>" <?= $status === '' ? 'aria-current="page"' : '' ?>>Vše <b><?= array_sum($counts) ?></b></a>
    <?php foreach (Site::REPORT_STATUSES as $k => $v) { ?><a href="<?= e($app->url('/admin/hlaseni?stav=' . $k)) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= $v ?> <b><?= (int) ($counts[$k] ?? 0) ?></b></a><?php } ?>
</nav></div>
<?php if (!$items) { ?><div class="card empty"><?= icon('message-report') ?><h3>Žádná hlášení</h3></div><?php } ?>
<div class="stack">
<?php foreach ($items as $r) { ?>
    <article class="card">
        <div class="card-head"><h2><?= icon('map-pin') ?> <?= e($r['place']) ?></h2><span class="badge <?= $tone[$r['status']] ?>"><?= Site::REPORT_STATUSES[$r['status']] ?></span></div>
        <div class="card-body cols">
            <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
                <?php if ($r['photo_id']) { ?><a href="<?= e($app->url('/soubor/' . $r['photo_id'])) ?>" target="_blank"><img src="<?= e($app->url('/soubor/' . $r['photo_id'])) ?>" alt="Fotografie k hlášení" style="width:120px;height:90px;object-fit:cover;border-radius:8px"></a><?php } ?>
                <div class="grow"><p><?= nl2br(e($r['description'])) ?></p>
                    <div class="muted small"><?= e($r['category']) ?> · <?= ago($r['created_at']) ?> · kód <?= e($r['code']) ?><?php if ($r['email'] !== '') { ?> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php } ?></div></div>
            </div>
            <form method="post" class="stack"><?= $app->csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <label class="field"><span>Veřejná odpověď</span><textarea name="response" rows="3" maxlength="2000"><?= e($r['response']) ?></textarea></label>
                <div class="row" style="flex-wrap:nowrap"><select name="status" aria-label="Stav"><?php foreach (Site::REPORT_STATUSES as $k => $v) { ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php } ?></select><button class="btn btn-primary">Uložit</button></div>
            </form>
        </div>
    </article>
<?php } ?>
</div>
