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
$width = in_array($settings['width'] ?? 'wide', ['narrow', 'normal', 'wide'], true) ? ($settings['width'] ?? 'wide') : 'wide';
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
<section class="vt-section vt-section--<?= Html::encode($width) ?> vt-blog-section" data-vt-container-id="<?= (int)($container['id'] ?? 0) ?>">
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
        <?php if ($featured !== null): ?>
            <?= $this->render('@vitrine/views/blog/_featured', ['article' => $featured]) ?>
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
