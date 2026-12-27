<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\MemberService;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */

$palette = MemberService::backgroundPalette();
$color = MemberService::normalizeColor($profile->background_color) ?? '';
$effectiveColor = $color !== '' ? $color : '#ffffff';
$textColor = MemberService::contrastTextColor($color);
$veilEnabled = (bool)$profile->veil_enabled;
$vellumDurationMs = MemberService::normalizeVellumDuration($profile->vellum_duration_ms);
$vellumDurationLabel = number_format($vellumDurationMs / 1000, 1, ',', '') . ' s';
$fieldId = 'vt-appearance-color-' . (int)$profile->id;
$durationId = 'vt-appearance-vellum-duration-' . (int)$profile->id;
?>
<div class="vt-appearance-block">
    <h4 class="h5 mb-3">Ambiance du bloc membre</h4>

    <div class="vt-color-field" data-vt-color-field>
        <label class="form-label" for="<?= Html::encode($fieldId) ?>">Couleur de fond du bloc (optionnelle)</label>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <input
                type="color"
                class="vt-color-picker"
                data-vt-color-input
                value="<?= Html::encode($effectiveColor) ?>"
                aria-label="Choisir une couleur de fond"
            >
            <input
                type="text"
                class="form-control vt-color-hex"
                id="<?= Html::encode($fieldId) ?>"
                name="background_color"
                data-vt-color-text
                value="<?= Html::encode($color) ?>"
                placeholder="#ffffff"
                maxlength="7"
                autocomplete="off"
            >
            <button type="button" class="btn btn-sm btn-light" data-vt-color-clear>Aucune couleur</button>
        </div>

        <div class="mt-2">
            <div class="form-text mb-1">Palette de contraste :</div>
            <div class="vt-color-swatches">
                <?php foreach ($palette as $hex => $label): ?>
                    <button
                        type="button"
                        class="vt-color-swatch<?= $color === $hex ? ' is-active' : '' ?>"
                        data-vt-color-swatch="<?= Html::encode($hex) ?>"
                        style="--swatch: <?= Html::encode($hex) ?>;"
                        title="<?= Html::encode($label) ?>"
                        aria-label="<?= Html::encode($label) ?>"
                    ></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div
            class="vt-color-preview mt-2<?= $color !== '' ? ' has-color' : '' ?>"
            data-vt-color-preview
            <?php if ($color !== ''): ?>
                style="background-color: <?= Html::encode($color) ?>; color: <?= Html::encode($textColor) ?>;"
            <?php endif; ?>
        >
            <?php if ($color !== ''): ?>
                Aperçu du texte sur ce fond.
            <?php else: ?>
                Aucune couleur de fond (fond par défaut de la vitrine).
            <?php endif; ?>
        </div>
        <div class="form-text">
            Choisissez une couleur libre au format #RRGGBB ou utilisez la palette de contraste. La couleur du texte est calculée automatiquement pour rester lisible.
        </div>

        <label class="form-check mt-2">
            <input type="hidden" name="veil_enabled" value="0">
            <input class="form-check-input" type="checkbox" name="veil_enabled" value="1" <?= $veilEnabled ? 'checked' : '' ?>>
            <span class="form-check-label">Révéler ce bloc par un voile qui se lève à l’arrivée dans la page</span>
        </label>
    </div>

    <div class="vt-vellum-duration mt-4">
        <label class="form-label" for="<?= Html::encode($durationId) ?>">
            Durée de lever du papier calque
            <span class="vt-vellum-duration__value" data-vt-duration-output><?= Html::encode($vellumDurationLabel) ?></span>
        </label>
        <input
            type="range"
            class="form-range"
            id="<?= Html::encode($durationId) ?>"
            name="vellum_duration_ms"
            min="<?= (int)MemberService::MIN_VELLUM_DURATION_MS ?>"
            max="<?= (int)MemberService::MAX_VELLUM_DURATION_MS ?>"
            step="100"
            value="<?= (int)$vellumDurationMs ?>"
            data-vt-duration-input
        >
        <div class="d-flex justify-content-between form-text mb-1">
            <span>0,3 s — plus rapide</span>
            <span>3 s — plus lent</span>
        </div>
        <div class="form-text">
            Ce paramètre s’applique à toutes les séries du membre utilisant le style « Papier calque ». Chaque photo se dévoile lentement lorsqu’elle est survolée, puis reste visible tant que le curseur reste dans la série. Sur un écran tactile ou avec l’option « réduire les animations », les photos s’affichent directement.
        </div>
    </div>
</div>
