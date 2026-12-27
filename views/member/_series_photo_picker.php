<?php

use humhub\helpers\Html;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $series \humhub\modules\vitrine\models\MemberSeries */
/* @var $taggedImages array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $historyUsage array<int, array{date: string, series: string}> */
/* @var $maxPhotos int */
/* @var $idPrefix string */

$imageMap = [];
foreach ($taggedImages as $image) {
    $imageId = (int)($image['id'] ?? 0);
    if ($imageId > 0) {
        $imageMap[$imageId] = $image;
    }
}

$orderedSelectedIds = [];
foreach ((array)$selectedIds as $selectedId) {
    $selectedId = (int)$selectedId;
    if ($selectedId > 0 && isset($imageMap[$selectedId]) && !in_array($selectedId, $orderedSelectedIds, true)) {
        $orderedSelectedIds[] = $selectedId;
    }
}

$explicitCoverId = (int)$series->cover_image_id;
if ($explicitCoverId <= 0 || !in_array($explicitCoverId, $orderedSelectedIds, true)) {
    $explicitCoverId = 0;
}
$effectiveCoverId = $explicitCoverId > 0 ? $explicitCoverId : ($orderedSelectedIds[0] ?? 0);
$effectiveCoverTitle = $effectiveCoverId > 0 ? (string)($imageMap[$effectiveCoverId]['title'] ?? '') : '';
$idPrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$idPrefix);

/**
 * @param array<string, mixed> $image
 */
$renderCard = static function (array $image, int $initialIndex, bool $checked) use ($historyUsage, $idPrefix, $orderedSelectedIds, $explicitCoverId, $effectiveCoverId): string {
    $imageId = (int)($image['id'] ?? 0);
    $imageTitle = (string)($image['title'] ?? '');
    $galleryTitle = (string)($image['gallery_title'] ?? '');
    $alt = (string)($image['alt'] ?? $imageTitle);
    $usage = $historyUsage[$imageId] ?? null;
    $isEffectiveCover = $checked && $imageId === $effectiveCoverId;
    $isExplicitCover = $imageId === $explicitCoverId;
    $cardClasses = 'vt-picker-card' . ($checked ? ' is-selected vt-picker-card--row' : '');
    $html = '<article class="' . Html::encode($cardClasses) . '" data-vt-picker-card data-image-id="' . $imageId . '" data-vt-initial-index="' . $initialIndex . '"'
        . ' data-vt-photo-filter-candidate="' . ($checked ? '0' : '1') . '"'
        . ' data-vt-author-id="' . (int)($image['author_id'] ?? 0) . '"'
        . ' data-vt-color="' . Html::encode((string)($image['color_mode'] ?? 'color')) . '"'
        . ' data-vt-format="' . Html::encode((string)($image['format'] ?? '')) . '">';
    $html .= '<input type="hidden" name="image_ids[]" value="' . $imageId . '" data-vt-photo-input' . ($checked ? '' : ' disabled') . '>';
    $html .= '<div class="vt-picker-card__top">';
    $html .= '<span class="vt-picker-card__handle vt-picker__js-only" data-vt-drag-handle title="Glisser pour réordonner" aria-hidden="true"><i></i><i></i><i></i></span>';
    $html .= '<span class="visually-hidden" data-vt-order-label></span>';
    $html .= '</div>';
    $html .= '<div class="vt-picker-card__media">';
    $html .= '<img src="' . Html::encode((string)($image['thumb'] ?? $image['url'] ?? '')) . '" alt="' . Html::encode($alt) . '" loading="lazy" draggable="false">';
    $html .= '<span class="vt-picker-card__badge" data-vt-cover-badge' . ($isEffectiveCover ? '' : ' hidden') . '>' . Html::encode($isExplicitCover ? 'Couverture' : 'Couverture par défaut') . '</span>';
    $html .= '</div>';
    $html .= '<div class="vt-picker-card__body">';
    $html .= '<strong class="vt-picker-card__title" data-vt-photo-title>' . Html::encode($imageTitle) . '</strong>';
    if ($galleryTitle !== '') {
        $html .= '<span class="vt-picker-card__meta">' . Html::encode($galleryTitle) . '</span>';
    }
    if ($usage !== null) {
        $html .= '<em class="vt-picker-card__history">Déjà présentée le ' . Html::encode(Yii::$app->formatter->asDate($usage['date'], 'short'));
        if (($usage['series'] ?? '') !== '') {
            $html .= ' (' . Html::encode((string)$usage['series']) . ')';
        }
        $html .= '</em>';
    }
    $html .= '<button type="button" class="vt-picker-card__add" data-vt-pick-add aria-label="' . Html::encode('Ajouter ' . $imageTitle . ' à la série') . '">+ Ajouter</button>';
    $html .= '</div>';
    $html .= '<div class="vt-picker-card__actions vt-picker__js-only">';
    $html .= '<button type="button" class="vt-picker-card__star' . ($isEffectiveCover ? ' is-active' : '') . '" data-vt-cover-toggle aria-pressed="' . ($isEffectiveCover ? 'true' : 'false') . '" title="' . Html::encode($isEffectiveCover ? 'Photo de couverture — cliquer pour revenir à la première photo' : 'Définir comme couverture') . '" aria-label="Définir comme couverture de la série">★</button>';
    $html .= '<button type="button" class="vt-picker-card__move" data-vt-move-up title="Monter dans l’ordre" aria-label="Monter la photo">↑</button>';
    $html .= '<button type="button" class="vt-picker-card__move" data-vt-move-down title="Descendre dans l’ordre" aria-label="Descendre la photo">↓</button>';
    $html .= '<button type="button" class="vt-picker-card__remove" data-vt-pick-remove title="Retirer de la série" aria-label="' . Html::encode('Retirer ' . $imageTitle . ' de la série') . '">× Retirer</button>';
    $html .= '</div>';
    $html .= '</article>';

    return $html;
};
?>
<div
    class="vt-series-picker"
    data-vt-series-picker
    data-vt-photo-filter-root
    data-vt-max-photos="<?= (int)$maxPhotos ?>"
    data-vt-id-prefix="<?= Html::encode($idPrefix) ?>"
>
    <input type="hidden" name="cover_image_id" value="<?= $explicitCoverId > 0 ? (int)$explicitCoverId : '' ?>" data-vt-cover-input>

    <?= $this->render('@vitrine/views/_photo_filter_controls', [
        'images' => $taggedImages,
        'idPrefix' => $idPrefix . '-picker',
    ]) ?>

    <div class="vt-series-picker__zones">
        <section class="vt-series-picker__zone vt-series-picker__zone--selected" aria-labelledby="<?= Html::encode($idPrefix) ?>-selected-title">
            <div class="vt-series-picker__zone-head">
                <div>
                    <h5 class="vt-series-picker__zone-title" id="<?= Html::encode($idPrefix) ?>-selected-title">Photos de la série</h5>
                    <p class="vt-series-picker__zone-help">Dans l’ordre d’affichage. Glissez les cartes par la poignée pour les réordonner.</p>
                </div>
                <span class="vt-series-picker__count" data-vt-selected-count><?= count($orderedSelectedIds) ?> / <?= (int)$maxPhotos ?></span>
            </div>
            <div class="vt-series-picker__list vt-series-picker__list--selected" data-vt-picker-zone="selected">
                <?php foreach ($orderedSelectedIds as $index => $selectedId): ?>
                    <?= $renderCard($imageMap[$selectedId], (int)$index, true) ?>
                <?php endforeach; ?>
            </div>
            <p class="vt-empty vt-series-picker__empty" data-vt-selected-empty<?= empty($orderedSelectedIds) ? '' : ' hidden' ?>>Aucune photo sélectionnée pour le moment. Cliquez sur « + Ajouter » dans « Photos disponibles » pour l’ajouter à la série.</p>
        </section>

        <section class="vt-series-picker__zone" aria-labelledby="<?= Html::encode($idPrefix) ?>-available-title">
            <div class="vt-series-picker__zone-head">
                <div>
                    <h5 class="vt-series-picker__zone-title" id="<?= Html::encode($idPrefix) ?>-available-title">Photos disponibles</h5>
                    <p class="vt-series-picker__zone-help">Cliquez sur « + Ajouter » pour ajouter une photo à la fin de la série.</p>
                </div>
            </div>
            <div class="vt-series-picker__list vt-series-picker__list--available" data-vt-picker-zone="available">
                <?php foreach ($taggedImages as $index => $image): ?>
                    <?php
                    $imageId = (int)($image['id'] ?? 0);
                    if ($imageId <= 0 || in_array($imageId, $orderedSelectedIds, true)) {
                        continue;
                    }
                    ?>
                    <?= $renderCard($image, (int)$index, false) ?>
                <?php endforeach; ?>
            </div>
            <p class="vt-empty vt-series-picker__empty" data-vt-available-empty<?= (count($imageMap) > count($orderedSelectedIds)) ? ' hidden' : '' ?>>Toutes les photos disponibles sont déjà dans la série.</p>
        </section>
    </div>

    <div class="vt-series-picker__summary" data-vt-cover-summary aria-live="polite">
        <span class="vt-series-picker__summary-text" data-vt-cover-text>
            <?php if ($effectiveCoverId > 0): ?>
                Couverture : « <?= Html::encode($effectiveCoverTitle) ?> » <?= $explicitCoverId > 0 ? '(choisie)' : '(par défaut : première photo)' ?>
            <?php else: ?>
                Aucune photo sélectionnée : la première photo servira de couverture par défaut.
            <?php endif; ?>
        </span>
        <button type="button" class="btn btn-sm btn-light vt-picker__js-only" data-vt-cover-reset<?= $explicitCoverId > 0 ? '' : ' hidden' ?>>Revenir à la première photo</button>
    </div>
    <div class="form-text">
        La photo de couverture est signalée par une étoile : cliquez sur l’étoile d’une photo pour la choisir, ou laissez la première photo par défaut. Si la photo de couverture est retirée de la série, la première photo restante prend automatiquement le relais.
    </div>
</div>
