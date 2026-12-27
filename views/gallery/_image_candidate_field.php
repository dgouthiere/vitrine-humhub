<?php

use humhub\helpers\Html;

/* @var $image \humhub\modules\gallery_plus\models\GalleryImage */
/* @var $isCandidate bool */
/* @var $publishedTargets array<int, array<string, mixed>> */

$isCandidate = !empty($isCandidate);
$publishedTargets = is_array($publishedTargets ?? null) ? $publishedTargets : [];
$isPublished = !empty($publishedTargets);
$warning = 'Cette photo est actuellement affichée sur votre site. '
    . 'Si vous retirez le tag Vitrine, elle en sera immédiatement supprimée (sinon, elle reste en ligne). '
    . 'Conseil : Modifiez d’abord votre page dans le constructeur vitrine pour dépublier ou remplacer l’image, '
    . 'puis retirez le tag afin de la désactiver pour la suite.';
?>
<div class="mb-3">
    <input type="hidden" name="proposeVitrine" value="0">
    <label class="form-check gp-image-tags-list__item" for="gp-propose-vitrine">
        <?= Html::checkbox('proposeVitrine', $isCandidate, [
            'value' => 1,
            'class' => 'form-check-input',
            'id' => 'gp-propose-vitrine',
            'data-gp-vitrine-tag' => '1',
            'data-gp-vitrine-published' => $isPublished ? '1' : '0',
            'data-gp-vitrine-warning' => $warning,
        ]) ?>
        <span class="form-check-label">
            <span class="gp-image-tags-list__name">Photo Vitrine</span>
        </span>
    </label>
    <div class="form-text">
        Cochez cette case pour autoriser cette photo à être proposée dans le constructeur Vitrine (pages, Journal, pages membres).
        <?php if ($isPublished): ?>
            <strong>Cette photo est actuellement publiée sur le site.</strong>
        <?php endif; ?>
    </div>
</div>
