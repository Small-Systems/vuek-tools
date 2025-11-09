<div id="SEO" aria-hidden="true" style="position: fixed; left: -100%; opacity: 0; visibility: hidden; height: 0;">
    <?= vuekTools()->generateMenu('4') ?>
    <?= PHP_EOL; ?>
    <?= '' ?>
    <h1><?= $page->getMetaTitle() ?></h1>
    <?= '' ?>
    <article>
        <?= snippet('vuek-seo-content', ['page' => $page]) ?>
        <?= '' ?></article>
    <?= '' ?>
</div>