<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use yii\helpers\Url;

/* @var $profile MemberProfile */
/* @var $block array<string, mixed> */
/* @var $showPreview bool */
/* @var $validationErrors string[] */
/* @var $presentations \humhub\modules\vitrine\models\MemberPresentation[] */
/* @var $seriesList MemberSeries[] */
/* @var $memberChanges array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool} */
/* @var $membersIndex array<int, array{profile_id: int, slug: string, first_name: string, last_name: string, name: string}> */
/* @var $activeTab string */
/* @var $maxSeries int */

VitrineAsset::register($this);
$this->params['vtEmbedWorkbench'] = true;
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$embedParams = ['embed' => 1];
$tab = in_array((string)($activeTab ?? ''), ['profil', 'series', 'apparence', 'historique'], true) ? (string)$activeTab : 'profil';
$status = (int)$profile->status;
$statusClass = $status === MemberProfile::STATUS_APPROVED
    ? 'text-bg-success'
    : ($status === MemberProfile::STATUS_SUBMITTED
        ? 'text-bg-warning'
        : ($status === MemberProfile::STATUS_REJECTED ? 'text-bg-danger' : 'text-bg-secondary'));
$memberChanges = is_array($memberChanges ?? null) ? $memberChanges : ['items' => [], 'oldest_at' => null];
$canApprove = empty($validationErrors) && $status !== MemberProfile::STATUS_APPROVED;
$portraitUrl = GalleryPhotoService::portraitUrl((int)$profile->portrait_file_id ?: null, 320);
$displayName = $profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id;
$memberUrl = Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $embedParams));
$memberTabUrl = function (string $tabKey, array $extra = []) use ($profile, $embedParams): string {
    return Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $embedParams, ['tab' => $tabKey], $extra));
};
$approveUrl = Url::to(array_merge(['/vitrine/admin/approve-member', 'id' => (int)$profile->id], $embedParams));
$rejectUrl = Url::to(array_merge(['/vitrine/admin/reject-member', 'id' => (int)$profile->id], $embedParams));
$latestPresentationId = (int)$profile->getPresentations()->select('id')->orderBy(['id' => SORT_DESC])->scalar();
?>
<div class="vt-admin vt-embed-admin vt-embed-workbench">
    <div class="vtw">
        <aside class="vtw-list" aria-label="Membres publiés">
            <div class="vtw-list-head">
                <h3 class="vtw-list-title">Membres <span class="vtb-src-count"><?= count($membersIndex) ?></span></h3>
                <div class="vtw-list-sub">Fiches publiées sur la vitrine</div>
            </div>
            <div class="vtw-list-scroll">
                <?php foreach ($membersIndex as $member): ?>
                    <?php $isActiveMember = (int)$member['profile_id'] === (int)$profile->id; ?>
                    <a class="vtw-item<?= $isActiveMember ? ' is-active' : '' ?>" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$member['profile_id']], $embedParams))) ?>"<?= $isActiveMember ? ' aria-current="page"' : '' ?>>
                        <span class="vtw-item-title"><?= Html::encode((string)$member['name']) ?></span>
                        <span class="vtw-item-meta"><?= Html::encode('/' . (string)$member['slug']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <section class="vtw-preview" aria-label="Aperçu de la page membre">
            <div class="vtw-preview-head">
                <div>
                    <h2 class="vtw-preview-title"><?= Html::encode($displayName) ?></h2>
                    <div class="vtw-preview-meta">Sous-section · fiche membre</div>
                </div>
                <div class="vtw-preview-actions">
                    <span class="badge <?= $statusClass ?>"><?= Html::encode($profile->getStatusLabel()) ?></span>
                    <?php if ($showPreview): ?>
                        <a class="btn btn-sm btn-light" href="<?= Html::encode($memberTabUrl($tab)) ?>">Masquer l’aperçu</a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-light" href="<?= Html::encode($memberTabUrl($tab, ['preview' => 1])) ?>">Afficher l’aperçu de la page membre</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($showPreview): ?>
                <div class="vtw-preview-label"><span>Aperçu de la page publique</span></div>
                <div class="vtw-preview-canvas vt-admin-member-preview">
                    <?php if (!empty($block)): ?>
                        <?= $this->render('@vitrine/views/member/_block', ['member' => $block]) ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="vtw-preview-canvas">
                    <div class="vtw-preview-empty">
                        <span>L’aperçu de la page publique est chargé à la demande pour alléger l’ouverture de la fiche.</span>
                        <a class="btn btn-sm btn-primary" href="<?= Html::encode($memberTabUrl($tab, ['preview' => 1])) ?>">Afficher l’aperçu de la page membre</a>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <aside class="vtw-settings" aria-label="Réglages du membre" data-vtw-tab-scope>
            <?php if ($status === MemberProfile::STATUS_REJECTED && trim((string)$profile->rejection_reason) !== ''): ?>
                <div class="alert alert-danger py-2 px-3 small"><strong>Motif du refus :</strong> <?= nl2br(Html::encode((string)$profile->rejection_reason)) ?></div>
            <?php endif; ?>
            <?php if (!empty($validationErrors)): ?>
                <div class="alert alert-warning py-2 px-3 small">
                    <strong>Ce profil ne peut pas être validé en l’état :</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($validationErrors as $error): ?>
                            <li><?= Html::encode($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if (!empty($memberChanges['items']) && !empty($memberChanges['oldest_at']) && $profile->hasPublishedPresentation()): ?>
                <div class="alert alert-warning py-2 px-3 small">
                    <?= $this->render('_unpublished_changes', [
                        'summary' => $memberChanges,
                        'hint' => 'Ces modifications ne sont pas encore visibles sur la vitrine : validez à nouveau le membre pour les publier.',
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if ($status === MemberProfile::STATUS_SUBMITTED): ?>
                <div class="vtw-member-actions">
                    <?php if ($canApprove): ?>
                        <form method="post" action="<?= Html::encode($approveUrl) ?>">
                            <?= $csrf ?>
                            <button type="submit" class="btn btn-sm btn-primary">Valider et publier</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= Html::encode($rejectUrl) ?>" class="vtw-reject-form">
                        <?= $csrf ?>
                        <label class="form-label small" for="vt-member-reject-reason">Motif du refus (optionnel)</label>
                        <textarea class="form-control form-control-sm" id="vt-member-reject-reason" name="reason" rows="2" maxlength="500"></textarea>
                        <button type="submit" class="btn btn-sm btn-outline-danger mt-2">Refuser</button>
                    </form>
                </div>
            <?php elseif ($status === MemberProfile::STATUS_APPROVED): ?>
                <?php if (empty($validationErrors)): ?>
                    <div class="vtw-member-actions">
                        <form method="post" action="<?= Html::encode($approveUrl) ?>">
                            <?= $csrf ?>
                            <button type="submit" class="btn btn-sm <?= !empty($memberChanges['items']) ? 'btn-primary' : 'btn-outline-primary' ?>">Republier la présentation</button>
                        </form>
                        <span class="text-body-secondary small"><?= !empty($memberChanges['items']) ? 'Publie les modifications en attente.' : 'Crée une nouvelle version publiée.' ?></span>
                    </div>
                <?php endif; ?>
            <?php elseif ($canApprove): ?>
                <div class="vtw-member-actions">
                    <form method="post" action="<?= Html::encode($approveUrl) ?>">
                        <?= $csrf ?>
                        <button type="submit" class="btn btn-sm btn-primary">Valider et publier</button>
                    </form>
                    <span class="text-body-secondary small">Valider directement ce profil prérempli.</span>
                </div>
                <?php if ($profile->hasPublishedPresentation()): ?>
                    <div class="alert alert-info py-2 px-3 small">Une présentation est déjà publiée ; la valider remplacera la présentation publique, l’ancienne restera dans l’historique.</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="vtw-tabs" role="tablist" aria-label="Réglages du membre">
                <button type="button" class="vtw-tab<?= $tab === 'profil' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $tab === 'profil' ? 'true' : 'false' ?>" data-vtw-tab="profil">Profil</button>
                <button type="button" class="vtw-tab<?= $tab === 'series' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $tab === 'series' ? 'true' : 'false' ?>" data-vtw-tab="series">Séries (<?= count($seriesList) ?>)</button>
                <button type="button" class="vtw-tab<?= $tab === 'apparence' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $tab === 'apparence' ? 'true' : 'false' ?>" data-vtw-tab="apparence">Apparence</button>
                <button type="button" class="vtw-tab<?= $tab === 'historique' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $tab === 'historique' ? 'true' : 'false' ?>" data-vtw-tab="historique">Historique</button>
            </div>

            <div data-vtw-panel="profil"<?= $tab === 'profil' ? '' : ' hidden' ?>>
                <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-save-profile', 'id' => (int)$profile->id], $embedParams))) ?>" enctype="multipart/form-data">
                    <?= $csrf ?>
                    <div class="vt-member-portrait">
                        <?php if ($portraitUrl !== ''): ?>
                            <img src="<?= Html::encode($portraitUrl) ?>" alt="Photo d’identité" decoding="async">
                        <?php else: ?>
                            <div class="vt-member-portrait__empty">Aucune photo d’identité</div>
                        <?php endif; ?>
                    </div>
                    <label class="form-label mt-2" for="vt-admin-member-portrait">Photo d’identité</label>
                    <input class="form-control form-control-sm" type="file" id="vt-admin-member-portrait" name="portrait" accept="image/jpeg,image/png,image/webp,image/gif">
                    <div class="form-text">JPG, PNG, WEBP ou GIF — 5 Mo maximum.</div>
                    <?php if ((int)$profile->portrait_file_id > 0): ?>
                        <label class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" name="remove_portrait" value="1">
                            <span class="form-check-label">Supprimer la photo actuelle</span>
                        </label>
                    <?php endif; ?>
                    <div class="mt-3">
                        <label class="form-label" for="vt-admin-member-first-name">Prénom</label>
                        <input type="text" class="form-control" id="vt-admin-member-first-name" name="first_name" value="<?= Html::encode((string)$profile->first_name) ?>" maxlength="120">
                    </div>
                    <div class="mt-2">
                        <label class="form-label" for="vt-admin-member-last-name">Nom</label>
                        <input type="text" class="form-control" id="vt-admin-member-last-name" name="last_name" value="<?= Html::encode((string)$profile->last_name) ?>" maxlength="120">
                    </div>
                    <div class="mt-2">
                        <label class="form-label" for="vt-admin-member-bio">Présentation (optionnelle)</label>
                        <textarea class="form-control" id="vt-admin-member-bio" name="bio" rows="5" maxlength="4000"><?= Html::encode((string)$profile->bio) ?></textarea>
                    </div>
                    <?= $this->render('@vitrine/views/member/_profile_links_fields', ['profile' => $profile]) ?>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Enregistrer le profil</button>
                    </div>
                </form>
            </div>

            <div data-vtw-panel="series"<?= $tab === 'series' ? '' : ' hidden' ?>>
                <?php if (empty($seriesList)): ?>
                    <p class="text-body-secondary small">Aucune série pour ce membre.</p>
                <?php else: ?>
                    <div class="vtw-series-list">
                        <?php foreach ($seriesList as $memberSeries): ?>
                            <div class="vtw-series-row">
                                <div class="vtw-series-info">
                                    <strong><?= Html::encode((string)$memberSeries->title) ?></strong>
                                    <span class="vtw-item-meta"><?= Html::encode(MemberService::seriesDisplayLabel((string)$memberSeries->display_mode)) ?> · <?= count($memberSeries->photos) ?> photo(s)</span>
                                </div>
                                <div class="vtw-series-actions">
                                    <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id, 'series' => (int)$memberSeries->id], $embedParams))) ?>">Modifier</a>
                                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-delete-series', 'id' => (int)$memberSeries->id], $embedParams))) ?>" data-vt-confirm="Supprimer la série « <?= Html::encode((string)$memberSeries->title) ?> » ?">
                                        <?= $csrf ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="mt-3">
                    <?php if (count($seriesList) < (int)$maxSeries): ?>
                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-series', 'id' => (int)$profile->id], $embedParams))) ?>">+ Ajouter une série</a>
                    <?php else: ?>
                        <span class="text-body-secondary small">Nombre maximum de séries atteint.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div data-vtw-panel="apparence"<?= $tab === 'apparence' ? '' : ' hidden' ?>>
                <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member-appearance', 'id' => (int)$profile->id], $embedParams))) ?>">
                    <?= $csrf ?>
                    <?= $this->render('@vitrine/views/member/_appearance_fields', ['profile' => $profile]) ?>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Enregistrer l’apparence</button>
                    </div>
                </form>
            </div>

            <div data-vtw-panel="historique"<?= $tab === 'historique' ? '' : ' hidden' ?>>
                <?php if (empty($presentations)): ?>
                    <p class="text-body-secondary small">Aucune version publiée pour le moment.</p>
                <?php else: ?>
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
                            $isCurrentVersion = (int)$presentation->id === $latestPresentationId;
                            ?>
                            <li class="vt-version-row">
                                <div class="vt-version-main">
                                    <div class="vt-version-date">
                                        <?= Html::encode($versionLabel) ?>
                                        <?php if ($isCurrentVersion): ?>
                                            <span class="badge text-bg-success">Actuelle</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="vt-version-summary"><?= Html::encode(implode(' · ', $summaryParts)) ?></div>
                                </div>
                                <?php if (!$isCurrentVersion): ?>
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
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
