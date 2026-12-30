<h1>Hledání</h1>
<form class="inline"><input type="search" name="q" value="<?= e($query) ?>" aria-label="Hledaný výraz" minlength="3"><button>Hledat</button></form>
<?php if ($query !== '') { ?><p>Nalezeno: <?= count($items) ?></p><?php } ?>
<ul class="plain">
    <?php foreach ($items as $item) { ?>
        <li><a href="<?= e($app->url('/' . Redakce\Content::TYPES[$item['type']]['path'] . '/' . $item['slug'])) ?>"><?= e($item['title']) ?></a>
            <small> · <?= e(Redakce\Content::TYPES[$item['type']]['label']) ?> · <?= cz_date($item['publish_at']) ?></small></li>
    <?php } ?>
</ul>
