<?php

use humhub\helpers\Html;

/* @var $images array<int, array<string, mixed>> */
/* @var $previewOnly bool */
/* @var $eager bool */

$previewOnly = !empty($previewOnly);
$eager = !empty($eager);
?>
<div class="vt-article__gallery<?= $previewOnly ? ' vt-article__gallery--preview' : '' ?>">
    <?php foreach ($images as $image): ?>
        <?php
        $imageWidth = (int)($image['width'] ?? 0);
        $imageHeight = (int)($image['height'] ?? 0);
        $imageRatio = $imageWidth > 0 && $imageHeight > 0
            ? $imageWidth / $imageHeight
            : (float)($image['ratio'] ?? 0);
        if ($imageRatio <= 0) {
            $imageRatio = 4 / 3;
        }
        $imageTitle = (string)($image['title'] ?? '');
        $imageAuthor = trim((string)($image['author'] ?? ''));
        $imageAlt = (string)($image['alt'] ?? $imageTitle);
        $imageSrc = (string)($image['thumb'] ?? $image['url'] ?? '');
        ?>
        <?php if ($previewOnly): ?>
            <div
                class="vt-photo vt-article__gallery-item"
                style="--vt-gallery-ratio: <?= Html::encode(number_format($imageRatio, 4, '.', '')) ?>;"
            >
                <img
                    src="<?= Html::encode($imageSrc) ?>"
                    alt="<?= Html::encode($imageAlt) ?>"
                    loading="<?= $eager ? 'eager' : 'lazy' ?>"
                    decoding="async"
                >
            </div>
        <?php else: ?>
            <button
                type="button"
                class="vt-photo vt-article__gallery-item"
                style="--vt-gallery-ratio: <?= Html::encode(number_format($imageRatio, 4, '.', '')) ?>;"
                data-vt-lightbox
                data-vt-lightbox-group="article"
                data-full="<?= Html::encode((string)($image['full'] ?? $image['url'] ?? '')) ?>"
                data-caption="<?= Html::encode($imageAuthor) ?>"
                aria-label="Agrandir la photo"
            >
                <img
                    src="<?= Html::encode($imageSrc) ?>"
                    alt="<?= Html::encode($imageAlt) ?>"
                    loading="<?= $eager ? 'eager' : 'lazy' ?>"
                    decoding="async"
                >
            </button>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
