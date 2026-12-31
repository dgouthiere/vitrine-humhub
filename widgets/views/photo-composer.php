<?php

use humhub\helpers\Html;

/* @var $idPrefix string */
/* @var $images array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $mode string */
/* @var $defaultMode string */
/* @var $columns int */
/* @var $width string */
/* @var $maxPhotos int */
/* @var $showCover bool */
/* @var $coverImageId int */
/* @var $intro string */
/* @var $title string */
/* @var $subtitle string */
/* @var $introOutsideEditorial bool */
/* @var $vellumDurationMs int */
/* @var $modeInputSelector string|null */
/* @var $columnsInputSelector string|null */
/* @var $widthInputSelector string|null */
/* @var $introInputSelector string|null */
/* @var $titleInputSelector string|null */
/* @var $textSide string */
/* @var $textWidth int */
/* @var $presentationOptions array<string, mixed> */
/* @var $textSideInputSelector string|null */
/* @var $textWidthInputSelector string|null */
/* @var $storyFormatInputSelector string|null */
/* @var $showCaptionsInputSelector string|null */
/* @var $viewerDelayInputSelector string|null */
/* @var $frameRatioInputSelector string|null */
/* @var $frameRatio string */
/* @var $frameScaleInputSelector string|null */
/* @var $frameScale int */
/* @var $stripDefaultMode bool */
/* @var $previewTargetSelector string|null */
/* @var $context string */

$allImages = array_values($images);
$selectedMap = array_fill_keys($selectedIds, true);
$selectedImages = [];
foreach ($selectedIds as $selectedId) {
    if (isset($images[$selectedId])) {
        $selectedImages[] = $images[$selectedId];
    }
}

$isSeries = $context === 'member_series';
$isArticleContext = $context === 'article';
$contextNoun = $isSeries ? 'cette série' : ($isArticleContext ? 'cet article' : 'cette page');
$previewTitle = $isSeries
    ? 'Aperçu de la série'
    : ($isArticleContext ? 'Aperçu de l’article' : 'Aperçu de la page');
$ribbonHelp = $isSeries
    ? 'Faites glisser une photo disponible sur la série, ou utilisez « Ajouter ».'
    : ($isArticleContext
        ? 'Faites glisser une photo disponible dans l’article, ou utilisez « Ajouter ».'
        : 'Faites glisser une photo disponible sur la page, ou utilisez « Ajouter ».');
$emptyPreviewText = $isSeries
    ? 'Glissez une photo ici pour composer la série.'
    : ($isArticleContext
        ? 'Glissez une photo ici pour illustrer l’article.'
        : 'Glissez une photo ici pour composer la page.');

$selectedCount = count($selectedIds);
$remaining = $maxPhotos > 0 ? max(0, $maxPhotos - $selectedCount) : 0;
$limitReached = $maxPhotos > 0 && $selectedCount >= $maxPhotos;
$selectedCountText = $selectedCount
    . ($maxPhotos > 0 ? ' / ' . $maxPhotos : '')
    . ' photo' . ($selectedCount > 1 ? 's' : '');
if ($maxPhotos > 0 && $remaining > 0) {
    $selectedCountText .= ' · ' . $remaining . ' place' . ($remaining > 1 ? 's' : '') . ' restante' . ($remaining > 1 ? 's' : '');
}
$limitText = 'Limite de ' . $maxPhotos . ' photo' . ($maxPhotos > 1 ? 's' : '')
    . ' atteinte pour ' . $contextNoun . '.'
    . ' Retirez une photo de l’aperçu pour en ajouter une autre.';

$ribbonVisibleCount = 0;
foreach ($allImages as $image) {
    $imageId = (int)($image['id'] ?? 0);
    if (!empty($image['available']) && !isset($selectedMap[$imageId])) {
        $ribbonVisibleCount++;
    }
}
$ribbonCountText = $ribbonVisibleCount . ' photo' . ($ribbonVisibleCount > 1 ? 's' : '')
    . ' affichée' . ($ribbonVisibleCount > 1 ? 's' : '');

$isPageContext = $context === 'page';
$previewHeaderTitle = ($isPageContext || $isArticleContext) ? trim((string)($title ?? '')) : '';
$previewHeaderSubtitle = $isPageContext && !in_array($mode, ['editorial', 'text_image', 'text_image_frame'], true)
    ? trim((string)($subtitle ?? ''))
    : '';
$showPreviewHeader = $previewHeaderTitle !== '' || $previewHeaderSubtitle !== '';
$articleBodyHtml = $isArticleContext && trim((string)$intro) !== ''
    ? $this->render('@vitrine/views/blog/_body', ['body' => $intro])
    : '';
?>
<div
    class="vt-photo-composer"
    id="<?= Html::encode($idPrefix) ?>"
    data-vt-photo-composer
    data-id-prefix="<?= Html::encode($idPrefix) ?>"
    data-context="<?= Html::encode($context) ?>"
    data-mode="<?= Html::encode($mode) ?>"
    data-default-mode="<?= Html::encode($defaultMode) ?>"
    data-columns="<?= (int)$columns ?>"
    data-width="<?= Html::encode($width) ?>"
    data-max-photos="<?= (int)$maxPhotos ?>"
    data-show-cover="<?= $showCover ? '1' : '0' ?>"
    data-cover-id="<?= (int)$coverImageId ?>"
    data-vellum-duration="<?= (int)$vellumDurationMs ?>"
    data-intro="<?= Html::encode($intro) ?>"
    data-title="<?= Html::encode((string)($title ?? '')) ?>"
    data-subtitle="<?= Html::encode((string)($subtitle ?? '')) ?>"
    data-intro-outside-editorial="<?= $introOutsideEditorial ? '1' : '0' ?>"
    data-mode-input="<?= Html::encode((string)($modeInputSelector ?? '')) ?>"
    data-columns-input="<?= Html::encode((string)($columnsInputSelector ?? '')) ?>"
    data-width-input="<?= Html::encode((string)($widthInputSelector ?? '')) ?>"
    data-intro-input="<?= Html::encode((string)($introInputSelector ?? '')) ?>"
    data-title-input="<?= Html::encode((string)($titleInputSelector ?? '')) ?>"
    data-text-side="<?= Html::encode($textSide ?? 'left') ?>"
    data-text-width="<?= (int)($textWidth ?? 40) ?>"
    data-story-format="<?= Html::encode((string)($presentationOptions['story_format'] ?? 'wide')) ?>"
    data-show-captions="<?= !empty($presentationOptions['show_captions']) ? '1' : '0' ?>"
    data-viewer-delay="<?= (int)($presentationOptions['viewer_delay'] ?? 0) ?>"
    data-text-side-input="<?= Html::encode((string)($textSideInputSelector ?? '')) ?>"
    data-text-width-input="<?= Html::encode((string)($textWidthInputSelector ?? '')) ?>"
    data-story-format-input="<?= Html::encode((string)($storyFormatInputSelector ?? '')) ?>"
    data-show-captions-input="<?= Html::encode((string)($showCaptionsInputSelector ?? '')) ?>"
    data-viewer-delay-input="<?= Html::encode((string)($viewerDelayInputSelector ?? '')) ?>"
    data-frame-ratio="<?= Html::encode((string)($frameRatio ?? 'landscape')) ?>"
    data-frame-ratio-input="<?= Html::encode((string)($frameRatioInputSelector ?? '')) ?>"
    data-frame-scale="<?= (int)($frameScale ?? 100) ?>"
    data-frame-scale-input="<?= Html::encode((string)($frameScaleInputSelector ?? '')) ?>"
    data-strip-default-mode="<?= $stripDefaultMode ? '1' : '0' ?>"
    data-preview-target="<?= Html::encode((string)($previewTargetSelector ?? '')) ?>"
>
    <div class="vt-photo-composer__filters">
        <?= $this->render('@vitrine/views/_photo_filter_controls', [
            'images' => $allImages,
            'idPrefix' => $idPrefix . '-composer',
            'showStatus' => true,
        ]) ?>
    </div>

    <section class="vt-photo-composer__ribbon-section" aria-labelledby="<?= Html::encode($idPrefix) ?>-ribbon-title">
        <div class="vt-photo-composer__section-head">
            <div>
                <h4 id="<?= Html::encode($idPrefix) ?>-ribbon-title" class="vt-photo-composer__title">Photos Vitrine</h4>
                <p class="vt-photo-composer__help"><?= Html::encode($ribbonHelp) ?></p>
            </div>
            <span class="vt-photo-composer__ribbon-count" data-vt-composer-ribbon-count><?= Html::encode($ribbonCountText) ?></span>
        </div>
        <div class="vt-photo-composer__ribbon" data-vt-composer-ribbon>
            <?php foreach ($allImages as $image): ?>
                <?php
                $imageId = (int)$image['id'];
                $available = !empty($image['available']);
                $isSelected = isset($selectedMap[$imageId]);
                $limitBlocked = $available && $limitReached && !$isSelected;
                $ratio = max(0.01, (float)($image['ratio'] ?? 1));
                $reason = trim((string)($image['reason'] ?? ''));
                $seriesNote = trim((string)($image['series_note'] ?? ''));
                $imageTitle = (string)($image['title'] ?? 'Sans titre');
                $gallery = (string)($image['gallery'] ?? $image['gallery_title'] ?? '');
                $author = (string)($image['author'] ?? '');
                ?>
                <article
                    class="vt-composer-ribbon-card<?= $available ? '' : ' is-unavailable' ?><?= $isSelected ? ' is-selected' : '' ?><?= $limitBlocked ? ' is-limit-reached' : '' ?>"
                    data-vt-composer-ribbon-card
                    data-image-id="<?= $imageId ?>"
                    data-title="<?= Html::encode($imageTitle) ?>"
                    data-gallery="<?= Html::encode($gallery) ?>"
                    data-author="<?= Html::encode($author) ?>"
                    data-thumb="<?= Html::encode((string)($image['thumb'] ?? '')) ?>"
                    data-url="<?= Html::encode((string)($image['url'] ?? '')) ?>"
                    data-full="<?= Html::encode((string)($image['full'] ?? '')) ?>"
                    data-width="<?= (int)($image['width'] ?? 0) ?>"
                    data-height="<?= (int)($image['height'] ?? 0) ?>"
                    data-ratio="<?= Html::encode(number_format($ratio, 6, '.', '')) ?>"
                    data-format="<?= Html::encode((string)($image['format'] ?? '')) ?>"
                    data-color-mode="<?= Html::encode((string)($image['color_mode'] ?? 'color')) ?>"
                    data-author-id="<?= (int)($image['author_id'] ?? 0) ?>"
                    data-available="<?= $available ? '1' : '0' ?>"
                    data-reason="<?= Html::encode($reason) ?>"
                    <?= $limitBlocked ? ' title="' . Html::encode('Limite de ' . $maxPhotos . ' photos atteinte') . '"' : '' ?>
                    <?= (!$available || $isSelected) ? 'hidden' : '' ?>
                >
                    <div class="vt-composer-ribbon-card__media" style="aspect-ratio: <?= Html::encode(number_format($ratio, 5, '.', '')) ?>;">
                        <img src="<?= Html::encode((string)($image['ribbon_thumb'] ?? $image['thumb'] ?? '')) ?>" alt="" loading="lazy" decoding="async">
                    </div>
                    <div class="vt-composer-ribbon-card__body">
                        <strong title="<?= Html::encode($imageTitle) ?>"><?= Html::encode($imageTitle) ?></strong>
                        <span>
                            <?= Html::encode($gallery) ?>
                            <?= $author !== '' ? ' · ' . Html::encode($author) : '' ?>
                        </span>
                        <?php if ($seriesNote !== ''): ?>
                            <em class="vt-composer-ribbon-card__series"><?= Html::encode($seriesNote) ?></em>
                        <?php endif; ?>
                        <?php if (!$available && $reason !== ''): ?>
                            <em class="vt-composer-ribbon-card__reason"><?= Html::encode($reason) ?></em>
                        <?php endif; ?>
                    </div>
                    <button
                        type="button"
                        class="vt-composer-ribbon-card__add"
                        data-vt-composer-add
                        disabled
                        <?= ($available && !$limitBlocked) ? ' title="Chargement du composeur…"' : '' ?>
                    >+ Ajouter</button>
                    <?php if (!$available): ?>
                        <span class="vt-composer-ribbon-card__unavailable">Indisponible</span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="vt-photo-composer__empty-ribbon" data-vt-composer-ribbon-empty hidden>
            Aucune photo ne correspond à ces filtres.
        </p>
    </section>

    <section class="vt-photo-composer__preview-section" aria-labelledby="<?= Html::encode($idPrefix) ?>-preview-title">
        <div class="vt-photo-composer__section-head">
            <div>
                <h4 id="<?= Html::encode($idPrefix) ?>-preview-title" class="vt-photo-composer__title"><?= Html::encode($previewTitle) ?></h4>
                <p class="vt-photo-composer__help">Glissez pour réordonner. Utilisez les boutons pour retirer ou déplacer une photo.</p>
            </div>
            <span class="vt-photo-composer__selected-count" data-vt-composer-selected-count><?= Html::encode($selectedCountText) ?></span>
        </div>
        <noscript>
            <p class="vt-photo-composer__js-warning">Le composeur interactif nécessite JavaScript. Activez-le puis rechargez la page pour ajouter ou réordonner les photos.</p>
        </noscript>
        <p class="vt-photo-composer__status" data-vt-composer-status role="status" aria-live="polite"></p>
        <p class="vt-photo-composer__limit" data-vt-composer-limit role="status"<?= $limitReached ? '' : ' hidden' ?>><?= Html::encode($limitText) ?></p>
        <div
            class="vt-photo-composer__page vt-photo-composer__page--<?= Html::encode($width) ?>"
            data-vt-composer-page
        >
            <div class="vt-photo-composer__preview<?= empty($selectedImages) ? '' : ' vt-photo-composer__preview--' . Html::encode($mode) ?>" data-vt-composer-preview>
                <?php if ($showPreviewHeader): ?>
                    <div class="vt-section__head vt-photo-composer__header" data-vt-composer-header>
                        <div>
                            <?php if ($previewHeaderTitle !== ''): ?>
                                <h2 class="vt-section__title"><?= Html::encode($previewHeaderTitle) ?></h2>
                            <?php endif; ?>
                            <?php if ($previewHeaderSubtitle !== ''): ?>
                                <p class="vt-section__subtitle"><?= Html::encode($previewHeaderSubtitle) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (empty($selectedImages)): ?>
                    <?php if ($articleBodyHtml !== ''): ?>
                        <div class="vt-article__body vt-article-preview-body"><?= $articleBodyHtml ?></div>
                    <?php endif; ?>
                    <div class="vt-photo-composer__empty"><?= Html::encode($emptyPreviewText) ?></div>
                <?php elseif ($isArticleContext && $mode === 'classic'): ?>
                    <?php if ($articleBodyHtml !== ''): ?>
                        <div class="vt-article__body vt-article-preview-body"><?= $articleBodyHtml ?></div>
                    <?php endif; ?>
                    <?= $this->render('@vitrine/views/_article_gallery_classic', [
                        'images' => $selectedImages,
                        'previewOnly' => true,
                        'eager' => true,
                    ]) ?>
                <?php elseif ($isArticleContext && $mode !== 'text_image' && $mode !== 'text_image_frame'): ?>
                    <?php if ($articleBodyHtml !== ''): ?>
                        <div class="vt-article__body vt-article-preview-body"><?= $articleBodyHtml ?></div>
                    <?php endif; ?>
                    <?= $this->render('@vitrine/views/_gallery_media', [
                        'images' => $selectedImages,
                        'mode' => $mode,
                        'columns' => $columns,
                        'intro' => '',
                        'presentationOptions' => $presentationOptions,
                        'vellumDurationMs' => $vellumDurationMs,
                        'emptyText' => $emptyPreviewText,
                        'previewOnly' => true,
                        'eager' => true,
                    ]) ?>
                <?php else: ?>
                    <?= $this->render('@vitrine/views/_gallery_media', [
                        'images' => $selectedImages,
                        'mode' => $mode,
                        'columns' => $columns,
                        'intro' => $intro,
                        'textSide' => $textSide ?? 'left',
                        'textWidth' => $textWidth ?? 40,
                        'textBody' => $isArticleContext ? (string)$intro : null,
                        'presentationOptions' => $presentationOptions,
                        'vellumDurationMs' => $vellumDurationMs,
                        'emptyText' => $emptyPreviewText,
                        'previewOnly' => true,
                        'eager' => true,
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div data-vt-composer-inputs>
        <?php foreach ($selectedIds as $selectedId): ?>
            <input type="hidden" name="image_ids[]" value="<?= (int)$selectedId ?>" data-vt-composer-input>
        <?php endforeach; ?>
    </div>
    <?php if ($showCover): ?>
        <input type="hidden" name="cover_image_id" value="<?= (int)$coverImageId ?>" data-vt-composer-cover-input>
    <?php endif; ?>
</div>
