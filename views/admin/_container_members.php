<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */

$width = (string)($settings['width'] ?? 'wide');
?>
<div class="alert alert-info">
    Ce conteneur affiche automatiquement tous les membres validés dans l’ordre défini dans
    <a href="<?= Html::encode(Url::to(['/vitrine/admin/members'])) ?>">Membres</a>.
    Chaque membre apparaît avec son portrait, sa présentation et ses séries de photos.
</div>

<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="vt-members-title">Titre de la section (optionnel)</label>
        <input type="text" class="form-control" id="vt-members-title" name="title" value="<?= Html::encode((string)($content['title'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="vt-members-width">Largeur du bloc</label>
        <select class="form-select" id="vt-members-width" name="width">
            <option value="normal" <?= $width === 'normal' ? 'selected' : '' ?>>Normale</option>
            <option value="wide" <?= $width === 'wide' ? 'selected' : '' ?>>Large</option>
        </select>
    </div>
</div>

<div class="mt-3">
    <label class="form-label" for="vt-members-subtitle">Sous-titre (optionnel)</label>
    <input type="text" class="form-control" id="vt-members-subtitle" name="subtitle" value="<?= Html::encode((string)($content['subtitle'] ?? '')) ?>">
</div>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
