<?php if (!empty($preview)) { ?><p class="note">Náhled – takto se položka zobrazí na webu. Stav: <?= e(Redakce\Content::STATUSES[$item['status']]) ?></p><?php } ?>
<article class="detail">
    <h1><?= e($item['title']) ?></h1>
    <?php if ($item['type'] === 'event') { ?>
        <p><strong><?= cz_date($item['meta']['start'] ?? null, true) ?><?= !empty($item['meta']['end']) ? ' – ' . cz_date($item['meta']['end'], true) : '' ?></strong><br><?= e($item['meta']['place'] ?? '') ?></p>
    <?php } elseif ($item['type'] === 'notice') { ?>
        <?php if (!$live) { ?><p class="note">Dokument byl z úřední desky sejmut.</p><?php } ?>
        <dl>
            <dt>Číslo jednací</dt><dd><?= e($item['meta']['reference'] ?? '') ?: '—' ?></dd>
            <dt>Původce</dt><dd><?= e($item['meta']['origin'] ?? '') ?: '—' ?></dd>
            <dt>Vyvěšeno</dt><dd><?= cz_date($item['publish_at'], true) ?: '—' ?></dd>
            <dt>Sejmuto</dt><dd><?= cz_date($item['unpublish_at'], true) ?: '—' ?></dd>
        </dl>
    <?php } elseif ($item['type'] === 'news') { ?>
        <p><small><?= cz_date($item['publish_at']) ?></small></p>
    <?php } ?>
    <?php if ($item['perex'] !== '') { ?><p class="perex"><?= e($item['perex']) ?></p><?php } ?>
    <?php if ($item['image_id']) { $alt = (string) $app->db->value('SELECT alt FROM media WHERE id = ?', [$item['image_id']]); ?>
        <img src="<?= e($app->url('/soubor/' . $item['image_id'])) ?>" alt="<?= e($alt) ?>">
    <?php } ?>
    <?= $item['body'] /* sanitised on save */ ?>
    <?php if ($attachments) { ?>
        <h2>Přílohy</h2>
        <ul>
            <?php foreach ($attachments as $file) { ?>
                <li><a href="<?= e($app->url('/soubor/' . $file['id'])) ?>"><?= e($file['original']) ?></a> (<?= number_format($file['size'] / 1024, 0, ',', ' ') ?> kB)
                    <?php if ($item['type'] === 'notice') { ?><br><small class="hash">SHA-256: <?= e($file['sha256']) ?></small><?php } ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
</article>
