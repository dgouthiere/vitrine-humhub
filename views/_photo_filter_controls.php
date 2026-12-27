<?php

use humhub\helpers\Html;
use humhub\modules\gallery_plus\components\ImageFormat;
use humhub\modules\vitrine\components\GalleryPhotoService;

/* @var $images array<int, array<string, mixed>> */
/* @var $idPrefix string */
/* @var $showStatus bool */

$idPrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$idPrefix);
$authors = GalleryPhotoService::pickerAuthorOptions($images);
$formatOptions = ImageFormat::filterOptions();
$showStatus = !empty($showStatus);
?>
<div class="vt-photo-filter-controls">
    <div class="row g-2 align-items-end">
        <div class="col-md-<?= $showStatus ? '3' : '4' ?>">
            <label class="form-label small" for="<?= Html::encode($idPrefix) ?>-filter-author">Membre auteur</label>
            <select class="form-select form-select-sm" id="<?= Html::encode($idPrefix) ?>-filter-author" data-vt-photo-filter-author>
                <option value="">Tous les auteurs</option>
                <?php foreach ($authors as $authorId => $authorName): ?>
                    <option value="<?= (int)$authorId ?>"><?= Html::encode($authorName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-<?= $showStatus ? '2' : '3' ?>">
            <label class="form-label small" for="<?= Html::encode($idPrefix) ?>-filter-color">Couleur / N&amp;B</label>
            <select class="form-select form-select-sm" id="<?= Html::encode($idPrefix) ?>-filter-color" data-vt-photo-filter-color>
                <option value="">Couleur et N&amp;B</option>
                <option value="color">Couleur</option>
                <option value="bw">N&amp;B</option>
            </select>
        </div>
        <div class="col-md-<?= $showStatus ? '2' : '3' ?>">
            <label class="form-label small" for="<?= Html::encode($idPrefix) ?>-filter-format">Format</label>
            <select class="form-select form-select-sm" id="<?= Html::encode($idPrefix) ?>-filter-format" data-vt-photo-filter-format>
                <option value="">Tous les formats</option>
                <?php foreach ($formatOptions as $formatKey => $formatLabel): ?>
                    <option value="<?= Html::encode((string)$formatKey) ?>"><?= Html::encode((string)$formatLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($showStatus): ?>
            <div class="col-md-3">
                <label class="form-label small" for="<?= Html::encode($idPrefix) ?>-filter-status">Photos Vitrine</label>
                <select class="form-select form-select-sm" id="<?= Html::encode($idPrefix) ?>-filter-status" data-vt-photo-filter-status>
                    <option value="available">Disponibles</option>
                    <option value="unavailable">Déjà utilisées / indisponibles</option>
                    <option value="all">Toutes</option>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-md-<?= $showStatus ? '2' : '2' ?> text-md-end">
            <button type="button" class="btn btn-sm btn-light" data-vt-photo-filter-reset>Réinitialiser</button>
        </div>
    </div>
</div>
