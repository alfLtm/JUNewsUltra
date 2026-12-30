<div class="card"><div class="table-responsive"><table class="table card-table">
    <thead><tr><th>Kdy</th><th>Kdo</th><th>Akce</th><th>Předmět</th><th>Detail</th></tr></thead>
    <tbody><?php foreach ($items as $a) { ?><tr><td><?= cz_date($a['created_at'], true) ?></td><td><?= e($a['name']) ?></td><td><?= e($a['action']) ?></td><td><?= e($a['subject']) ?></td><td><?= e($a['detail']) ?></td></tr><?php } ?></tbody>
</table></div></div>
