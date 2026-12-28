<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\MemberService;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $series \humhub\modules\vitrine\models\MemberSeries */
/* @var $taggedImages array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $isAdmin bool */
/* @var $idPrefix string */

$currentDisplay = GalleryPresentation::normalize((string)($series->display_mode ?: 'row'), 'row');
$introValue = (string)$series->intro;
$textSide = GalleryPresentation::normalizeTextSide($series->text_side ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($series->text_width ?? null);
$seriesPresentationOptions = GalleryPresentation::normalizePresentationOptions($series->presentation_options ?? null);
$showTextImage = $currentDisplay === GalleryPresentation::TEXT_IMAGE_MODE;
$seriesCatalog = MemberService::seriesDisplayOptions();
$selectedPresentationDescription = (string)($seriesCatalog[$currentDisplay]['description'] ?? '');
$idPrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$idPrefix);
?>
<div class="mb-3">
    <label class="form-label" for="<?= Html::encode($idPrefix) ?>-title">Titre de la série</label>
    <input type="text" class="form-control" id="<?= Html::encode($idPrefix) ?>-title" name="title" value="<?= Html::encode((string)$series->title) ?>" maxlength="255" required>
</div>

<div class="row g-3 mt-1 vt-presentation-row">
    <div class="col-md-3">
        <label class="form-label" for="<?= Html::encode($idPrefix) ?>-display">Présentation</label>
        <select class="form-select" id="<?= Html::encode($idPrefix) ?>-display" name="display_mode">
            <?php foreach ($seriesCatalog as $modeKey => $modeOption): ?>
                <option
                    value="<?= Html::encode($modeKey) ?>"
                    title="<?= Html::encode($modeOption['description']) ?>"
                    <?= $currentDisplay === $modeKey ? 'selected' : '' ?>
                >
                    <?= Html::encode($modeOption['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-9">
        <div class="form-label d-none d-md-block" aria-hidden="true">&nbsp;</div>
        <div class="vt-presentation-help" data-vt-presentation-help-for="#<?= Html::encode($idPrefix) ?>-display" role="note" aria-live="polite"><?= Html::encode($selectedPresentationDescription) ?></div>
    </div>
</div>

<div
    class="row g-3 mt-1"
    data-vt-text-image-controls
    data-vt-presentation-select="#<?= Html::encode($idPrefix) ?>-display"
    <?= $showTextImage ? '' : 'hidden' ?>
>
    <div class="col-md-3">
        <label class="form-label" for="<?= Html::encode($idPrefix) ?>-text-side">Position du texte</label>
        <select class="form-select" id="<?= Html::encode($idPrefix) ?>-text-side" name="text_side">
            <?php foreach (GalleryPresentation::textSideOptions() as $sideKey => $sideLabel): ?>
                <option value="<?= Html::encode($sideKey) ?>" <?= $textSide === $sideKey ? 'selected' : '' ?>>
                    <?= Html::encode($sideLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-7">
        <div class="vt-range-inline">
            <label class="form-label" for="<?= Html::encode($idPrefix) ?>-text-width">
                Largeur de la colonne texte <span data-vt-text-width-output><?= (int)$textWidth ?> %</span>
            </label>
            <input
                type="range"
                class="form-range"
                id="<?= Html::encode($idPrefix) ?>-text-width"
                name="text_width"
                min="<?= GalleryPresentation::MIN_TEXT_WIDTH ?>"
                max="<?= GalleryPresentation::MAX_TEXT_WIDTH ?>"
                step="5"
                value="<?= (int)$textWidth ?>"
                data-vt-text-width-input
            >
        </div>
    </div>
</div>

<?= $this->render('@vitrine/views/_presentation_option_fields', [
    'idPrefix' => $idPrefix,
    'selectId' => $idPrefix . '-display',
    'presentationOptions' => $seriesPresentationOptions,
    'currentMode' => $currentDisplay,
]) ?>

<div class="mb-3 mt-3">
    <label class="form-label" for="<?= Html::encode($idPrefix) ?>-intro">Introduction de la série (optionnelle)</label>
    <textarea class="form-control" id="<?= Html::encode($idPrefix) ?>-intro" name="intro" rows="3" maxlength="1000" placeholder="Quelques mots sur la série, son intention, le lieu ou la démarche…"><?= Html::encode($introValue) ?></textarea>
    <div class="form-text">Affichée sur la carte de la série, glissée entre les photos du style « Éditorial / Bento », ou dans la colonne texte du style « Texte + images ». 1000 caractères maximum.</div>
</div>
