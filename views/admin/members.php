<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberPresentation;
use yii\helpers\Url;

/* @var $pending MemberProfile[] */
/* @var $publishedItems array<int, array{profile: MemberProfile, presentation: MemberPresentation}> */
/* @var $rejected MemberProfile[] */
/* @var $users \humhub\modules\user\models\User[] */
/* @var $profileUserIds int[] */
/* @var $memberChanges array<int, array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}> */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$profileUserIds = array_map('intval', (array)$profileUserIds);
$memberChanges = is_array($memberChanges ?? null) ? $memberChanges : [];
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>">← Pages de la vitrine</a>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/config'])) ?>">Réglages</a>
            <span class="text-body-secondary small" data-vt-sort-status hidden>Enregistrement de l’ordre…</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Créer ou préremplir un profil membre</strong></div>
        <div class="panel-body">
            <p class="text-body-secondary small">
                Créez le profil vitrine d’un membre à sa place, puis préremplissez ses informations, sa photo d’identité et ses séries avant de valider sa publication.
            </p>
            <form method="post" action="<?= Html::encode(Url::to(['/vitrine/admin/create-member'])) ?>" class="row g-2 align-items-end">
                <?= $csrf ?>
                <div class="col-md-8">
                    <label class="form-label" for="vt-admin-member-user">Membre</label>
                    <select class="form-select" id="vt-admin-member-user" name="user_id" required>
                        <option value="">Choisir un membre…</option>
                        <?php foreach ($users as $user): ?>
                            <?php $hasProfile = in_array((int)$user->id, $profileUserIds, true); ?>
                            <option value="<?= (int)$user->id ?>">
                                <?= Html::encode($user->displayName . ' (' . $user->username . ')' . ($hasProfile ? ' — profil existant' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-light">Créer / ouvrir le profil</button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Membres</strong> — demandes en attente</div>
        <div class="panel-body">
            <?php if (empty($pending)): ?>
                <p class="text-body-secondary mb-0">Aucune demande en attente.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Membre</th>
                                <th>Soumis le</th>
                                <th>Profil</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending as $profile): ?>
                                <?php $user = $profile->user; ?>
                                <tr>
                                    <td>
                                        <strong><?= Html::encode($profile->getDisplayName() ?: ($user !== null ? $user->displayName : 'Membre #' . (int)$profile->user_id)) ?></strong>
                                        <?php if ($user !== null): ?>
                                            <div class="text-body-secondary small"><?= Html::encode($user->displayName) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $profile->submitted_at ? Html::encode(Yii::$app->formatter->asDatetime($profile->submitted_at, 'short')) : '—' ?>
                                    </td>
                                    <td><?= (int)$profile->getSeries()->count() ?> série(s)</td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to(['/vitrine/admin/member', 'id' => $profile->id])) ?>">Examiner</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Membres publiés sur la vitrine</strong></div>
        <div class="panel-body">
            <?php if (empty($publishedItems)): ?>
                <p class="text-body-secondary mb-0">Aucun membre publié pour l’instant.</p>
            <?php else: ?>
                <p class="text-body-secondary small">
                    Par défaut, les membres sont classés alphabétiquement. Glissez un membre par sa poignée pour définir un ordre personnalisé.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Membre</th>
                                <th>Séries</th>
                                <th>Dernière validation</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody
                            data-vt-sortable-members
                            data-vt-reorder-url="<?= Html::encode(Url::to(['/vitrine/admin/reorder-members'])) ?>"
                            data-vt-csrf="<?= Html::encode(Yii::$app->request->csrfToken) ?>"
                            data-vt-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
                        >
                            <?php foreach ($publishedItems as $item): ?>
                                <?php
                                $profile = $item['profile'];
                                $presentation = $item['presentation'];
                                $snapshot = $presentation->getDecodedSnapshot();
                                $seriesCount = count((array)($snapshot['series'] ?? []));
                                $portraitUrl = GalleryPhotoService::portraitUrl((int)$presentation->portrait_file_id ?: null, 200);
                                $name = trim((string)($snapshot['first_name'] ?? '') . ' ' . (string)($snapshot['last_name'] ?? ''));
                                $changeSummary = is_array($memberChanges[(int)$profile->id] ?? null)
                                    ? $memberChanges[(int)$profile->id]
                                    : ['items' => [], 'oldest_at' => null];
                                $oldestChangeAt = trim((string)($changeSummary['oldest_at'] ?? ''));
                                $changeTitles = implode(' ; ', array_map(
                                    static fn(array $item): string => (string)($item['label'] ?? ''),
                                    (array)($changeSummary['items'] ?? [])
                                ));
                                ?>
                                <tr data-vt-member-id="<?= (int)$profile->id ?>">
                                    <td>
                                        <span
                                            class="vt-drag-handle"
                                            data-vt-member-drag-handle
                                            title="Glisser pour réordonner"
                                            aria-label="Glisser pour réordonner <?= Html::encode($name) ?>"
                                        ><i class="fa fa-bars" aria-hidden="true"></i></span>
                                        <?php if ($portraitUrl !== ''): ?>
                                            <img class="vt-admin-member-thumb" src="<?= Html::encode($portraitUrl) ?>" alt="" loading="lazy" decoding="async">
                                        <?php endif; ?>
                                        <strong><?= Html::encode($name) ?></strong>
                                        <?php if ($profile->user !== null): ?>
                                            <span class="text-body-secondary small ms-1"><?= Html::encode($profile->user->displayName) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int)$seriesCount ?></td>
                                    <td>
                                        <?= $presentation->created_at ? Html::encode(Yii::$app->formatter->asDatetime($presentation->created_at, 'short')) : '—' ?>
                                        <?php if ($oldestChangeAt !== ''): ?>
                                            <div class="mt-1" title="<?= Html::encode($changeTitles) ?>">
                                                <span class="badge text-bg-warning">Modifications non publiées</span>
                                                <div class="small vt-unpublished-date">
                                                    depuis le <?= Html::encode(Yii::$app->formatter->asDatetime($oldestChangeAt, 'short')) ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/member', 'id' => $profile->id])) ?>">Gérer la fiche</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($rejected)): ?>
        <div class="panel panel-default">
            <div class="panel-heading"><strong>Profils refusés</strong></div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Membre</th>
                                <th>Motif</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rejected as $profile): ?>
                                <tr>
                                    <td><strong><?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?></strong></td>
                                    <td><?= Html::encode((string)$profile->rejection_reason) ?></td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/member', 'id' => $profile->id])) ?>">Gérer la fiche</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
