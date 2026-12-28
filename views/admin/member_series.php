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
    ? Url::to(['/vitrine/admin/member-series', 'id' => $profile->id])
    : Url::to(['/vitrine/admin/member-series', 'id' => $profile->id, 'series' => $series->id]);
$selectedIds = array_map('intval', (array)$selectedIds);
$effectiveDisplay = GalleryPresentation::normalize((string)($series->display_mode ?: 'row'), 'row');
$textSide = GalleryPresentation::normalizeTextSide($series->text_side ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($series->text_width ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($series->presentation_options ?? null);
$idPrefix = 'vt-admin-series';
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/member', 'id' => $profile->id])) ?>">
                &larr; Profil de <?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?>
            </a>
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

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong><?= $isNew ? 'Nouvelle série' : 'Modifier la série' ?></strong>
            <span class="text-body-secondary small ms-2">pour <?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?></span>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($actionUrl) ?>">
                <?= $csrf ?>

                <?= $this->render('@vitrine/views/member/_series_form_fields', [
                    'profile' => $profile,
                    'series' => $series,
                    'taggedImages' => $composerImages,
                    'selectedIds' => $selectedIds,
                    'isAdmin' => true,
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
                    'context' => 'member_series',
                ]) ?>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer la série</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/member', 'id' => $profile->id])) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
