<div class="page-head"><div><h1>Protokol</h1><p>Posledních 300 akcí v redakci.</p></div></div>
<div class="card">
    <?php if (!$items) { ?><div class="empty"><?= icon('history') ?><h3>Zatím prázdný</h3></div><?php } else { ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Kdo</th><th>Akce</th><th>Předmět</th><th>Detail</th><th>Kdy</th></tr></thead>
        <tbody><?php foreach ($items as $a) { ?><tr><td><div class="row" style="flex-wrap:nowrap"><span class="avatar"><?= e(initials($a['name'] ?? '?')) ?></span><?= e($a['name']) ?></div></td><td><?= e($a['action']) ?></td><td class="muted"><?= e($a['subject']) ?></td><td><?= e($a['detail']) ?></td><td class="small muted" title="<?= cz_date($a['created_at'], true) ?>"><?= ago($a['created_at']) ?></td></tr><?php } ?></tbody>
    </table></div>
    <?php } ?>
</div>
