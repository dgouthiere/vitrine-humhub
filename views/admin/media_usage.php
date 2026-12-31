<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use yii\helpers\Url;

/* @var $rows array<int, array<string, mixed>> */
/* @var $filters array<string, mixed> */
/* @var $search string */
/* @var $filterOptions array<string, array<int|string, string>> */

VitrineAsset::register($this);

$filters = is_array($filters ?? null) ? $filters : [];
$search = (string)($filters['search'] ?? ($search ?? ''));
$selectedAuthor = (int)($filters['author'] ?? 0);
$selectedGallery = (string)($filters['gallery'] ?? '');
$selectedState = (string)($filters['state'] ?? '');
$selectedTarget = (string)($filters['target'] ?? '');
$dateFrom = (string)($filters['date_from'] ?? '');
$dateTo = (string)($filters['date_to'] ?? '');
$authors = is_array($filterOptions['authors'] ?? null) ? $filterOptions['authors'] : [];
$galleries = is_array($filterOptions['galleries'] ?? null) ? $filterOptions['galleries'] : [];
$states = is_array($filterOptions['states'] ?? null) ? $filterOptions['states'] : [];
$targets = is_array($filterOptions['targets'] ?? null) ? $filterOptions['targets'] : [];
$resetUrl = Url::to(['/vitrine/admin/media-usage']);
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Historique d’utilisation des médias</strong></div>
        <div class="panel-body">
            <p class="text-body-secondary small">
                Chaque photo GalleryPlus ou image d’événement affichée par la Vitrine est enregistrée ici par son fichier.
                Une photo publiée puis retirée reste consommée, sauf si sa publication a duré moins de 24 heures.
                La réinitialisation libère un média qui n’est plus publié.
            </p>
            <ul class="vt-media-usage-legend">
                <li><strong>Réservé (brouillon)</strong> : média réservé pour une cible Vitrine en préparation, pas encore en ligne.</li>
                <li><strong>Publié</strong> : média actuellement affiché sur la Vitrine (cible indiquée).</li>
                <li><strong>Consommé (historique)</strong> : média retiré après publication ; l’historique est conservé pour éviter sa réutilisation (sauf publication de moins de 24 h).</li>
                <li><strong>Réinitialiser</strong> : libère un média non publié ; le bouton reste désactivé tant que le média est en ligne.</li>
            </ul>

            <form method="get" action="<?= Html::encode(Url::to(['/vitrine/admin/media-usage'])) ?>" class="vt-media-usage-filters">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4 col-md-6">
                        <label class="form-label small" for="vt-media-search">Recherche</label>
                        <input
                            type="search"
                            class="form-control form-control-sm"
                            id="vt-media-search"
                            name="search"
                            value="<?= Html::encode($search) ?>"
                            placeholder="Titre, fichier, auteur, galerie, cible, état…"
                        >
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <label class="form-label small" for="vt-media-author">Auteur</label>
                        <select class="form-select form-select-sm" id="vt-media-author" name="author">
                            <option value="">Tous les auteurs</option>
                            <?php foreach ($authors as $authorId => $authorName): ?>
                                <option value="<?= (int)$authorId ?>" <?= (int)$authorId === $selectedAuthor ? 'selected' : '' ?>>
                                    <?= Html::encode((string)$authorName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small" for="vt-media-gallery">Galerie</label>
                        <select class="form-select form-select-sm" id="vt-media-gallery" name="gallery">
                            <option value="">Toutes les galeries</option>
                            <?php foreach ($galleries as $galleryKey => $galleryLabel): ?>
                                <option value="<?= Html::encode((string)$galleryKey) ?>" <?= (string)$galleryKey === $selectedGallery ? 'selected' : '' ?>>
                                    <?= Html::encode((string)$galleryLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4">
                        <label class="form-label small" for="vt-media-state">État</label>
                        <select class="form-select form-select-sm" id="vt-media-state" name="state">
                            <option value="">Tous les états</option>
                            <?php foreach ($states as $stateKey => $stateLabel): ?>
                                <option value="<?= Html::encode((string)$stateKey) ?>" <?= (string)$stateKey === $selectedState ? 'selected' : '' ?>>
                                    <?= Html::encode((string)$stateLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label class="form-label small" for="vt-media-target">Cible</label>
                        <select class="form-select form-select-sm" id="vt-media-target" name="target">
                            <option value="">Toutes les cibles</option>
                            <?php foreach ($targets as $targetKey => $targetLabel): ?>
                                <option value="<?= Html::encode((string)$targetKey) ?>" <?= (string)$targetKey === $selectedTarget ? 'selected' : '' ?>>
                                    <?= Html::encode((string)$targetLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label class="form-label small" for="vt-media-date-from">Publication du</label>
                        <input
                            type="date"
                            class="form-control form-control-sm"
                            id="vt-media-date-from"
                            name="date_from"
                            value="<?= Html::encode($dateFrom) ?>"
                        >
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <label class="form-label small" for="vt-media-date-to">au</label>
                        <input
                            type="date"
                            class="form-control form-control-sm"
                            id="vt-media-date-to"
                            name="date_to"
                            value="<?= Html::encode($dateTo) ?>"
                        >
                    </div>
                    <div class="col-lg-6 col-md-8 d-flex flex-wrap gap-2 justify-content-md-end">
                        <button type="submit" class="btn btn-sm btn-primary">Filtrer</button>
                        <a class="btn btn-sm btn-light" href="<?= Html::encode($resetUrl) ?>">Réinitialiser les filtres</a>
                    </div>
                </div>
            </form>

            <?php if (empty($rows)): ?>
                <p class="text-body-secondary">Aucun historique pour ces filtres.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle vt-media-usage-table">
                        <thead>
                            <tr>
                                <th>Vignette</th>
                                <th>Média</th>
                                <th>Auteur</th>
                                <th>Galerie</th>
                                <th>État</th>
                                <th>Cible</th>
                                <th>Publication</th>
                                <th>Retrait</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $usage = $row['usage'];
                                $image = $row['image'] ?? null;
                                $fileId = (int)$usage->file_id;
                                $thumbUrl = (string)($row['thumb_url'] ?? '');
                                $fullUrl = (string)($row['full_url'] ?? '');
                                $publishedAt = (string)($row['published_at'] ?? '');
                                $withdrawnAt = (string)($row['withdrawn_at'] ?? '');
                                $reservedAt = (string)($row['reserved_at'] ?? '');
                                $stateValue = (string)$usage->state;
                                ?>
                                <tr>
                                    <td class="vt-media-usage__thumb-cell">
                                        <?php if ($thumbUrl !== ''): ?>
                                            <a
                                                href="<?= Html::encode($fullUrl !== '' ? $fullUrl : $thumbUrl) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="vt-media-usage__thumb-link"
                                                title="Ouvrir l’image en grand"
                                            >
                                                <img
                                                    src="<?= Html::encode($thumbUrl) ?>"
                                                    alt=""
                                                    class="vt-media-usage__thumb"
                                                    loading="lazy"
                                                    decoding="async"
                                                    <?php if ((int)($row['width'] ?? 0) > 0 && (int)($row['height'] ?? 0) > 0): ?>
                                                        width="<?= (int)$row['width'] ?>"
                                                        height="<?= (int)$row['height'] ?>"
                                                    <?php endif; ?>
                                                >
                                            </a>
                                        <?php else: ?>
                                            <span class="vt-media-usage__thumb-empty">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong class="vt-media-usage__title"><?= Html::encode((string)($row['display_title'] ?? '')) ?></strong>
                                        <div class="vt-media-usage__meta">
                                            #<?= $fileId ?>
                                            <?php if ($image !== null): ?>
                                                · image #<?= (int)$image->id ?>
                                            <?php endif; ?>
                                            <?php if (($row['file_name'] ?? '') !== '' && (string)$row['file_name'] !== (string)($row['display_title'] ?? '')): ?>
                                                · <?= Html::encode((string)$row['file_name']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= Html::encode((string)($row['author_name'] ?? 'Auteur inconnu')) ?></td>
                                    <td>
                                        <span class="vt-media-usage__gallery<?= ($row['gallery_id'] ?? null) === null ? ' vt-media-usage__gallery--feed' : '' ?>">
                                            <?= Html::encode((string)($row['gallery_label'] ?? 'Fil actualité')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="vt-media-usage__state vt-media-usage__state--<?= Html::encode($stateValue) ?>">
                                            <?= Html::encode((string)$row['state_label']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="vt-media-usage__target"><?= Html::encode((string)$row['target_label']) ?></span>
                                        <div class="vt-media-usage__meta"><?= Html::encode((string)($row['target_type_label'] ?? $usage->target_type)) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($publishedAt !== ''): ?>
                                            <span><?= Html::encode(Yii::$app->formatter->asDatetime($publishedAt, 'short')) ?></span>
                                        <?php elseif ($reservedAt !== ''): ?>
                                            <span class="text-body-secondary">—</span>
                                            <div class="vt-media-usage__meta">Réservé le <?= Html::encode(Yii::$app->formatter->asDatetime($reservedAt, 'short')) ?></div>
                                        <?php else: ?>
                                            <span class="text-body-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($withdrawnAt !== ''): ?>
                                            <?= Html::encode(Yii::$app->formatter->asDatetime($withdrawnAt, 'short')) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if (!$usage->isPublished()): ?>
                                            <form method="post" action="<?= Html::encode(Url::to(['/vitrine/admin/reset-media-usage', 'fileId' => $fileId])) ?>" data-vt-confirm="Réinitialiser l’historique de ce média ?">
                                                <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                                                <button type="submit" class="btn btn-sm btn-light">Réinitialiser</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-light" disabled title="Encore publié sur cette cible : réinitialisation impossible">Réinitialiser</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
