<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\models\PostPresentation;

/* @var $article array<string, mixed> */
/* @var $previewOnly bool */

$previewOnly = !empty($previewOnly);

$presentation = PostPresentation::normalizeFeaturedPresentation($article['featured_presentation'] ?? null);

if ($presentation !== PostPresentation::FEATURED_PRESENTATION_CLASSIC) {
    $custom = $article;
    $custom['presentation'] = $presentation;
    $custom['presentation_options'] = is_array($article['featured_presentation_options'] ?? null)
        ? $article['featured_presentation_options']
        : [];
    $custom['text_side'] = $article['featured_text_side'] ?? 'left';
    $custom['text_width'] = $article['featured_text_width'] ?? 40;
    $url = (string)($article['url'] ?? '');
    ?>
    <div
        class="vt-blog-featured-custom"
        data-vt-featured-presentation="<?= Html::encode($presentation) ?>"
    >
        <?= $this->render('@vitrine/views/article/_content', [
            'article' => $custom,
            'previewOnly' => $previewOnly,
        ]) ?>
        <?php if (!$previewOnly && $url !== ''): ?>
            <p class="vt-blog-featured-custom__more">
                <a class="vt-button vt-button--outline vt-blog-featured__cta" href="<?= Html::encode($url) ?>">
                    Lire l’article
                </a>
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

$cover = is_array($article['cover'] ?? null) ? $article['cover'] : null;
$featuredUrl = (string)($article['url'] ?? '');
$featuredCategory = trim((string)($article['category_label'] ?? ''));
$featuredDate = trim((string)($article['date_label'] ?? ''));
$featuredDateIso = trim((string)($article['date_iso'] ?? ''));
$featuredWidth = PostPresentation::normalizeFeaturedImageWidth($article['featured_image_width'] ?? PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH);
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
            <a href="<?= Html::encode($featuredUrl) ?>"><?= Html::encode((string)($article['title'] ?? '')) ?></a>
        </h3>
        <?php if (trim((string)($article['excerpt'] ?? '')) !== ''): ?>
            <p class="vt-blog-featured__excerpt"><?= Html::encode((string)$article['excerpt']) ?></p>
        <?php endif; ?>
        <a class="vt-button vt-button--outline vt-blog-featured__cta" href="<?= Html::encode($featuredUrl) ?>">
            Lire l’article
        </a>
    </div>
</article>
