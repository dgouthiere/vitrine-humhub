<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;

/* @var $container array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$width = in_array($settings['width'] ?? 'wide', ['narrow', 'normal', 'wide'], true) ? ($settings['width'] ?? 'wide') : 'wide';
$mode = GalleryPresentation::normalize($settings['display'] ?? $settings['display_mode'] ?? 'masonry');
$columns = (int)($settings['columns'] ?? 3);
$columns = in_array($columns, [2, 3, 4], true) ? $columns : 3;
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$textSide = GalleryPresentation::normalizeTextSide($settings['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($settings['text_width'] ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($settings['presentation_options'] ?? []);
$images = is_array($content['images'] ?? null) ? $content['images'] : [];
$usesIntro = in_array($mode, ['editorial', 'text_image', 'text_image_frame'], true);
$intro = $usesIntro ? $subtitle : '';
$headSubtitle = $usesIntro ? '' : $subtitle;

$containerClass = 'vt-section vt-section--' . $width;
?>
<section class="<?= Html::encode($containerClass) ?>" data-vt-container-id="<?= (int)($container['id'] ?? 0) ?>">
    <?php if ($title !== '' || $headSubtitle !== ''): ?>
        <div class="vt-section__head">
            <div>
                <?php if ($title !== ''): ?>
                    <h2 class="vt-section__title"><?= Html::encode($title) ?></h2>
                <?php endif; ?>
                <?php if ($headSubtitle !== ''): ?>
                    <p class="vt-section__subtitle"><?= Html::encode($headSubtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?= $this->render('@vitrine/views/_gallery_media', [
        'images' => $images,
        'mode' => $mode,
        'columns' => $columns,
        'intro' => $intro,
        'textSide' => $textSide,
        'textWidth' => $textWidth,
        'presentationOptions' => $presentationOptions,
        'vellumDurationMs' => 1100,
        'emptyText' => 'Aucune photo pour le moment.',
    ]) ?>
</section>
