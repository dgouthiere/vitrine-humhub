<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */

$width = (string)($settings['width'] ?? 'normal');
$align = (string)($settings['align'] ?? 'left');
?>
<div class="mb-3">
    <label class="form-label" for="vt-text-eyebrow">Sur-titre (petit texte au-dessus du titre)</label>
    <input type="text" class="form-control" id="vt-text-eyebrow" name="eyebrow" value="<?= Html::encode((string)($content['eyebrow'] ?? '')) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="vt-text-title">Titre</label>
    <input type="text" class="form-control" id="vt-text-title" name="title" value="<?= Html::encode((string)($content['title'] ?? '')) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="vt-text-body">Texte</label>
    <textarea class="form-control" id="vt-text-body" name="body" rows="8"><?= Html::encode((string)($content['body'] ?? '')) ?></textarea>
    <div class="form-text">Laissez une ligne vide pour créer un nouveau paragraphe.</div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label" for="vt-text-width">Largeur du bloc</label>
        <select class="form-select" id="vt-text-width" name="width">
            <option value="narrow" <?= $width === 'narrow' ? 'selected' : '' ?>>Étroit</option>
            <option value="normal" <?= $width === 'normal' ? 'selected' : '' ?>>Normal</option>
            <option value="wide" <?= $width === 'wide' ? 'selected' : '' ?>>Large (grand titre d’accueil)</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="vt-text-align">Alignement</label>
        <select class="form-select" id="vt-text-align" name="align">
            <option value="left" <?= $align === 'left' ? 'selected' : '' ?>>À gauche</option>
            <option value="center" <?= $align === 'center' ? 'selected' : '' ?>>Centré</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="vt-text-button-label">Bouton (libellé, optionnel)</label>
        <input type="text" class="form-control" id="vt-text-button-label" name="button_label" value="<?= Html::encode((string)($content['button_label'] ?? '')) ?>">
    </div>
</div>

<div class="mt-3 mb-4">
    <label class="form-label" for="vt-text-button-url">Bouton (lien, optionnel)</label>
    <input type="text" class="form-control" id="vt-text-button-url" name="button_url" value="<?= Html::encode((string)($content['button_url'] ?? '')) ?>" placeholder="/vitrine/page?slug=realisations">
</div>

<div class="d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
