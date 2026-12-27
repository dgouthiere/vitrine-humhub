<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\Article;

/* @var $article array<string, mixed> */
/* @var $previous array<string, mixed>|null */
/* @var $next array<string, mixed>|null */
/* @var $related array<int, array<string, mixed>> */
/* @var $backUrl string */
/* @var $blogPageTitle string */

$gallery = is_array($article['gallery'] ?? null) ? $article['gallery'] : [];
$categoryLabel = trim((string)($article['category_label'] ?? ''));
$dateLabel = trim((string)($article['date_label'] ?? ''));
$dateIso = trim((string)($article['date_iso'] ?? ''));
$excerpt = trim((string)($article['detail_excerpt'] ?? ''));
$title = (string)($article['title'] ?? '');
$body = (string)($article['body'] ?? '');
$presentation = Article::normalizePresentation($article['presentation'] ?? Article::DEFAULT_PRESENTATION);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($article['presentation_options'] ?? []);
$textSide = GalleryPresentation::normalizeTextSide($article['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($article['text_width'] ?? null);
?>
<div class="vt-article-page">
    <div class="vt-article-page__top">
        <a class="vt-back-link" href="<?= Html::encode($backUrl) ?>">← <?= Html::encode($blogPageTitle) ?></a>
    </div>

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

        <?php if ($presentation === GalleryPresentation::TEXT_IMAGE_MODE && !empty($gallery)): ?>
            <?= $this->render('@vitrine/views/_gallery_media', [
                'images' => $gallery,
                'mode' => GalleryPresentation::TEXT_IMAGE_MODE,
                'columns' => 3,
                'intro' => '',
                'textSide' => $textSide,
                'textWidth' => $textWidth,
                'textBody' => $body,
                'presentationOptions' => $presentationOptions,
                'vellumDurationMs' => 1100,
                'emptyText' => 'Aucune photo dans cet article.',
            ]) ?>
        <?php else: ?>
            <div class="vt-article__body">
                <?= $this->render('@vitrine/views/blog/_body', ['body' => $body]) ?>
            </div>

            <?php if (!empty($gallery)): ?>
                <section class="vt-article__gallery-block" aria-label="Galerie de l’article">
                    <h2 class="vt-article__gallery-title">Galerie</h2>
                    <?php if ($presentation === Article::PRESENTATION_CLASSIC): ?>
                        <?= $this->render('@vitrine/views/_article_gallery_classic', [
                            'images' => $gallery,
                            'previewOnly' => false,
                            'eager' => false,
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
                        ]) ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </article>

    <?php if ($previous !== null || $next !== null): ?>
        <nav class="vt-article-pager" aria-label="Articles précédent et suivant">
            <?php if ($previous !== null): ?>
                <a class="vt-article-pager__link vt-article-pager__link--previous" href="<?= Html::encode((string)($previous['url'] ?? '')) ?>" rel="prev">
                    <span class="vt-article-pager__label">← Précédent</span>
                    <strong class="vt-article-pager__title"><?= Html::encode((string)($previous['title'] ?? '')) ?></strong>
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <?php if ($next !== null): ?>
                <a class="vt-article-pager__link vt-article-pager__link--next" href="<?= Html::encode((string)($next['url'] ?? '')) ?>" rel="next">
                    <span class="vt-article-pager__label">Suivant →</span>
                    <strong class="vt-article-pager__title"><?= Html::encode((string)($next['title'] ?? '')) ?></strong>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
        <section class="vt-section vt-article-related">
            <div class="vt-section__head">
                <div>
                    <h2 class="vt-section__title">À lire aussi</h2>
                </div>
                <a class="vt-back-link" href="<?= Html::encode($backUrl) ?>">Tout le journal</a>
            </div>
            <div class="vt-blog-grid">
                <?php foreach ($related as $relatedArticle): ?>
                    <?= $this->render('@vitrine/views/blog/_card', ['article' => $relatedArticle]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
