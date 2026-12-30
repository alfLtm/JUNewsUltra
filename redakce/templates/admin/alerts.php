<?php $levels = ['info' => ['Informace', 'info'], 'warning' => ['Varování', 'warn'], 'danger' => ['Krizové', 'danger']]; ?>
<div class="page-head"><div><h1>Upozornění</h1><p>Pruh nad celým webem: odstávky, uzavírky, mimořádné události.</p></div></div>
<div class="cols">
    <div class="card">
        <?php if (!$items) { ?><div class="empty"><?= icon('alert-triangle') ?><h3>Žádná upozornění</h3>Na webu teď žádný pruh není.</div><?php } ?>
        <ul class="items">
            <?php foreach ($items as $a) {
                $running = $a['active'] && (!$a['starts_at'] || $a['starts_at'] <= now()) && (!$a['ends_at'] || $a['ends_at'] > now()); ?>
                <li><span class="badge <?= $levels[$a['level']][1] ?>"><?= $levels[$a['level']][0] ?></span>
                    <span class="grow"><strong><?= e($a['message']) ?></strong><br><span class="muted small"><?= $running ? 'Právě běží' : ($a['starts_at'] > now() ? 'Naplánováno' : 'Skončilo') ?><?= $a['starts_at'] ? ' · od ' . cz_date($a['starts_at'], true) : '' ?><?= $a['ends_at'] ? ' · do ' . cz_date($a['ends_at'], true) : '' ?></span></span>
                    <form method="post"><?= $app->csrfField() ?><button class="btn btn-sm btn-danger" name="delete" value="<?= (int) $a['id'] ?>" data-confirm="Ukončit upozornění?" data-confirm-text="Ihned zmizí z webu.">Ukončit</button></form></li>
            <?php } ?>
        </ul>
    </div>
    <form method="post" class="card"><div class="card-head"><h2>Nové upozornění</h2></div><div class="card-body stack"><?= $app->csrfField() ?>
        <label class="field"><span>Text</span><textarea name="message" rows="3" required maxlength="500" placeholder="Odstávka vody v ulici Školní"></textarea></label>
        <label class="field"><span>Závažnost</span><select name="level"><?php foreach ($levels as $k => [$label]) { ?><option value="<?= $k ?>"><?= $label ?></option><?php } ?></select></label>
        <label class="field"><span>Od</span><input type="datetime-local" name="starts_at"><small>Prázdné = hned.</small></label>
        <label class="field"><span>Do</span><input type="datetime-local" name="ends_at"><small>Prázdné = do ručního ukončení.</small></label>
        <button class="btn btn-primary" data-confirm="Zveřejnit upozornění?" data-confirm-text="Uvidí ho všichni návštěvníci webu.">Vyhlásit</button>
    </div></form>
</div>
