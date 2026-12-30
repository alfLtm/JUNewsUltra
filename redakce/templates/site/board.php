<h1><?= e($title) ?></h1>
<p><a href="<?= e($app->url($archive ? '/uredni-deska' : '/uredni-deska?archiv=1')) ?>"><?= $archive ? '← Aktuálně vyvěšené' : 'Archiv sejmutých dokumentů' ?></a></p>
<div class="table"><table>
    <thead><tr><th>Dokument</th><th>Č. j.</th><th>Původce</th><th>Vyvěšeno</th><th>Sejmuto</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item) { $meta = json_decode($item['meta'], true); ?>
        <tr>
            <td><a href="<?= e($app->url('/uredni-deska/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></td>
            <td><?= e($meta['reference'] ?? '') ?></td>
            <td><?= e($meta['origin'] ?? '') ?></td>
            <td><?= cz_date($item['publish_at']) ?></td>
            <td><?= cz_date($item['unpublish_at']) ?: '—' ?></td>
        </tr>
    <?php } ?>
    </tbody>
</table></div>
<?php if (!$items) { ?><p>Žádné dokumenty.</p><?php } ?>
