<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\EventPoster;

/* @var $event array<string, mixed> */
/* @var $showLink bool */
/* @var $previewOnly bool */

$previewOnly = !empty($previewOnly);
$showLink = !empty($showLink);
$eventUrl = trim((string)($event['url'] ?? ''));
$safeEventUrl = $eventUrl !== '' && !preg_match('/^\s*javascript:/i', $eventUrl) ? $eventUrl : '';
$title = trim((string)($event['title'] ?? ''));
$description = trim((string)($event['description'] ?? ''));
$fullDescription = trim((string)($event['full_description'] ?? $description));
$meta = array_filter([
    trim((string)($event['date_label'] ?? '')),
    trim((string)($event['time_label'] ?? '')),
    trim((string)($event['location'] ?? '')),
], static fn ($value) => $value !== '');
$cancelled = !empty($event['cancelled']);

$illustration = is_array($event['illustration'] ?? null) ? $event['illustration'] : null;
$illustrationUrl = is_array($illustration) ? trim((string)($illustration['url'] ?? '')) : '';
$illustrationFull = is_array($illustration) ? trim((string)($illustration['full'] ?? '')) : '';
$illustrationTitle = is_array($illustration) ? trim((string)($illustration['title'] ?? '')) : '';
$illustrationAlt = is_array($illustration) ? trim((string)($illustration['alt'] ?? '')) : '';
$hasIllustration = $illustrationUrl !== '';
$illustrationPosition = ($event['illustration_position'] ?? 'left') === 'right' ? 'right' : 'left';
$otherImages = is_array($event['other_images'] ?? null) ? $event['other_images'] : [];
$documents = is_array($event['documents'] ?? null) ? $event['documents'] : [];

$presentation = EventPoster::normalizePresentation($event['presentation'] ?? EventPoster::PRESENTATION_CLASSIC);
$textSide = GalleryPresentation::normalizeTextSide($event['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($event['text_width'] ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($event['presentation_options'] ?? []);
$isClassic = $presentation === EventPoster::PRESENTATION_CLASSIC;
$isTextImage = in_array($presentation, [GalleryPresentation::TEXT_IMAGE_MODE, GalleryPresentation::TEXT_IMAGE_FRAME_MODE], true);

$galleryImages = [];
$rawImages = $hasIllustration ? array_merge([$illustration], $otherImages) : $otherImages;
foreach ($rawImages as $image) {
    if (!is_array($image)) {
        continue;
    }
    $imageUrl = trim((string)($image['url'] ?? ''));
    if ($imageUrl === '') {
        continue;
    }
    $imageTitle = trim((string)($image['title'] ?? ''));
    $galleryImages[] = [
        'id' => (int)($image['file_id'] ?? 0),
        'file_id' => (int)($image['file_id'] ?? 0),
        'title' => $imageTitle,
        'alt' => trim((string)($image['alt'] ?? '')) ?: $imageTitle,
        'url' => $imageUrl,
        'thumb' => $imageUrl,
        'full' => trim((string)($image['full'] ?? '')) ?: $imageUrl,
    ];
}

$articleClass = 'vt-event';
if ($cancelled) {
    $articleClass .= ' vt-event--cancelled';
}
if (!$isClassic) {
    $articleClass .= ' vt-event--presentation';
} elseif ($hasIllustration) {
    $articleClass .= ' vt-event--poster vt-event--poster-' . $illustrationPosition;
}
?>
<article class="<?= Html::encode($articleClass) ?>">
    <div class="vt-event__date">
        <?= Html::encode((string)($event['date_label'] ?? '')) ?>
    </div>

    <?php if ($isClassic): ?>
        <?php if ($hasIllustration): ?>
            <?php if ($previewOnly): ?>
                <div class="vt-photo vt-event__poster">
                    <img src="<?= Html::encode($illustrationUrl) ?>" alt="<?= Html::encode($illustrationAlt !== '' ? $illustrationAlt : ($illustrationTitle !== '' ? $illustrationTitle : $title)) ?>" loading="lazy" decoding="async">
                </div>
            <?php else: ?>
                <button
                    type="button"
                    class="vt-photo vt-event__poster"
                    data-vt-lightbox
                    data-full="<?= Html::encode($illustrationFull !== '' ? $illustrationFull : $illustrationUrl) ?>"
                    data-caption="<?= Html::encode($illustrationTitle) ?>"
                    aria-label="Agrandir l’illustration : <?= Html::encode($illustrationTitle) ?>"
                >
                    <img
                        src="<?= Html::encode($illustrationUrl) ?>"
                        alt="<?= Html::encode($illustrationAlt !== '' ? $illustrationAlt : ($illustrationTitle !== '' ? $illustrationTitle : $title)) ?>"
                        loading="lazy"
                        decoding="async"
                    >
                </button>
            <?php endif; ?>
        <?php endif; ?>
        <div class="vt-event__body">
            <h2 class="vt-event__title">
                <?= Html::encode($title) ?>
                <?php if ($cancelled): ?>
                    <span class="vt-event__badge">Annulé</span>
                <?php endif; ?>
            </h2>
            <?php if (!empty($meta)): ?>
                <p class="vt-event__meta"><?= Html::encode(implode(' · ', $meta)) ?></p>
            <?php endif; ?>
            <?php if ($description !== ''): ?>
                <p class="vt-event__description"><?= nl2br(Html::encode($description)) ?></p>
            <?php endif; ?>
            <?php if ($showLink && $safeEventUrl !== ''): ?>
                <a class="vt-event__link" href="<?= Html::encode($safeEventUrl) ?>">Voir l’événement</a>
            <?php endif; ?>

            <?php if (!empty($otherImages)): ?>
                <div class="vt-event__gallery" role="group" aria-label="Autres photos de l’événement">
                    <?php foreach ($otherImages as $image): ?>
                        <?php
                        $imageUrl = trim((string)($image['url'] ?? ''));
                        if ($imageUrl === '') {
                            continue;
                        }
                        $imageFull = trim((string)($image['full'] ?? '')) ?: $imageUrl;
                        $imageTitle = trim((string)($image['title'] ?? ''));
                        $imageAlt = trim((string)($image['alt'] ?? '')) ?: $imageTitle;
                        ?>
                        <?php if ($previewOnly): ?>
                            <span class="vt-photo vt-event__gallery-item">
                                <img src="<?= Html::encode($imageUrl) ?>" alt="<?= Html::encode($imageAlt) ?>" loading="lazy" decoding="async">
                            </span>
                        <?php else: ?>
                            <button
                                type="button"
                                class="vt-photo vt-event__gallery-item"
                                data-vt-lightbox
                                data-full="<?= Html::encode($imageFull) ?>"
                                data-caption="<?= Html::encode($imageTitle) ?>"
                                aria-label="Agrandir : <?= Html::encode($imageTitle !== '' ? $imageTitle : 'photo') ?>"
                            >
                                <img src="<?= Html::encode($imageUrl) ?>" alt="<?= Html::encode($imageAlt) ?>" loading="lazy" decoding="async">
                            </button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($documents)): ?>
                <ul class="vt-event__documents" aria-label="Documents joints à l’événement">
                    <?php foreach ($documents as $document): ?>
                        <?php
                        $documentUrl = trim((string)($document['url'] ?? ''));
                        if ($documentUrl === '') {
                            continue;
                        }
                        $documentTitle = trim((string)($document['title'] ?? ''));
                        if ($documentTitle === '') {
                            $documentTitle = trim((string)($document['file_name'] ?? 'Document'));
                        }
                        $documentMeta = array_filter([
                            trim((string)($document['type_label'] ?? '')),
                            trim((string)($document['size_label'] ?? '')),
                        ], static fn ($value) => $value !== '');
                        ?>
                        <li>
                            <?php if ($previewOnly): ?>
                                <span class="vt-event__document">
                                    <span class="vt-event__document-title"><?= Html::encode($documentTitle) ?></span>
                                    <?php if (!empty($documentMeta)): ?>
                                        <span class="vt-event__document-meta">(<?= Html::encode(implode(' · ', $documentMeta)) ?>)</span>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <a class="vt-event__document" href="<?= Html::encode($documentUrl) ?>" download>
                                    <span class="vt-event__document-title"><?= Html::encode($documentTitle) ?></span>
                                    <?php if (!empty($documentMeta)): ?>
                                        <span class="vt-event__document-meta">(<?= Html::encode(implode(' · ', $documentMeta)) ?>)</span>
                                    <?php endif; ?>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="vt-event__body vt-event__body--presentation">
            <h2 class="vt-event__title">
                <?= Html::encode($title) ?>
                <?php if ($cancelled): ?>
                    <span class="vt-event__badge">Annulé</span>
                <?php endif; ?>
            </h2>
            <?php if (!empty($meta)): ?>
                <p class="vt-event__meta"><?= Html::encode(implode(' · ', $meta)) ?></p>
            <?php endif; ?>

            <?php if (!$isTextImage && $fullDescription !== ''): ?>
                <p class="vt-event__description"><?= nl2br(Html::encode($fullDescription)) ?></p>
            <?php endif; ?>

            <?php if (!empty($galleryImages)): ?>
                <div class="vt-event__presentation-media">
                    <?= $this->render('@vitrine/views/_gallery_media', [
                        'images' => $galleryImages,
                        'mode' => $presentation,
                        'columns' => 3,
                        'intro' => '',
                        'textSide' => $textSide,
                        'textWidth' => $textWidth,
                        'textBody' => $isTextImage ? $fullDescription : null,
                        'presentationOptions' => $presentationOptions,
                        'vellumDurationMs' => 1100,
                        'emptyText' => '',
                        'previewOnly' => $previewOnly,
                        'eager' => false,
                    ]) ?>
                </div>
            <?php elseif ($isTextImage && $fullDescription !== ''): ?>
                <p class="vt-event__description"><?= nl2br(Html::encode($fullDescription)) ?></p>
            <?php endif; ?>

            <?php if ($showLink && $safeEventUrl !== ''): ?>
                <?php if ($previewOnly): ?>
                    <span class="vt-event__link">Voir l’événement</span>
                <?php else: ?>
                    <a class="vt-event__link" href="<?= Html::encode($safeEventUrl) ?>">Voir l’événement</a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($documents)): ?>
                <ul class="vt-event__documents" aria-label="Documents joints à l’événement">
                    <?php foreach ($documents as $document): ?>
                        <?php
                        $documentUrl = trim((string)($document['url'] ?? ''));
                        if ($documentUrl === '') {
                            continue;
                        }
                        $documentTitle = trim((string)($document['title'] ?? ''));
                        if ($documentTitle === '') {
                            $documentTitle = trim((string)($document['file_name'] ?? 'Document'));
                        }
                        $documentMeta = array_filter([
                            trim((string)($document['type_label'] ?? '')),
                            trim((string)($document['size_label'] ?? '')),
                        ], static fn ($value) => $value !== '');
                        ?>
                        <li>
                            <?php if ($previewOnly): ?>
                                <span class="vt-event__document">
                                    <span class="vt-event__document-title"><?= Html::encode($documentTitle) ?></span>
                                    <?php if (!empty($documentMeta)): ?>
                                        <span class="vt-event__document-meta">(<?= Html::encode(implode(' · ', $documentMeta)) ?>)</span>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <a class="vt-event__document" href="<?= Html::encode($documentUrl) ?>" download>
                                    <span class="vt-event__document-title"><?= Html::encode($documentTitle) ?></span>
                                    <?php if (!empty($documentMeta)): ?>
                                        <span class="vt-event__document-meta">(<?= Html::encode(implode(' · ', $documentMeta)) ?>)</span>
                                    <?php endif; ?>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</article>
