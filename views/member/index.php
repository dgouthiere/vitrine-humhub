<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\models\MemberProfile;
use yii\helpers\Url;

/* @var $profile MemberProfile */
/* @var $seriesData array<int, array<string, mixed>> */
/* @var $history array<int, array<string, mixed>> */
/* @var $maxSeries int */
/* @var $maxPhotos int */
/* @var $validationErrors string[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$status = (int)$profile->status;
$statusLabel = $profile->getStatusLabel();
$statusClass = $status === MemberProfile::STATUS_APPROVED
    ? 'text-bg-success'
    : ($status === MemberProfile::STATUS_SUBMITTED
        ? 'text-bg-warning'
        : ($status === MemberProfile::STATUS_REJECTED ? 'text-bg-danger' : 'text-bg-secondary'));
$portraitUrl = GalleryPhotoService::portraitUrl((int)$profile->portrait_file_id ?: null, 320);
$hasHistory = !empty($history);
?>
<div class="vt-member">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Ma page membre</h1>
            <p class="text-body-secondary mb-0">Préparez votre présentation et vos séries pour la page « Nos membres » de la vitrine.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge <?= $statusClass ?>"><?= Html::encode($statusLabel) ?></span>
            <a class="btn btn-light btn-sm" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <?php if ($status === MemberProfile::STATUS_DRAFT): ?>
        <div class="alert alert-secondary">
            <?php if ($hasHistory): ?>
                Des modifications sont en cours. La vitrine continue d’afficher votre dernière présentation validée jusqu’à la prochaine validation.
            <?php else: ?>
                Votre page membre est un brouillon : elle n’est pas encore visible sur la vitrine.
            <?php endif; ?>
        </div>
    <?php elseif ($status === MemberProfile::STATUS_SUBMITTED): ?>
        <div class="alert alert-warning">
            Votre page membre est en attente de validation par un administrateur.
            <?php if ($hasHistory): ?>
                En attendant, la vitrine affiche votre dernière présentation validée.
            <?php endif; ?>
        </div>
    <?php elseif ($status === MemberProfile::STATUS_APPROVED): ?>
        <div class="alert alert-success">
            Votre page membre est publiée sur la vitrine.
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            Votre page membre a été refusée.
            <?php if (trim((string)$profile->rejection_reason) !== ''): ?>
                <div class="mt-1"><strong>Motif :</strong> <?= nl2br(Html::encode((string)$profile->rejection_reason)) ?></div>
            <?php endif; ?>
            <?php if ($hasHistory): ?>
                <div class="mt-1">La vitrine continue d’afficher votre dernière présentation validée.</div>
            <?php endif; ?>
            Corrigez-la puis soumettez-la à nouveau.
        </div>
    <?php endif; ?>

    <?php if (in_array($status, [MemberProfile::STATUS_DRAFT, MemberProfile::STATUS_REJECTED], true) && !empty($validationErrors)): ?>
        <div class="alert alert-info">
            <strong>Pour pouvoir soumettre votre page :</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($validationErrors as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default vt-member-panel">
        <div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Mon profil</strong>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/member/appearance'])) ?>">Gérer l’apparence</a>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode(Url::to(['/vitrine/member/save-profile'])) ?>" enctype="multipart/form-data">
                <?= $csrf ?>
                <div class="row g-4">
                    <div class="col-md-3">
                        <div class="vt-member-portrait">
                            <?php if ($portraitUrl !== ''): ?>
                                <img src="<?= Html::encode($portraitUrl) ?>" alt="Ma photo d’identité" decoding="async">
                            <?php else: ?>
                                <div class="vt-member-portrait__empty">Aucune photo d’identité</div>
                            <?php endif; ?>
                        </div>
                        <label class="form-label mt-2" for="vt-member-portrait">Photo d’identité</label>
                        <input class="form-control" type="file" id="vt-member-portrait" name="portrait" accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="form-text">JPG, PNG, WEBP ou GIF — 5 Mo maximum.</div>
                        <?php if ((int)$profile->portrait_file_id > 0): ?>
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_portrait" value="1">
                                <span class="form-check-label">Supprimer la photo actuelle</span>
                            </label>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="vt-member-first-name">Prénom</label>
                                <input type="text" class="form-control" id="vt-member-first-name" name="first_name" value="<?= Html::encode((string)$profile->first_name) ?>" maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="vt-member-last-name">Nom</label>
                                <input type="text" class="form-control" id="vt-member-last-name" name="last_name" value="<?= Html::encode((string)$profile->last_name) ?>" maxlength="120">
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label" for="vt-member-bio">Présentation de vous-même (optionnel)</label>
                            <textarea class="form-control" id="vt-member-bio" name="bio" rows="5" maxlength="4000"><?= Html::encode((string)$profile->bio) ?></textarea>
                        </div>
                        <?= $this->render('_profile_links_fields', ['profile' => $profile]) ?>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Enregistrer le profil</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="panel panel-default vt-member-panel">
        <div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Mes séries photographiques</strong>
            <span class="text-body-secondary small">
                <?= count($seriesData) ?> / <?= (int)$maxSeries ?> série(s) — <?= (int)$maxPhotos ?> photos maximum par série
            </span>
        </div>
        <div class="panel-body">
            <?php if (empty($seriesData)): ?>
                <p class="text-body-secondary">Vous n’avez pas encore de série. Ajoutez-en une pour présenter vos photos.</p>
            <?php else: ?>
                <?php foreach ($seriesData as $item): ?>
                    <?php
                    $series = $item['model'];
                    $images = $item['images'];
                    ?>
                    <div class="vt-member-series-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><?= Html::encode((string)$series->title) ?></strong>
                                <span class="badge text-bg-light ms-2"><?= Html::encode(MemberService::seriesDisplayLabel((string)$series->display_mode)) ?></span>
                                <span class="text-body-secondary small ms-2"><?= count($images) ?> photo(s)</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/member/series', 'id' => $series->id])) ?>">Modifier</a>
                                <form
                                    method="post"
                                    action="<?= Html::encode(Url::to(['/vitrine/member/delete-series', 'id' => $series->id])) ?>"
                                    data-vt-confirm="Supprimer la série « <?= Html::encode((string)$series->title) ?> » ?"
                                >
                                    <?= $csrf ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </div>
                        </div>

                        <?php if (!empty($images)): ?>
                            <div class="vt-member-series-card__thumbs">
                                <?php foreach ($images as $image): ?>
                                    <?php $imgTitle = (string)($image['title'] ?? ''); ?>
                                    <button
                                        type="button"
                                        class="vt-photo"
                                        data-vt-lightbox
                                        data-full="<?= Html::encode($image['full'] ?? $image['url'] ?? '') ?>"
                                        data-caption="<?= Html::encode($imgTitle) ?>"
                                        aria-label="Agrandir : <?= Html::encode($imgTitle) ?>"
                                    >
                                        <img src="<?= Html::encode($image['thumb'] ?? $image['url'] ?? '') ?>" alt="<?= Html::encode($image['alt'] ?? $imgTitle) ?>" loading="lazy" decoding="async">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="mt-3">
                <?php if (count($seriesData) < (int)$maxSeries): ?>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/member/series'])) ?>">+ Ajouter une série</a>
                <?php else: ?>
                    <span class="text-body-secondary small">Nombre maximum de séries atteint.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (in_array($status, [MemberProfile::STATUS_DRAFT, MemberProfile::STATUS_REJECTED], true)): ?>
        <div class="panel panel-default vt-member-panel">
            <div class="panel-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <strong>Soumettre ma page membre</strong>
                    <div class="text-body-secondary small">Un administrateur vérifiera votre présentation avant sa publication.</div>
                </div>
                <form method="post" action="<?= Html::encode(Url::to(['/vitrine/member/submit'])) ?>">
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-primary">Soumettre à validation</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="panel panel-default vt-member-panel">
        <div class="panel-heading"><strong>Historique de mes présentations</strong></div>
        <div class="panel-body">
            <?php if (empty($history)): ?>
                <p class="text-body-secondary mb-0">Aucune présentation validée pour l’instant.</p>
            <?php else: ?>
                <p class="text-body-secondary small">
                    Retrouvez ici les présentations déjà publiées, pour éviter de représenter les mêmes photos.
                </p>
                <?php foreach ($history as $index => $entry): ?>
                    <?php
                    $presentation = $entry['presentation'];
                    $block = $entry['block'];
                    $seriesCount = count($block['series'] ?? []);
                    $photoCount = 0;
                    foreach (($block['series'] ?? []) as $seriesBlock) {
                        $photoCount += count($seriesBlock['images'] ?? []);
                    }
                    ?>
                    <details class="vt-member-history-entry" <?= $index === 0 ? 'open' : '' ?>>
                        <summary>
                            <strong><?= Html::encode(Yii::$app->formatter->asDatetime($presentation->created_at, 'short')) ?></strong>
                            — <?= (int)$seriesCount ?> série(s), <?= (int)$photoCount ?> photo(s)
                            <?php if ($index === 0): ?>
                                <span class="badge text-bg-success ms-1">Affichée sur la vitrine</span>
                            <?php else: ?>
                                <span class="badge text-bg-light ms-1">Ancienne présentation</span>
                            <?php endif; ?>
                        </summary>
                        <div class="vt-member-history-entry__content">
                            <?= $this->render('_block', ['member' => $block]) ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
