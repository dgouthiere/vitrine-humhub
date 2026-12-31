<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\PostPresentation;

/* @var $article array<string, mixed> */
/* @var $previewOnly bool */

$previewOnly = !empty($previewOnly);
$gallery = is_array($article['gallery'] ?? null) ? $article['gallery'] : [];
$categoryLabel = trim((string)($article['category_label'] ?? ''));
$dateLabel = trim((string)($article['date_label'] ?? ''));
$dateIso = trim((string)($article['date_iso'] ?? ''));
$excerpt = trim((string)($article['detail_excerpt'] ?? ''));
$title = (string)($article['title'] ?? '');
$bodyHtml = (string)($article['body_html'] ?? '');
$presentation = PostPresentation::normalizePresentation($article['presentation'] ?? PostPresentation::DEFAULT_PRESENTATION);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($article['presentation_options'] ?? []);
$textSide = GalleryPresentation::normalizeTextSide($article['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($article['text_width'] ?? null);
?>
<article class="vt-article">
    <header class="vt-article__header">
        <?php if ($categoryLabel !== '' || $dateLabel !== ''): ?>
            <p class="vt-blog-meta vt-article__meta">
                <?php if ($categoryLabel !== ''): ?>
                    <span class="vt-blog-meta__cat"><?= Html::encode($categoryLabel) ?></span>
                <?php endif; ?>
                <?php if ($dateLabel !== ''): ?>
                    <time datetime="<?= Html::encode($dateIso) ?>"><?= Html::encode($dateLabel) ?></time>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <h1 class="vt-article__title"><?= Html::encode($title) ?></h1>
        <?php if ($excerpt !== ''): ?>
            <p class="vt-article__lead"><?= Html::encode($excerpt) ?></p>
        <?php endif; ?>
    </header>

    <?php if (in_array($presentation, [GalleryPresentation::TEXT_IMAGE_MODE, GalleryPresentation::TEXT_IMAGE_FRAME_MODE], true) && !empty($gallery)): ?>
        <?= $this->render('@vitrine/views/_gallery_media', [
            'images' => $gallery,
            'mode' => $presentation,
            'columns' => 3,
            'intro' => '',
            'textSide' => $textSide,
            'textWidth' => $textWidth,
            'textBody' => null,
            'textBodyHtml' => $bodyHtml,
            'presentationOptions' => $presentationOptions,
            'vellumDurationMs' => 1100,
            'emptyText' => 'Aucune photo dans cet article.',
            'previewOnly' => $previewOnly,
            'eager' => $previewOnly,
        ]) ?>
    <?php else: ?>
        <div class="vt-article__body vt-article__rich">
            <?= $bodyHtml ?>
        </div>

        <?php if (!empty($gallery)): ?>
            <section class="vt-article__gallery-block" aria-label="Galerie de l’article">
                <h2 class="vt-article__gallery-title">Galerie</h2>
                <?php if ($presentation === PostPresentation::PRESENTATION_CLASSIC): ?>
                    <?= $this->render('@vitrine/views/_article_gallery_classic', [
                        'images' => $gallery,
                        'previewOnly' => $previewOnly,
                        'eager' => $previewOnly,
                    ]) ?>
                <?php else: ?>
                    <?= $this->render('@vitrine/views/_gallery_media', [
                        'images' => $gallery,
                        'mode' => $presentation,
                        'columns' => 3,
                        'intro' => '',
                        'presentationOptions' => $presentationOptions,
                        'vellumDurationMs' => 1100,
                        'emptyText' => 'Aucune photo dans cet article.',
                        'previewOnly' => $previewOnly,
                        'eager' => $previewOnly,
                    ]) ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</article>
