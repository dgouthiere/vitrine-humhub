<?php

use humhub\modules\vitrine\components\GalleryPresentation;

/* @var $series array<string, mixed> */
/* @var $styleOptions array<string, array{label: string, description: string}> */
/* @var $vellumDurationMs int */

$images = is_array($series['images'] ?? null) ? $series['images'] : [];
$mode = GalleryPresentation::normalize($series['display_mode'] ?? 'row', 'row');
$intro = trim((string)($series['intro'] ?? ''));
$textSide = GalleryPresentation::normalizeTextSide($series['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($series['text_width'] ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($series['presentation_options'] ?? []);

echo $this->render('@vitrine/views/_gallery_media', [
    'images' => $images,
    'mode' => $mode,
    'columns' => 3,
    'intro' => $intro,
    'textSide' => $textSide,
    'textWidth' => $textWidth,
    'presentationOptions' => $presentationOptions,
    'vellumDurationMs' => (int)($vellumDurationMs ?? 1100),
    'emptyText' => 'Aucune photo dans cette série.',
]);
