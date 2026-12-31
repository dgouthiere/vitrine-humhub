<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;

/* @var $images array<int, array<string, mixed>> */
/* @var $mode string */
/* @var $columns int */
/* @var $intro string */
/* @var $textSide string */
/* @var $textWidth int */
/* @var $textBody string|null */
/* @var $textBodyHtml string|null */
/* @var $presentationOptions array<string, mixed>|string|null */
/* @var $vellumDurationMs int */
/* @var $emptyText string */
/* @var $previewOnly bool */
/* @var $eager bool */

$mode = GalleryPresentation::normalize($mode ?? 'masonry');
$columns = in_array((int)($columns ?? 3), [2, 3, 4], true) ? (int)$columns : 3;
$intro = trim((string)($intro ?? ''));
$textSide = GalleryPresentation::normalizeTextSide($textSide ?? GalleryPresentation::DEFAULT_TEXT_SIDE);
$textWidth = GalleryPresentation::normalizeTextWidth($textWidth ?? GalleryPresentation::DEFAULT_TEXT_WIDTH);
$textBody = $textBody ?? null;
$textBodyHtml = $textBodyHtml ?? null;
$presentationOptions = GalleryPresentation::normalizePresentationOptions($presentationOptions ?? []);
$vellumDurationMs = max(300, min(3000, (int)($vellumDurationMs ?? 1100)));
$images = is_array($images ?? null) ? $images : [];
$emptyText = trim((string)($emptyText ?? ''));
$previewOnly = !empty($previewOnly);
$eager = !empty($eager);

if (empty($images)) {
    echo '<p class="vt-empty">' . Html::encode($emptyText !== '' ? $emptyText : 'Aucune photo pour le moment.') . '</p>';
    return;
}

$renderPhoto = static function (array $image, string $extraClass = '', string $extraStyle = '', bool $withCaption = false, ?string $source = null) use ($previewOnly, $eager): string {
    $imgTitle = (string)($image['title'] ?? '');
    $author = (string)($image['author'] ?? '');
    $caption = trim($imgTitle . ($author !== '' ? ' - ' . $author : ''));
    $full = (string)($image['full'] ?? $image['url'] ?? $image['thumb'] ?? '');
    if ($source === null) {
        $src = (string)($image['url'] ?? $image['thumb'] ?? '');
    } elseif ($source === 'thumb') {
        $src = (string)($image['thumb'] ?? $image['url'] ?? '');
    } elseif ($source === 'full') {
        $src = (string)($image['full'] ?? $image['url'] ?? $image['thumb'] ?? '');
    } else {
        $src = (string)($image['url'] ?? $image['thumb'] ?? '');
    }
    $alt = (string)($image['alt'] ?? $imgTitle);
    $classes = trim('vt-photo ' . $extraClass);

    if ($previewOnly) {
        $attributes = ' class="' . Html::encode($classes) . '"';
        if ($extraStyle !== '') {
            $attributes .= ' style="' . Html::encode($extraStyle) . '"';
        }

        $html = '<div' . $attributes . '>';
    } else {
        $attributes = ' type="button" class="' . Html::encode($classes) . '" data-vt-lightbox'
            . ' data-full="' . Html::encode($full) . '"'
            . ' data-caption="' . Html::encode($caption) . '"'
            . ' aria-label="Agrandir : ' . Html::encode($imgTitle) . '"';

        if ($extraStyle !== '') {
            $attributes .= ' style="' . Html::encode($extraStyle) . '"';
        }

        $html = '<button' . $attributes . '>';
    }

    $html .= '<img src="' . Html::encode($src) . '" alt="' . Html::encode($alt) . '" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async"';
    if ((int)($image['width'] ?? 0) > 0 && (int)($image['height'] ?? 0) > 0) {
        $html .= ' width="' . (int)$image['width'] . '" height="' . (int)$image['height'] . '"';
    }
    $html .= '>';
    if ($withCaption && $imgTitle !== '') {
        $html .= '<span class="vt-polaroid__caption">' . Html::encode($imgTitle) . '</span>';
    }
    $html .= $previewOnly ? '</div>' : '</button>';

    return $html;
};

if ($mode === 'text_image' || $mode === 'text_image_frame') {
    $hasRichText = $textBodyHtml !== null && trim((string)$textBodyHtml) !== '';
    $sideText = $textBody !== null ? trim((string)$textBody) : $intro;
    $hasSideText = $hasRichText || $sideText !== '';
    $frameRatio = (string)($presentationOptions['frame_ratio'] ?? GalleryPresentation::DEFAULT_FRAME_RATIO);
    if (!array_key_exists($frameRatio, GalleryPresentation::FRAME_RATIOS)) {
        $frameRatio = GalleryPresentation::DEFAULT_FRAME_RATIO;
    }
    $frameScale = GalleryPresentation::normalizeFrameScale($presentationOptions['frame_scale'] ?? GalleryPresentation::DEFAULT_FRAME_SCALE);
    ?>
    <div
        class="vt-text-image vt-text-image--<?= Html::encode($hasSideText ? $textSide : 'media-only') ?>"
        style="--vt-text-width: <?= (int)$textWidth ?>%;"
    >
        <?php if ($hasSideText): ?>
            <div class="vt-text-image__text<?= ($textBody !== null || $textBodyHtml !== null) ? ' vt-article__body' : '' ?>">
                <?php if ($hasRichText): ?>
                    <div class="vt-article__rich"><?= $textBodyHtml ?></div>
                <?php elseif ($textBody !== null): ?>
                    <?= $this->render('@vitrine/views/blog/_body', ['body' => $textBody]) ?>
                <?php else: ?>
                    <p><?= nl2br(Html::encode($sideText)) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="vt-text-image__media">
            <?php if ($mode === 'text_image_frame'): ?>
                <div
                    class="vt-frame-gallery vt-frame-gallery--<?= Html::encode($frameRatio) ?>"
                    data-frame-ratio="<?= Html::encode($frameRatio) ?>"
                    data-frame-scale="<?= (int)$frameScale ?>"
                    style="--vt-frame-scale: <?= Html::encode((string)($frameScale / 100)) ?>;"
                >
                    <?php foreach ($images as $image): ?>
                        <figure class="vt-frame-gallery__frame"><?= $renderPhoto($image, 'vt-frame-gallery__photo', '', false, 'thumb') ?></figure>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="vt-masonry vt-text-image__gallery">
                    <?php foreach ($images as $image): ?>
                        <?= $renderPhoto($image, 'vt-masonry__item', '', false, 'thumb') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return;
}

if ($mode === 'story') {
    $storyFormat = $presentationOptions['story_format'] === 'fullheight' ? 'fullheight' : 'wide';
    $showCaptions = !empty($presentationOptions['show_captions']);
    ?>
    <div class="vt-story vt-story--<?= Html::encode($storyFormat) ?><?= $showCaptions ? '' : ' vt-story--no-captions' ?>">
        <?php foreach ($images as $image): ?>
            <?php
            $storyTitle = trim((string)($image['title'] ?? ''));
            $storyAuthor = trim((string)($image['author'] ?? ''));
            ?>
            <figure class="vt-story__item">
                <?= $renderPhoto($image, 'vt-story__photo', '', false, 'full') ?>
                <?php if ($showCaptions && ($storyTitle !== '' || $storyAuthor !== '')): ?>
                    <figcaption class="vt-story__caption">
                        <?php if ($storyTitle !== ''): ?><strong><?= Html::encode($storyTitle) ?></strong><?php endif; ?>
                        <?php if ($storyAuthor !== ''): ?><span><?= Html::encode($storyAuthor) ?></span><?php endif; ?>
                    </figcaption>
                <?php endif; ?>
            </figure>
        <?php endforeach; ?>
    </div>
    <?php
    return;
}

if ($mode === 'viewer') {
    $viewerDelay = (int)$presentationOptions['viewer_delay'];
    $viewerCount = count($images);
    ?>
    <div
        class="vt-viewer"
        data-vt-viewer
        data-vt-viewer-delay="<?= $viewerDelay ?>"
        tabindex="0"
        role="group"
        aria-roledescription="carrousel"
        aria-label="Visionneuse des photos"
    >
        <div class="vt-viewer__stage">
            <?php foreach ($images as $index => $image): ?>
                <?php
                $viewerTitle = trim((string)($image['title'] ?? ''));
                $viewerAuthor = trim((string)($image['author'] ?? ''));
                $viewerSrc = (string)($image['full'] ?? $image['url'] ?? $image['thumb'] ?? '');
                $viewerAlt = (string)($image['alt'] ?? $viewerTitle);
                $viewerActive = $index === 0;
                ?>
                <figure
                    class="vt-viewer__slide<?= $viewerActive ? ' is-active' : '' ?>"
                    data-vt-viewer-slide
                    <?= $viewerActive ? '' : 'hidden' ?>
                    aria-hidden="<?= $viewerActive ? 'false' : 'true' ?>"
                >
                    <img
                        src="<?= Html::encode($viewerSrc) ?>"
                        alt="<?= Html::encode($viewerAlt) ?>"
                        loading="<?= ($eager || $viewerActive) ? 'eager' : 'lazy' ?>"
                        decoding="async"
                    >
                    <?php if ($viewerTitle !== '' || $viewerAuthor !== ''): ?>
                        <figcaption>
                            <?php if ($viewerTitle !== ''): ?><strong><?= Html::encode($viewerTitle) ?></strong><?php endif; ?>
                            <?php if ($viewerAuthor !== ''): ?><span><?= Html::encode($viewerAuthor) ?></span><?php endif; ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
        <div class="vt-viewer__controls">
            <button type="button" class="vt-viewer__btn" data-vt-viewer-prev aria-label="Photo précédente">‹</button>
            <span class="vt-viewer__counter" data-vt-viewer-counter aria-live="polite">1 / <?= $viewerCount ?></span>
            <button type="button" class="vt-viewer__btn" data-vt-viewer-next aria-label="Photo suivante">›</button>
        </div>
    </div>
    <?php
    return;
}

if ($mode === 'stack') {
    ?>
    <div class="vt-stack" data-vt-stack tabindex="0" role="group" aria-label="Pile de tirages papier">
        <?php foreach ($images as $index => $image): ?>
            <?php
            $stackSeed = (int)($image['id'] ?? 0);
            if ($stackSeed <= 0) {
                $stackSeed = $index + 1;
            }
            $stackRotation = GalleryPresentation::stackRotation($stackSeed);
            $stackSrc = (string)($image['full'] ?? $image['url'] ?? $image['thumb'] ?? '');
            $stackTitle = trim((string)($image['title'] ?? ''));
            $stackAlt = (string)($image['alt'] ?? $stackTitle);
            ?>
            <figure
                class="vt-photo vt-stack__item<?= $index === 0 ? ' is-top' : '' ?>"
                data-vt-stack-item
                style="--vt-stack-rot: <?= Html::encode(number_format($stackRotation, 1, '.', '')) ?>deg; --vt-stack-depth: <?= (int)$index ?>;"
            >
                <img
                    src="<?= Html::encode($stackSrc) ?>"
                    alt="<?= Html::encode($stackAlt) ?>"
                    loading="<?= ($eager || $index === 0) ? 'eager' : 'lazy' ?>"
                    decoding="async"
                    draggable="false"
                >
            </figure>
        <?php endforeach; ?>
    </div>
    <?php
    return;
}

if ($mode === 'book') {
    $bookPages = array_chunk($images, 2);
    $bookPageCount = count($bookPages);
    ?>
    <div class="vt-book" data-vt-book tabindex="0" role="group" aria-label="Livre de photographies">
        <div class="vt-book__stage">
            <?php foreach ($bookPages as $pageIndex => $pair): ?>
                <?php
                $isSingle = count($pair) === 1;
                $pageActive = $pageIndex === 0;
                ?>
                <div
                    class="vt-book__page<?= $pageActive ? ' is-active' : '' ?><?= $isSingle ? ' vt-book__page--single' : '' ?>"
                    data-vt-book-page
                    <?= $pageActive ? '' : 'hidden' ?>
                    aria-hidden="<?= $pageActive ? 'false' : 'true' ?>"
                >
                    <div class="vt-book__spread<?= $isSingle ? ' vt-book__spread--single' : '' ?>">
                        <?php if ($isSingle): ?>
                            <div class="vt-book__leaf vt-book__leaf--left vt-book__leaf--blank" aria-hidden="true"></div>
                        <?php endif; ?>
                        <?php foreach ($pair as $leafIndex => $image): ?>
                            <?php
                            $slot = $isSingle ? 'right' : ($leafIndex === 0 ? 'left' : 'right');
                            $bookSrc = (string)($image['full'] ?? $image['url'] ?? $image['thumb'] ?? '');
                            $bookTitle = trim((string)($image['title'] ?? ''));
                            $bookAlt = (string)($image['alt'] ?? $bookTitle);
                            ?>
                            <figure class="vt-book__leaf vt-book__leaf--<?= Html::encode($slot) ?>">
                                <img
                                    src="<?= Html::encode($bookSrc) ?>"
                                    alt="<?= Html::encode($bookAlt) ?>"
                                    loading="<?= ($eager || $pageActive) ? 'eager' : 'lazy' ?>"
                                    decoding="async"
                                    draggable="false"
                                >
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="vt-book__controls">
            <button type="button" class="vt-viewer__btn" data-vt-book-prev aria-label="Page précédente">‹</button>
            <span class="vt-viewer__counter" data-vt-book-counter aria-live="polite">1 / <?= $bookPageCount ?></span>
            <button type="button" class="vt-viewer__btn" data-vt-book-next aria-label="Page suivante">›</button>
        </div>
    </div>
    <?php
    return;
}

if ($mode === 'editorial') {
    $count = count($images);
    $patterns = [
        1 => ['full'],
        2 => ['half', 'half'],
        3 => ['full', 'half', 'half'],
        4 => ['full', 'third', 'third', 'third'],
        5 => ['full', 'half', 'half', 'half', 'half'],
        6 => ['full', 'half', 'half', 'third', 'third', 'third'],
        7 => ['full', 'half', 'half', 'third', 'third', 'third', 'full'],
        8 => ['full', 'half', 'half', 'third', 'third', 'third', 'half', 'half'],
        9 => ['full', 'half', 'half', 'third', 'third', 'third', 'half', 'half', 'full'],
    ];
    $pattern = $patterns[$count] ?? [];
    if (empty($pattern)) {
        for ($i = 0; $i < $count; $i++) {
            $pattern[] = $i % 3 === 0 ? 'full' : 'half';
        }
    }
    $interludeAfter = $count >= 5 ? 2 : 0;
    ?>
    <div class="vt-editorial">
        <?php foreach ($images as $index => $image): ?>
            <?php
            $span = $pattern[$index] ?? 'half';
            $classes = 'vt-editorial__item vt-editorial__item--' . $span;
            if (
                $span === 'third'
                && ($pattern[$index - 1] ?? '') === 'third'
                && ($pattern[$index + 1] ?? '') === 'third'
            ) {
                $classes .= ' vt-editorial__item--drop';
            }
            echo $renderPhoto($image, $classes);
            ?>
            <?php if ($intro !== '' && $index === $interludeAfter): ?>
                <div class="vt-editorial__interlude" role="note"><?= nl2br(Html::encode($intro)) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php
    return;
}

if ($intro !== '') {
    echo '<p class="vt-series-intro">' . nl2br(Html::encode($intro)) . '</p>';
}

if ($mode === 'masonry'): ?>
    <div class="vt-masonry" style="--vt-columns: <?= (int)$columns ?>;">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image, 'vt-masonry__item', '', false, 'thumb') ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'grid'): ?>
    <div class="vt-grid">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image, '', '', false, 'thumb') ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'carousel'): ?>
    <div class="vt-carousel-shell" data-vt-carousel>
        <button type="button" class="vt-carousel-btn vt-carousel-btn--prev" data-vt-carousel-prev aria-label="Photos précédentes">‹</button>
        <div class="vt-carousel-track">
            <?php foreach ($images as $image): ?>
                <?= $renderPhoto($image) ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="vt-carousel-btn vt-carousel-btn--next" data-vt-carousel-next aria-label="Photos suivantes">›</button>
    </div>

<?php elseif ($mode === 'vellum'): ?>
    <?php
    $vellumCount = count($images);
    $vellumDensity = $vellumCount >= 7 ? 'dense' : ($vellumCount >= 4 ? 'medium' : 'light');
    ?>
    <div class="vt-member-series__row vt-vellum-row vt-vellum-row--<?= Html::encode($vellumDensity) ?>" data-vt-vellum style="--vt-vellum-duration: <?= (int)$vellumDurationMs ?>ms;">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image, 'vt-photo--vellum') ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'vellum_grid'): ?>
    <?php
    $vellumGridCount = count($images);
    $vellumGridCols = $vellumGridCount <= 1 ? 1 : (in_array($vellumGridCount, [2, 4], true) ? 2 : 3);
    ?>
    <div class="vt-vellum-grid vt-vellum-grid--<?= (int)$vellumGridCols ?>" data-vt-vellum style="--vt-vellum-duration: <?= (int)$vellumDurationMs ?>ms;">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image, 'vt-photo--vellum') ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'film'): ?>
    <div class="vt-film">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image, 'vt-film__frame') ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'polaroid'): ?>
    <div class="vt-polaroid-row">
        <?php foreach ($images as $index => $image): ?>
            <?= $renderPhoto($image, 'vt-polaroid', '--vt-pol-rot: ' . (((int)$index % 2 === 0) ? '-1.6' : '1.8') . 'deg;', true) ?>
        <?php endforeach; ?>
    </div>

<?php elseif ($mode === 'fan'): ?>
    <div class="vt-fan">
        <?php
        $fanCount = count($images);
        foreach ($images as $index => $image):
            $offset = (float)$index - (($fanCount - 1) / 2);
            $restRot = round($offset * 3.5, 2);
            $openRot = round($offset * 11, 2);
            $restY = round($offset * 2, 2);
            $openY = round($offset * 6, 2);
            $fanStyle = '--vt-rest-rot: ' . $restRot . 'deg; --vt-open-rot: ' . $openRot
                . 'deg; --vt-rest-y: ' . $restY . 'px; --vt-open-y: ' . $openY
                . 'px; z-index: ' . ((int)$index + 1) . ';';
        ?>
            <?= $renderPhoto($image, 'vt-fan__item', $fanStyle) ?>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <div class="vt-row">
        <?php foreach ($images as $image): ?>
            <?= $renderPhoto($image) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
