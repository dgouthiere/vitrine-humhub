<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;

/* @var $spaceGalleries array<int, array<string, mixed>> */
/* @var $galleryModuleAvailable bool */

VitrineAsset::register($this);
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <?php if (!$galleryModuleAvailable): ?>
        <div class="alert alert-warning">
            Le module GalleryPlus n’est pas actif sur ce réseau. Activez-le dans <a href="<?= Html::encode(\yii\helpers\Url::to(['/admin/module/list'])) ?>">Administration → Modules</a>.
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Galeries</strong> — réglages GalleryPlus par espace
        </div>
        <div class="panel-body">
            <p class="text-body-secondary small">
                GalleryPlus se règle espace par espace. Choisissez un espace pour ouvrir directement ses réglages, ses mots-clés ou ses projets.
            </p>

            <?php if (empty($spaceGalleries)): ?>
                <p class="text-body-secondary mb-0">Aucun espace actif pour l’instant.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Espace</th>
                                <th>GalleryPlus</th>
                                <th>Galeries</th>
                                <th>Photos</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($spaceGalleries as $item): ?>
                                <?php
                                $space = $item['space'];
                                $enabled = !empty($item['gallery_enabled']);
                                ?>
                                <tr data-vt-hub-space="<?= (int)$space->id ?>">
                                    <td>
                                        <strong><?= Html::encode((string)$space->name) ?></strong>
                                        <div class="small text-body-secondary">/s/<?= Html::encode((string)$space->url) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $enabled ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= $enabled ? 'Activé' : 'Désactivé' ?>
                                        </span>
                                    </td>
                                    <td><?= $enabled ? (int)$item['gallery_count'] : '—' ?></td>
                                    <td><?= $enabled ? (int)$item['photo_count'] : '—' ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($enabled && $galleryModuleAvailable): ?>
                                            <a class="btn btn-sm btn-primary" href="<?= Html::encode((string)$item['settings_url']) ?>">Réglages</a>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode((string)$item['tags_url']) ?>">Mots-clés</a>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode((string)$item['projects_url']) ?>">Projets</a>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode((string)$item['manage_url']) ?>">Gérer l’espace</a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode((string)$item['modules_url']) ?>">Modules de l’espace</a>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode((string)$item['manage_url']) ?>">Gérer l’espace</a>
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
