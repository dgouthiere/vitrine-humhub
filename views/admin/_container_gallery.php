<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineComposerAsset;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\widgets\PhotoComposer;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */
/* @var $images array<int, array<string, mixed>> */
/* @var $selectedIds int[] */

VitrineComposerAsset::register($this);

$width = in_array($settings['width'] ?? 'wide', ['normal', 'wide'], true) ? ($settings['width'] ?? 'wide') : 'wide';
$display = GalleryPresentation::normalize($settings['display'] ?? $settings['display_mode'] ?? 'masonry');
$columns = (int)($settings['columns'] ?? 3);
$columns = in_array($columns, [2, 3, 4], true) ? $columns : 3;
$selectedIds = array_map('intval', (array)$selectedIds);
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$textSide = GalleryPresentation::normalizeTextSide($settings['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($settings['text_width'] ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($settings['presentation_options'] ?? []);
$presentationCatalog = GalleryPresentation::options();
$selectedPresentationDescription = (string)($presentationCatalog[$display]['description'] ?? '');
?>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="vt-gallery-title">Titre de la section (optionnel)</label>
        <input type="text" class="form-control" id="vt-gallery-title" name="title" value="<?= Html::encode((string)($content['title'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="vt-gallery-subtitle">Sous-titre / note éditoriale / texte latéral (optionnel)</label>
        <input type="text" class="form-control" id="vt-gallery-subtitle" name="subtitle" value="<?= Html::encode($subtitle) ?>">
    </div>
</div>

<div class="row g-3 mt-1 vt-presentation-row">
    <div class="col-md-2">
        <label class="form-label" for="vt-gallery-display">Présentation</label>
        <select class="form-select" id="vt-gallery-display" name="display">
            <?php foreach ($presentationCatalog as $modeKey => $modeOption): ?>
                <option
                    value="<?= Html::encode($modeKey) ?>"
                    title="<?= Html::encode($modeOption['description']) ?>"
                    <?= $display === $modeKey ? 'selected' : '' ?>
                >
                    <?= Html::encode($modeOption['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-10">
        <div class="form-label d-none d-md-block" aria-hidden="true">&nbsp;</div>
        <div class="vt-presentation-help" data-vt-presentation-help-for="#vt-gallery-display" role="note" aria-live="polite"><?= Html::encode($selectedPresentationDescription) ?></div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-2">
        <label class="form-label" for="vt-gallery-columns">Colonnes (mosaïque)</label>
        <select class="form-select" id="vt-gallery-columns" name="columns">
            <?php foreach ([2, 3, 4] as $count): ?>
                <option value="<?= $count ?>" <?= $columns === $count ? 'selected' : '' ?>><?= $count ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="vt-gallery-width">Largeur</label>
        <select class="form-select" id="vt-gallery-width" name="width">
            <option value="normal" <?= $width === 'normal' ? 'selected' : '' ?>>Normale</option>
            <option value="wide" <?= $width === 'wide' ? 'selected' : '' ?>>Large</option>
        </select>
    </div>
    <div class="col-md-8 d-flex align-items-end">
        <div class="form-text mb-2">
            Tous les modes utilisent le même rendu que le site public. La sélection des photos reste manuelle.
        </div>
    </div>
</div>

<div
    class="row g-3 mt-1"
    data-vt-text-image-controls
    data-vt-presentation-select="#vt-gallery-display"
    <?= $display === 'text_image' ? '' : 'hidden' ?>
>
    <div class="col-md-2">
        <label class="form-label" for="vt-gallery-text-side">Position du texte</label>
        <select class="form-select" id="vt-gallery-text-side" name="text_side">
            <?php foreach (GalleryPresentation::textSideOptions() as $sideKey => $sideLabel): ?>
                <option value="<?= Html::encode($sideKey) ?>" <?= $textSide === $sideKey ? 'selected' : '' ?>>
                    <?= Html::encode($sideLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-5">
        <div class="vt-range-inline">
            <label class="form-label" for="vt-gallery-text-width">
                Largeur de la colonne texte <span data-vt-text-width-output><?= (int)$textWidth ?> %</span>
            </label>
            <input
                type="range"
                class="form-range"
                id="vt-gallery-text-width"
                name="text_width"
                min="<?= GalleryPresentation::MIN_TEXT_WIDTH ?>"
                max="<?= GalleryPresentation::MAX_TEXT_WIDTH ?>"
                step="5"
                value="<?= (int)$textWidth ?>"
                data-vt-text-width-input
            >
        </div>
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-text mb-2">S’applique à ce bloc en mode Texte + images ; l’image occupe le reste.</div>
    </div>
</div>

<?= $this->render('@vitrine/views/_presentation_option_fields', [
    'idPrefix' => 'vt-gallery',
    'selectId' => 'vt-gallery-display',
    'presentationOptions' => $presentationOptions,
    'currentMode' => $display,
]) ?>

<hr>

<h4 class="mb-3">Photos</h4>

<?= PhotoComposer::widget([
    'idPrefix' => 'vt-gallery-page-composer',
    'selectedIds' => $selectedIds,
    'images' => $images,
    'mode' => $display,
    'defaultMode' => 'masonry',
    'columns' => $columns,
    'width' => $width,
    'modeInputSelector' => '#vt-gallery-display',
    'columnsInputSelector' => '#vt-gallery-columns',
    'widthInputSelector' => '#vt-gallery-width',
    'introInputSelector' => '#vt-gallery-subtitle',
    'intro' => in_array($display, ['editorial', 'text_image'], true) ? $subtitle : '',
    'title' => $title,
    'subtitle' => $subtitle,
    'textSide' => $textSide,
    'textWidth' => $textWidth,
    'presentationOptions' => $presentationOptions,
    'textSideInputSelector' => '#vt-gallery-text-side',
    'textWidthInputSelector' => '#vt-gallery-text-width',
    'storyFormatInputSelector' => '#vt-gallery-story-format',
    'showCaptionsInputSelector' => '#vt-gallery-show-captions',
    'viewerDelayInputSelector' => '#vt-gallery-viewer-delay',
    'introOutsideEditorial' => false,
    'titleInputSelector' => '#vt-gallery-title',
    'context' => 'page',
]) ?>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
