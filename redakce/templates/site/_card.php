<?php $meta = json_decode($item['meta'], true) ?: []; $href = $app->url('/' . Redakce\Content::TYPES[$type]['path'] . '/' . $item['slug']); ?>
<article class="card">
    <?php if ($item['image_id']) { ?><img src="<?= e($app->url('/soubor/' . $item['image_id'])) ?>" alt="" loading="lazy"><?php } ?>
    <h3><a href="<?= e($href) ?>"><?= e($item['title']) ?></a></h3>
    <small>
        <?= $type === 'event' ? cz_date($meta['start'], true) . ', ' . e($meta['place']) : cz_date($item['publish_at']) ?>
        <?php if (!empty($item['category'])) { ?> · <?= e($item['category']) ?><?php } ?>
    </small>
    <p><?= e($item['perex']) ?></p>
</article>
