<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\assets\VitrineComposerAsset;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\widgets\PhotoComposer;
use yii\helpers\Url;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $series \humhub\modules\vitrine\models\MemberSeries */
/* @var $isNew bool */
/* @var $composerImages array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $maxPhotos int */
/* @var $errors string[] */

VitrineAsset::register($this);
VitrineComposerAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$actionUrl = $isNew
    ? Url::to(['/vitrine/member/series'])
    : Url::to(['/vitrine/member/series', 'id' => $series->id]);
$selectedIds = array_map('intval', (array)$selectedIds);
$effectiveDisplay = GalleryPresentation::normalize((string)($series->display_mode ?: 'row'), 'row');
$textSide = GalleryPresentation::normalizeTextSide($series->text_side ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($series->text_width ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($series->presentation_options ?? null);
$idPrefix = 'vt-series';
?>
<div class="vt-member">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/member/index'])) ?>">&larr; Ma page membre</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default vt-member-panel">
        <div class="panel-heading">
            <strong><?= $isNew ? 'Nouvelle série' : 'Modifier la série' ?></strong>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($actionUrl) ?>">
                <?= $csrf ?>

                <?= $this->render('_series_form_fields', [
                    'profile' => $profile,
                    'series' => $series,
                    'taggedImages' => $composerImages,
                    'selectedIds' => $selectedIds,
                    'isAdmin' => false,
                    'idPrefix' => $idPrefix,
                ]) ?>

                <?= PhotoComposer::widget([
                    'idPrefix' => $idPrefix . '-composer',
                    'selectedIds' => $selectedIds,
                    'images' => $composerImages,
                    'mode' => $effectiveDisplay,
                    'defaultMode' => $effectiveDisplay,
                    'columns' => 3,
                    'maxPhotos' => (int)$maxPhotos,
                    'showCover' => true,
                    'coverImageId' => (int)($series->cover_image_id ?: 0),
                    'intro' => (string)$series->intro,
                    'textSide' => $textSide,
                    'textWidth' => $textWidth,
                    'presentationOptions' => $presentationOptions,
                    'vellumDurationMs' => MemberService::normalizeVellumDuration($profile->vellum_duration_ms),
                    'modeInputSelector' => '#' . $idPrefix . '-display',
                    'introInputSelector' => '#' . $idPrefix . '-intro',
                    'textSideInputSelector' => '#' . $idPrefix . '-text-side',
                    'textWidthInputSelector' => '#' . $idPrefix . '-text-width',
                    'storyFormatInputSelector' => '#' . $idPrefix . '-story-format',
                    'showCaptionsInputSelector' => '#' . $idPrefix . '-show-captions',
                    'viewerDelayInputSelector' => '#' . $idPrefix . '-viewer-delay',
                    'frameRatioInputSelector' => '#' . $idPrefix . '-frame-ratio',
                    'frameRatio' => (string)($presentationOptions['frame_ratio'] ?? GalleryPresentation::DEFAULT_FRAME_RATIO),
                    'frameScaleInputSelector' => '#' . $idPrefix . '-frame-scale',
                    'frameScale' => (int)($presentationOptions['frame_scale'] ?? GalleryPresentation::DEFAULT_FRAME_SCALE),
                    'context' => 'member_series',
                ]) ?>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer la série</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/member/index'])) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
