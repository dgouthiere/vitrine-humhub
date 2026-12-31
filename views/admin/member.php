<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberSeries;
use yii\helpers\Url;

/* @var $profile MemberProfile */
/* @var $block array<string, mixed> */
/* @var $validationErrors string[] */
/* @var $presentations MemberPresentation[] */
/* @var $seriesList MemberSeries[] */
/* @var $memberChanges array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool} */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$memberChanges = is_array($memberChanges ?? null) ? $memberChanges : ['items' => [], 'oldest_at' => null];
$status = (int)$profile->status;
$statusClass = $status === MemberProfile::STATUS_APPROVED
    ? 'text-bg-success'
    : ($status === MemberProfile::STATUS_SUBMITTED
        ? 'text-bg-warning'
        : ($status === MemberProfile::STATUS_REJECTED ? 'text-bg-danger' : 'text-bg-secondary'));
$user = $profile->user;
$canApprove = empty($validationErrors) && $status !== MemberProfile::STATUS_APPROVED;
$portraitUrl = GalleryPhotoService::portraitUrl((int)$profile->portrait_file_id ?: null, 320);
$maxSeries = MemberService::maxSeries();
$embed = !empty($embed);
$showPreview = !isset($showPreview) || $showPreview;
$embedParams = $embed ? ['embed' => 1] : [];
$memberUrl = Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $embedParams));
$appearanceUrl = Url::to(array_merge(['/vitrine/admin/member-appearance', 'id' => (int)$profile->id], $embedParams));
?>
<div class="vt-admin<?= $embed ? ' vt-embed-admin' : '' ?>">
    <?php if (!$embed): ?>
        <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>
        <?= $this->render('_member_return_banner', ['profile' => $profile, 'returnUrl' => $returnUrl ?? null]) ?>
        <div class="vt-admin-toolbar">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/members'])) ?>">← Membres</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <strong><?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?></strong>
                <?php if ($user !== null): ?>
                    <span class="text-body-secondary small">— <?= Html::encode($user->displayName) ?></span>
                <?php endif; ?>
            </span>
            <span class="badge <?= $statusClass ?>"><?= Html::encode($profile->getStatusLabel()) ?></span>
        </div>
        <div class="panel-body">
            <?php if ($status === MemberProfile::STATUS_REJECTED && trim((string)$profile->rejection_reason) !== ''): ?>
                <div class="alert alert-danger">
                    <strong>Motif du refus :</strong> <?= nl2br(Html::encode((string)$profile->rejection_reason)) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($validationErrors)): ?>
                <div class="alert alert-warning">
                    <strong>Ce profil ne peut pas être validé en l’état :</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($validationErrors as $error): ?>
                            <li><?= Html::encode($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($memberChanges['items']) && !empty($memberChanges['oldest_at']) && $profile->hasPublishedPresentation()): ?>
                <div class="alert alert-warning">
                    <?= $this->render('_unpublished_changes', [
                        'summary' => $memberChanges,
                        'hint' => 'Ces modifications ne sont pas encore visibles sur la vitrine : validez à nouveau le membre pour les publier.',
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if ($profile->submitted_at): ?>
                <p class="text-body-secondary small">
                    Dernière soumission : <?= Html::encode(Yii::$app->formatter->asDatetime($profile->submitted_at, 'short')) ?>
                </p>
            <?php endif; ?>

            <?php if ($status === MemberProfile::STATUS_SUBMITTED): ?>
                <div class="d-flex flex-wrap gap-2 align-items-start mb-4">
                    <?php if ($canApprove): ?>
                        <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/approve-member', 'id' => (int)$profile->id], $embedParams))) ?>">
                            <?= $csrf ?>
                            <button type="submit" class="btn btn-primary">Valider et publier</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/reject-member', 'id' => (int)$profile->id], $embedParams))) ?>" class="vt-admin-reject-form">
                        <?= $csrf ?>
                        <label class="form-label" for="vt-member-reject-reason">Motif du refus (optionnel)</label>
                        <textarea class="form-control" id="vt-member-reject-reason" name="reason" rows="2" maxlength="500"></textarea>
                        <button type="submit" class="btn btn-outline-danger mt-2">Refuser</button>
                    </form>
                </div>
                <?php if ($profile->hasPublishedPresentation()): ?>
                    <div class="alert alert-info">
                        Une présentation validée est déjà publiée sur la vitrine. La valider remplacera cette présentation publique ; l’ancienne restera dans l’historique du membre.
                    </div>
                <?php endif; ?>
            <?php elseif ($status === MemberProfile::STATUS_APPROVED): ?>
                <div class="alert alert-success">Ce membre est publié sur la vitrine.</div>
                <?php $hasPendingChanges = !empty($memberChanges['items']); ?>
                <?php if (empty($validationErrors)): ?>
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-4">
                        <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/approve-member', 'id' => (int)$profile->id], $embedParams))) ?>">
                            <?= $csrf ?>
                            <button type="submit" class="btn <?= $hasPendingChanges ? 'btn-primary' : 'btn-outline-primary' ?>">Republier la présentation</button>
                        </form>
                        <span class="text-body-secondary small">
                            <?php if ($hasPendingChanges): ?>
                                Publie les modifications en attente sans perdre l’historique.
                            <?php else: ?>
                                Crée une nouvelle version publiée à partir du profil actuel.
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endif; ?>
            <?php elseif ($canApprove): ?>
                <div class="d-flex flex-wrap gap-2 align-items-center mb-4">
                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/approve-member', 'id' => (int)$profile->id], $embedParams))) ?>">
                        <?= $csrf ?>
                        <button type="submit" class="btn btn-primary">Valider et publier</button>
                    </form>
                    <span class="text-body-secondary small">Vous pouvez valider directement ce profil prérempli par l’administration.</span>
                </div>
                <?php if ($profile->hasPublishedPresentation()): ?>
                    <div class="alert alert-info">
                        Une présentation validée est déjà publiée sur la vitrine. La valider remplacera cette présentation publique ; l’ancienne restera dans l’historique du membre.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="panel panel-default">
                <div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <strong>Profil du membre</strong>
                    <a class="btn btn-sm btn-light" href="<?= Html::encode($appearanceUrl) ?>">Gérer l'apparence</a>
                </div>
                <div class="panel-body">
                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-save-profile', 'id' => (int)$profile->id], $embedParams))) ?>" enctype="multipart/form-data">
                        <?= $csrf ?>
                        <div class="row g-4">
                            <div class="col-md-3">
                                <div class="vt-member-portrait">
                                    <?php if ($portraitUrl !== ''): ?>
                                        <img src="<?= Html::encode($portraitUrl) ?>" alt="Photo d’identité" decoding="async">
                                    <?php else: ?>
                                        <div class="vt-member-portrait__empty">Aucune photo d’identité</div>
                                    <?php endif; ?>
                                </div>
                                <label class="form-label mt-2" for="vt-admin-member-portrait">Photo d’identité</label>
                                <input class="form-control" type="file" id="vt-admin-member-portrait" name="portrait" accept="image/jpeg,image/png,image/webp,image/gif">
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
                                        <label class="form-label" for="vt-admin-member-first-name">Prénom</label>
                                        <input type="text" class="form-control" id="vt-admin-member-first-name" name="first_name" value="<?= Html::encode((string)$profile->first_name) ?>" maxlength="120">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="vt-admin-member-last-name">Nom</label>
                                        <input type="text" class="form-control" id="vt-admin-member-last-name" name="last_name" value="<?= Html::encode((string)$profile->last_name) ?>" maxlength="120">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label" for="vt-admin-member-bio">Présentation (optionnelle)</label>
                                    <textarea class="form-control" id="vt-admin-member-bio" name="bio" rows="4" maxlength="4000"><?= Html::encode((string)$profile->bio) ?></textarea>
                                </div>
                                <?= $this->render('@vitrine/views/member/_profile_links_fields', ['profile' => $profile]) ?>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-light">Enregistrer le profil</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="panel panel-default">
                <div class="panel-heading d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <strong>Séries du membre</strong>
                    <span class="text-body-secondary small"><?= count($seriesList) ?> / <?= (int)$maxSeries ?> série(s)</span>
                </div>
                <div class="panel-body">
                    <?php if (empty($seriesList)): ?>
                        <p class="text-body-secondary">Aucune série pour ce membre.</p>
                    <?php else: ?>
                        <?php foreach ($seriesList as $memberSeries): ?>
                            <?php
                            $seriesImages = [];
                            foreach ($memberSeries->photos as $photo) {
                                $seriesImages[] = (int)$photo->image_id;
                            }
                            $seriesImages = GalleryPhotoService::imagesByIds(
                                $seriesImages,
                                true,
                                \humhub\modules\vitrine\models\MediaUsage::TARGET_MEMBER_PAGE,
                                (int)$profile->id,
                                false,
                            );
                            ?>
                            <div class="vt-member-series-card">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <strong><?= Html::encode((string)$memberSeries->title) ?></strong>
                                        <span class="badge text-bg-light ms-2"><?= Html::encode(MemberService::seriesDisplayLabel((string)$memberSeries->display_mode)) ?></span>
                                        <span class="text-body-secondary small ms-2"><?= count($seriesImages) ?> photo(s)</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id, 'series' => (int)$memberSeries->id], $embedParams))) ?>">Modifier</a>
                                        <form
                                            method="post"
                                            action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-delete-series', 'id' => (int)$memberSeries->id], $embedParams))) ?>"
                                            data-vt-confirm="Supprimer la série « <?= Html::encode((string)$memberSeries->title) ?> » ?"
                                        >
                                            <?= $csrf ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                        </form>
                                    </div>
                                </div>
                                <?php if (!empty($seriesImages)): ?>
                                    <div class="vt-member-series-card__thumbs">
                                        <?php foreach ($seriesImages as $image): ?>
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
                        <?php if (count($seriesList) < (int)$maxSeries): ?>
                            <a class="btn btn-light" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id], $embedParams))) ?>">+ Ajouter une série</a>
                        <?php else: ?>
                            <span class="text-body-secondary small">Nombre maximum de séries atteint.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <h4 class="h5 mt-3">Aperçu de la page membre</h4>
            <?php if ($embed && !$showPreview): ?>
                <p class="text-body-secondary">Chargé à la demande pour alléger l’ouverture de la fiche.</p>
                <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id, 'preview' => 1], $embedParams))) ?>">Afficher l’aperçu de la page membre</a>
            <?php else: ?>
                <?php if ($embed): ?>
                    <p><a class="btn btn-sm btn-light" href="<?= Html::encode($memberUrl) ?>">Masquer l’aperçu</a></p>
                <?php endif; ?>
                <?php if (!empty($block)): ?>
                    <div class="vt-admin-member-preview">
                        <?= $this->render('@vitrine/views/member/_block', ['member' => $block]) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($presentations)): ?>
        <?php $latestPresentationId = (int)$profile->getPresentations()->select('id')->orderBy(['id' => SORT_DESC])->scalar(); ?>
        <div class="panel panel-default">
            <div class="panel-heading">Historique des versions publiées</div>
            <div class="panel-body">
                <ul class="vt-version-list">
                    <?php foreach ($presentations as $presentation): ?>
                        <?php
                        $summary = MemberService::presentationSummary($presentation);
                        $versionLabel = Yii::$app->formatter->asDatetime($presentation->created_at, 'short');
                        $summaryParts = [
                            $summary['series'] . ' série' . ($summary['series'] > 1 ? 's' : ''),
                            $summary['photos'] . ' photo' . ($summary['photos'] > 1 ? 's' : ''),
                        ];
                        if ($summary['has_portrait']) {
                            $summaryParts[] = 'portrait';
                        }
                        if ($summary['has_bio']) {
                            $summaryParts[] = 'bio';
                        }
                        if ($summary['links'] > 0) {
                            $summaryParts[] = $summary['links'] . ' lien' . ($summary['links'] > 1 ? 's' : '');
                        }
                        ?>
                        <li class="vt-version-row">
                            <div class="vt-version-main">
                                <div class="vt-version-date">
                                    <?= Html::encode($versionLabel) ?>
                                    <?php if ((int)$presentation->id === $latestPresentationId): ?>
                                        <span class="badge text-bg-success">Actuelle</span>
                                    <?php endif; ?>
                                </div>
                                <div class="vt-version-summary"><?= Html::encode(implode(' · ', $summaryParts)) ?></div>
                            </div>
                            <?php if ((int)$presentation->id !== $latestPresentationId): ?>
                                <div class="vt-version-actions">
                                    <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-presentation', 'id' => (int)$profile->id, 'presentation' => (int)$presentation->id], $embedParams))) ?>">Voir cette version</a>
                                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/restore-member-presentation', 'id' => (int)$profile->id, 'presentation' => (int)$presentation->id], $embedParams))) ?>" data-vt-confirm="Remplacer le brouillon actuel par la version du <?= Html::encode($versionLabel) ?> ? La page publiée ne changera qu’après republication.">
                                        <?= $csrf ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Restaurer</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</div>
