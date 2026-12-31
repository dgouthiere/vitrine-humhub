<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;

/* @var $idPrefix string */
/* @var $selectId string */
/* @var $presentationOptions array<string, mixed>|string|null */
/* @var $currentMode string */
/* @var $namePrefix string|null */

$idPrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$idPrefix);
$namePrefix = (string)($namePrefix ?? 'presentation_options');
$options = GalleryPresentation::normalizePresentationOptions($presentationOptions ?? []);
$currentMode = (string)$currentMode;
$showStory = $currentMode === 'story';
$showViewer = $currentMode === 'viewer';
$showFrame = $currentMode === GalleryPresentation::TEXT_IMAGE_FRAME_MODE;
$wrapperVisible = $showStory || $showViewer || $showFrame;
?>
<div
    class="row g-3 mt-1"
    data-vt-presentation-options
    data-vt-presentation-select="#<?= Html::encode(ltrim($selectId, '#')) ?>"
    <?= $wrapperVisible ? '' : 'hidden' ?>
>
    <div class="col-12" data-vt-presentation-option="story" <?= $showStory ? '' : 'hidden' ?>>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label" for="<?= Html::encode($idPrefix) ?>-story-format">Cadrage du récit</label>
                <select class="form-select" id="<?= Html::encode($idPrefix) ?>-story-format" name="<?= Html::encode($namePrefix) ?>[story_format]">
                    <?php foreach (GalleryPresentation::STORY_FORMATS as $formatKey => $formatLabel): ?>
                        <option value="<?= Html::encode($formatKey) ?>" <?= $options['story_format'] === $formatKey ? 'selected' : '' ?>>
                            <?= Html::encode($formatLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="<?= Html::encode($idPrefix) ?>-show-captions">Légendes sous les photos</label>
                <select class="form-select" id="<?= Html::encode($idPrefix) ?>-show-captions" name="<?= Html::encode($namePrefix) ?>[show_captions]">
                    <option value="1" <?= (int)$options['show_captions'] === 1 ? 'selected' : '' ?>>Affichées (titre + auteur)</option>
                    <option value="0" <?= (int)$options['show_captions'] === 0 ? 'selected' : '' ?>>Masquées</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-text mb-2">Options du mode « Récit vertical ».</div>
            </div>
        </div>
    </div>
    <div class="col-12" data-vt-presentation-option="text_image_frame" <?= $showFrame ? '' : 'hidden' ?>>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="<?= Html::encode($idPrefix) ?>-frame-ratio">Format du cadre</label>
                <select class="form-select" id="<?= Html::encode($idPrefix) ?>-frame-ratio" name="<?= Html::encode($namePrefix) ?>[frame_ratio]">
                    <?php foreach (GalleryPresentation::FRAME_RATIOS as $ratioKey => $ratioLabel): ?>
                        <option value="<?= Html::encode($ratioKey) ?>" <?= $options['frame_ratio'] === $ratioKey ? 'selected' : '' ?>>
                            <?= Html::encode($ratioLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="<?= Html::encode($idPrefix) ?>-frame-scale">Taille de l’image dans le cadre</label>
                <select class="form-select" id="<?= Html::encode($idPrefix) ?>-frame-scale" name="<?= Html::encode($namePrefix) ?>[frame_scale]">
                    <?php foreach (GalleryPresentation::frameScaleChoices() as $scaleChoice): ?>
                        <option value="<?= (int)$scaleChoice ?>" <?= (int)$options['frame_scale'] === (int)$scaleChoice ? 'selected' : '' ?>>
                            <?= (int)$scaleChoice ?> %
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-text mb-2">L’image est entièrement affichée dans le cadre, ratio d’origine conservé (jamais recadrée). « Auto » fait épouser le format de l’image au cadre.</div>
            </div>
        </div>
    </div>
    <div class="col-12" data-vt-presentation-option="viewer" <?= $showViewer ? '' : 'hidden' ?>>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label" for="<?= Html::encode($idPrefix) ?>-viewer-delay">Défilement automatique</label>
                <select class="form-select" id="<?= Html::encode($idPrefix) ?>-viewer-delay" name="<?= Html::encode($namePrefix) ?>[viewer_delay]">
                    <?php foreach (GalleryPresentation::VIEWER_DELAYS as $delayValue => $delayLabel): ?>
                        <option value="<?= (int)$delayValue ?>" <?= (int)$options['viewer_delay'] === (int)$delayValue ? 'selected' : '' ?>>
                            <?= Html::encode($delayLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7 d-flex align-items-end">
                <div class="form-text mb-2">
                    Le défilement s’interrompt au survol et au focus ; il est désactivé si l’utilisateur préfère réduire les animations. Navigation possible au clavier, au clic et par glissement.
                </div>
            </div>
        </div>
    </div>
</div>
