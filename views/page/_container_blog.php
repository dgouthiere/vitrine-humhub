<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\models\PostPresentation;
use yii\helpers\Url;

/* @var $container array<string, mixed> */
/* @var $pageData array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$blog = is_array($content['blog'] ?? null) ? $content['blog'] : [];
$width = in_array($settings['width'] ?? 'wide', ['normal', 'wide'], true) ? ($settings['width'] ?? 'wide') : 'wide';
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$showFilter = !array_key_exists('show_filter', $content) || (bool)$content['show_filter'];

$featured = is_array($blog['featured'] ?? null) ? $blog['featured'] : null;
$articles = is_array($blog['articles'] ?? null) ? $blog['articles'] : [];
$categories = is_array($blog['categories'] ?? null) ? $blog['categories'] : [];
$pagination = is_array($blog['pagination'] ?? null) ? $blog['pagination'] : [];
$activeCategory = (string)($blog['active_category'] ?? '');
$activeCategoryLabel = (string)($blog['active_category_label'] ?? '');

$pageSlug = (string)($pageData['slug'] ?? '');
$isPreview = (bool)Yii::$app->request->get('preview', false) && VitrineAccess::canManage();

$categoryUrl = static function (string $key) use ($pageSlug, $isPreview): string {
    $params = ['/vitrine/page', 'slug' => $pageSlug];
    if ($key !== '') {
        $params['categorie'] = $key;
    }
    if ($isPreview) {
        $params['preview'] = 1;
    }

    return Url::to($params);
};

$pageUrl = static function (int $page) use ($pageSlug, $isPreview, $activeCategory): string {
    $params = ['/vitrine/page', 'slug' => $pageSlug];
    if ($activeCategory !== '') {
        $params['categorie'] = $activeCategory;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }
    if ($isPreview) {
        $params['preview'] = 1;
    }

    return Url::to($params);
};

$hasArticles = $featured !== null || !empty($articles);
$currentPage = max(1, (int)($pagination['page'] ?? 1));
$totalPages = max(1, (int)($pagination['pages'] ?? 1));
?>
<section class="vt-section vt-section--<?= Html::encode($width) ?> vt-blog-section">
    <?php if ($title !== '' || $subtitle !== ''): ?>
        <div class="vt-section__head">
            <div>
                <?php if ($title !== ''): ?>
                    <h2 class="vt-section__title"><?= Html::encode($title) ?></h2>
                <?php endif; ?>
                <?php if ($subtitle !== ''): ?>
                    <p class="vt-section__subtitle"><?= Html::encode($subtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($showFilter && !empty($categories) && (int)($blog['all_count'] ?? 0) > 0): ?>
        <nav class="vt-blog-filters" aria-label="Catégories du journal">
            <?php foreach ($categories as $category): ?>
                <?php
                $key = (string)($category['key'] ?? '');
                $isActive = (bool)($category['active'] ?? false);
                ?>
                <a
                    class="vt-blog-filter<?= $isActive ? ' is-active' : '' ?>"
                    href="<?= Html::encode($categoryUrl($key)) ?>"
                    <?= $isActive ? 'aria-current="true"' : '' ?>
                >
                    <?= Html::encode((string)($category['label'] ?? '')) ?>
                    <span class="vt-blog-filter__count"><?= (int)($category['count'] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$hasArticles): ?>
        <p class="vt-empty">
            <?php if ($activeCategoryLabel !== ''): ?>
                Aucun article dans la catégorie « <?= Html::encode($activeCategoryLabel) ?> » pour le moment.
            <?php else: ?>
                Aucun article publié pour le moment.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <?php if ($featured !== null):
            $cover = is_array($featured['cover'] ?? null) ? $featured['cover'] : null;
            $featuredUrl = (string)($featured['url'] ?? '');
            $featuredCategory = trim((string)($featured['category_label'] ?? ''));
            $featuredDate = trim((string)($featured['date_label'] ?? ''));
            $featuredDateIso = trim((string)($featured['date_iso'] ?? ''));
            $featuredWidth = PostPresentation::normalizeFeaturedImageWidth($featured['featured_image_width'] ?? PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH);
            ?>
            <article
                class="vt-blog-featured<?= $cover === null ? ' vt-blog-featured--no-cover' : '' ?>"
                style="--vt-featured-width: <?= (int)$featuredWidth ?>%;"
            >
                <?php if ($cover !== null): ?>
                    <a class="vt-blog-featured__media" href="<?= Html::encode($featuredUrl) ?>" tabindex="-1" aria-hidden="true">
                        <img
                            src="<?= Html::encode((string)($cover['url'] ?? $cover['thumb'] ?? '')) ?>"
                            alt=""
                            loading="eager"
                            decoding="async"
                            <?php if ((int)($cover['width'] ?? 0) > 0 && (int)($cover['height'] ?? 0) > 0): ?>
                                width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
                            <?php endif; ?>
                        >
                    </a>
                <?php endif; ?>
                <div class="vt-blog-featured__body">
                    <?php if ($featuredCategory !== '' || $featuredDate !== ''): ?>
                        <p class="vt-blog-meta">
                            <?php if ($featuredCategory !== ''): ?>
                                <span class="vt-blog-meta__cat"><?= Html::encode($featuredCategory) ?></span>
                            <?php endif; ?>
                            <?php if ($featuredDate !== ''): ?>
                                <time datetime="<?= Html::encode($featuredDateIso) ?>"><?= Html::encode($featuredDate) ?></time>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <h3 class="vt-blog-featured__title">
                        <a href="<?= Html::encode($featuredUrl) ?>"><?= Html::encode((string)($featured['title'] ?? '')) ?></a>
                    </h3>
                    <?php if (trim((string)($featured['excerpt'] ?? '')) !== ''): ?>
                        <p class="vt-blog-featured__excerpt"><?= Html::encode((string)$featured['excerpt']) ?></p>
                    <?php endif; ?>
                    <a class="vt-button vt-button--outline vt-blog-featured__cta" href="<?= Html::encode($featuredUrl) ?>">
                        Lire l’article
                    </a>
                </div>
            </article>
        <?php endif; ?>

        <?php if (!empty($articles)): ?>
            <div class="vt-blog-grid">
                <?php foreach ($articles as $article): ?>
                    <?= $this->render('@vitrine/views/blog/_card', ['article' => $article]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <?php
            $pageNumbers = [];
            if ($totalPages <= 7) {
                $pageNumbers = range(1, $totalPages);
            } else {
                $pageNumbers[] = 1;
                $start = max(2, $currentPage - 1);
                $end = min($totalPages - 1, $currentPage + 1);
                if ($start > 2) {
                    $pageNumbers[] = '…';
                }
                for ($i = $start; $i <= $end; $i++) {
                    $pageNumbers[] = $i;
                }
                if ($end < $totalPages - 1) {
                    $pageNumbers[] = '…';
                }
                $pageNumbers[] = $totalPages;
            }
            ?>
            <nav class="vt-blog-pagination" aria-label="Pagination du journal">
                <?php if ($currentPage > 1): ?>
                    <a class="vt-blog-pagination__step" href="<?= Html::encode($pageUrl($currentPage - 1)) ?>" rel="prev">← Précédent</a>
                <?php else: ?>
                    <span class="vt-blog-pagination__step is-disabled" aria-hidden="true">← Précédent</span>
                <?php endif; ?>

                <span class="vt-blog-pagination__pages">
                    <?php foreach ($pageNumbers as $pageNumber): ?>
                        <?php if ($pageNumber === '…'): ?>
                            <span class="vt-blog-pagination__ellipsis" aria-hidden="true">…</span>
                        <?php elseif ((int)$pageNumber === $currentPage): ?>
                            <span class="vt-blog-pagination__page is-active" aria-current="page"><?= (int)$pageNumber ?></span>
                        <?php else: ?>
                            <a class="vt-blog-pagination__page" href="<?= Html::encode($pageUrl((int)$pageNumber)) ?>"><?= (int)$pageNumber ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </span>

                <?php if ($currentPage < $totalPages): ?>
                    <a class="vt-blog-pagination__step" href="<?= Html::encode($pageUrl($currentPage + 1)) ?>" rel="next">Suivant →</a>
                <?php else: ?>
                    <span class="vt-blog-pagination__step is-disabled" aria-hidden="true">Suivant →</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
