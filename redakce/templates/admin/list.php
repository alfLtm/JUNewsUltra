<?php
use Redakce\Content;
$heading = $type ? Content::TYPES[$type]['label'] : 'Výsledky hledání';
$link = static fn (array $change) => $app->url(($type ? "/admin/obsah/$type" : '/admin/hledat') . '?' . http_build_query(array_filter(array_merge(['stav' => $status, 'q' => $query], $change))));
$icons = ['news' => 'news', 'page' => 'file-text', 'event' => 'calendar-event', 'notice' => 'clipboard-text'];
?>
<div class="page-head">
    <div><h1><?= e($heading) ?></h1><p><?= plural($total, 'položka', 'položky', 'položek') ?><?= $query !== '' ? ' pro „' . e($query) . '“' : '' ?></p></div>
    <?php if ($type) { ?><a class="btn btn-primary" href="<?= e($app->url("/admin/obsah/$type/novy")) ?>"><?= icon('plus') ?> Nová položka</a><?php } ?>
</div>
<div class="card">
    <?php if ($type) { ?>
        <nav class="tabs" aria-label="Filtr podle stavu">
            <a href="<?= e($link(['stav' => ''])) ?>" <?= $status === '' ? 'aria-current="page"' : '' ?>>Vše <b><?= array_sum($counts) ?></b></a>
            <?php foreach (Content::STATUSES as $key => $label) { ?>
                <a href="<?= e($link(['stav' => $key])) ?>" <?= $status === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?> <b><?= (int) ($counts[$key] ?? 0) ?></b></a>
            <?php } ?>
        </nav>
        <form class="toolbar-row" data-native>
            <?php if ($status) { ?><input type="hidden" name="stav" value="<?= e($status) ?>"><?php } ?>
            <div class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($query) ?>" placeholder="Filtrovat podle nadpisu" aria-label="Filtrovat podle nadpisu"></div>
        </form>
    <?php } ?>
    <?php if (!$items) { ?>
        <div class="empty"><?= icon($type ? $icons[$type] : 'search') ?>
            <h3><?= $query !== '' || $status !== '' ? 'Nic neodpovídá filtru' : 'Zatím tu nic není' ?></h3>
            <?php if ($query !== '' || $status !== '') { ?><a class="btn" href="<?= e($link(['stav' => '', 'q' => ''])) ?>">Zrušit filtr</a>
            <?php } elseif ($type) { ?><a class="btn btn-primary" href="<?= e($app->url("/admin/obsah/$type/novy")) ?>"><?= icon('plus') ?> Vytvořit první</a><?php } ?>
        </div>
    <?php } else { ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Nadpis</th><th>Stav</th><th><?= $type === 'event' ? 'Koná se' : ($type === 'notice' ? 'Vyvěšení' : 'Zveřejnění') ?></th><th>Upraveno</th><th class="right"><span class="sr-only">Akce</span></th></tr></thead>
            <tbody>
            <?php foreach ($items as $i) { $meta = json_decode($i['meta'], true); $href = $app->url('/admin/polozka/' . $i['id']); ?>
                <tr data-href="<?= e($href) ?>">
                    <td><div class="title-cell">
                        <?php if ($i['image_id']) { ?><img class="thumb" src="<?= e($app->url('/soubor/' . $i['image_id'])) ?>" alt="" loading="lazy"><?php } else { ?><span class="thumb"><?= icon($icons[$i['type']]) ?></span><?php } ?>
                        <div><a href="<?= e($href) ?>"><?= e($i['title']) ?></a> <?php if ($i['pinned']) { ?><span title="Připnuto"><?= icon('pin') ?></span><?php } ?>
                            <div class="muted small"><?= e($i['author']) ?><?= $i['category'] ? ' · ' . e($i['category']) : '' ?><?= !$type ? ' · ' . e(Content::TYPES[$i['type']]['label']) : '' ?><?= !empty($meta['reference']) ? ' · č. j. ' . e($meta['reference']) : '' ?></div></div>
                    </div></td>
                    <td><?= state_badge($i) ?></td>
                    <td class="small"><?php if ($i['type'] === 'event') { echo cz_date($meta['start'] ?? null, true); } else { ?><?= cz_date($i['publish_at']) ?: '<span class="muted">—</span>' ?><?= $i['unpublish_at'] ? '<br><span class="muted">do ' . cz_date($i['unpublish_at']) . '</span>' : '' ?><?php } ?></td>
                    <td class="small muted"><?= ago($i['updated_at']) ?></td>
                    <td class="right"><a class="btn btn-ghost btn-icon btn-sm" href="<?= e($app->url('/admin/nahled/' . $i['id'])) ?>" target="_blank" rel="noopener" title="Náhled" aria-label="Náhled: <?= e($i['title']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
        <?php if ($pages > 1) { ?>
            <nav class="pager" aria-label="Stránkování">
                <span class="muted small grow">Strana <?= $page ?> z <?= $pages ?></span>
                <?php if ($page > 1) { ?><a class="btn btn-sm" href="<?= e($link(['strana' => $page - 1])) ?>"><?= icon('chevron-left') ?> Předchozí</a><?php } ?>
                <?php if ($page < $pages) { ?><a class="btn btn-sm" href="<?= e($link(['strana' => $page + 1])) ?>">Další <?= icon('chevron-right') ?></a><?php } ?>
            </nav>
        <?php } ?>
    <?php } ?>
</div>
