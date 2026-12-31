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
/* @var $seriesList \humhub\modules\vitrine\models\MemberSeries[] */
/* @var $isNew bool */
/* @var $composerImages array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $maxPhotos int */
/* @var $errors string[] */

VitrineAsset::register($this);
VitrineComposerAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$embed = !empty($embed);
$embedParams = $embed ? ['embed' => 1] : [];
$actionUrl = $isNew
    ? Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id], $embedParams))
    : Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id, 'series' => (int)$series->id], $embedParams));
$memberUrl = Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $embedParams));
$selectedIds = array_map('intval', (array)$selectedIds);
$effectiveDisplay = GalleryPresentation::normalize((string)($series->display_mode ?: 'row'), 'row');
$textSide = GalleryPresentation::normalizeTextSide($series->text_side ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($series->text_width ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($series->presentation_options ?? null);
$idPrefix = 'vt-admin-series';
$seriesList = isset($seriesList) && is_array($seriesList) ? $seriesList : [];
$memberName = $profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id;
$previewTargetId = $embed ? $idPrefix . '-preview-slot' : '';

$composerConfig = [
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
];
if ($embed) {
    $composerConfig['previewTargetSelector'] = '#' . $previewTargetId;
}
$composerHtml = PhotoComposer::widget($composerConfig);

$fieldsParams = [
    'profile' => $profile,
    'series' => $series,
    'taggedImages' => $composerImages,
    'selectedIds' => $selectedIds,
    'isAdmin' => true,
    'idPrefix' => $idPrefix,
    'workbench' => $embed,
];
?>
<?php if ($embed): ?>
    <?php $this->params['vtEmbedWorkbench'] = true; ?>
    <div class="vt-admin vt-embed-admin vt-embed-workbench">
        <form method="post" action="<?= Html::encode($actionUrl) ?>" class="vt-embed-series-form">
            <?= $csrf ?>
            <div class="vtw vtw-series">
                <aside class="vtw-list" aria-label="Séries du membre">
                    <div class="vtw-list-head">
                        <a class="vtw-list-back" href="<?= Html::encode($memberUrl) ?>">&larr; <?= Html::encode($memberName) ?></a>
                        <h3 class="vtw-list-title">Séries <span class="vtb-src-count"><?= count($seriesList) ?></span></h3>
                        <div class="vtw-list-sub">Détails de la sous-section membre</div>
                    </div>
                    <div class="vtw-list-scroll">
                        <?php foreach ($seriesList as $memberSeries): ?>
                            <?php $isActiveSeries = !$isNew && (int)$memberSeries->id === (int)$series->id; ?>
                            <a class="vtw-item<?= $isActiveSeries ? ' is-active' : '' ?>" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id, 'series' => (int)$memberSeries->id], $embedParams))) ?>"<?= $isActiveSeries ? ' aria-current="page"' : '' ?>>
                                <span class="vtw-item-title"><?= Html::encode((string)$memberSeries->title ?: 'Série sans titre') ?></span>
                                <span class="vtw-item-meta"><?= Html::encode(MemberService::seriesDisplayLabel((string)$memberSeries->display_mode)) ?> · <?= count($memberSeries->photos) ?> photo(s)</span>
                            </a>
                        <?php endforeach; ?>
                        <?php if ($isNew): ?>
                            <span class="vtw-item is-active">
                                <span class="vtw-item-title">Nouvelle série</span>
                                <span class="vtw-item-meta">Non enregistrée</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="vtw-list-foot">
                        <?php if (count($seriesList) < MemberService::maxSeries()): ?>
                            <a class="btn btn-sm btn-light w-100" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id], $embedParams))) ?>">+ Nouvelle série</a>
                        <?php else: ?>
                            <span class="text-body-secondary small">Nombre maximum de séries atteint.</span>
                        <?php endif; ?>
                    </div>
                </aside>

                <section class="vtw-preview" aria-label="Aperçu de la série">
                    <div class="vtw-preview-head">
                        <div>
                            <h2 class="vtw-preview-title"><?= Html::encode($series->title ?: ($isNew ? 'Nouvelle série' : 'Série sans titre')) ?></h2>
                            <div class="vtw-preview-meta">Détail · série de <?= Html::encode($memberName) ?></div>
                        </div>
                    </div>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 px-3 small">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= Html::encode($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <div class="vtw-preview-label"><span>Aperçu public de la série</span></div>
                    <div class="vtw-preview-canvas vtw-series-preview-slot" id="<?= Html::encode($previewTargetId) ?>"></div>
                </section>

                <aside class="vtw-settings" aria-label="Réglages de la série" data-vtw-tab-scope>
                    <div class="vtw-tabs" role="tablist" aria-label="Réglages de la série">
                        <button type="button" class="vtw-tab is-active" role="tab" aria-selected="true" data-vtw-tab="presentation">Présentation</button>
                        <button type="button" class="vtw-tab" role="tab" aria-selected="false" data-vtw-tab="photos">Photos (<?= count($selectedIds) ?>)</button>
                    </div>
                    <div data-vtw-panel="presentation">
                        <?= $this->render('@vitrine/views/member/_series_form_fields', $fieldsParams) ?>
                        <div class="mt-3 d-flex flex-wrap gap-2 vt-series-actions">
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer la série</button>
                            <a class="btn btn-light btn-sm" href="<?= Html::encode($memberUrl) ?>">Annuler</a>
                        </div>
                    </div>
                    <div data-vtw-panel="photos" hidden>
                        <?= $composerHtml ?>
                    </div>
                </aside>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="vt-admin">
        <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>
        <?= $this->render('_member_return_banner', ['profile' => $profile]) ?>
        <div class="vt-admin-toolbar">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a class="btn btn-sm btn-light" href="<?= Html::encode($memberUrl) ?>">
                    &larr; Profil de <?= Html::encode($memberName) ?>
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
                <span class="text-body-secondary small ms-2">pour <?= Html::encode($memberName) ?></span>
            </div>
            <div class="panel-body">
                <form method="post" action="<?= Html::encode($actionUrl) ?>">
                    <?= $csrf ?>
                    <?= $this->render('@vitrine/views/member/_series_form_fields', $fieldsParams) ?>
                    <?= $composerHtml ?>
                    <div class="mt-4 d-flex flex-wrap gap-2 vt-series-actions">
                        <button type="submit" class="btn btn-primary">Enregistrer la série</button>
                        <a class="btn btn-light" href="<?= Html::encode($memberUrl) ?>">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
