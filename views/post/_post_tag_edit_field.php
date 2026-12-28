<?php

use humhub\helpers\Html;

/* @var $post \humhub\modules\post\models\Post */
/* @var $tagged bool */
/* @var $enabled bool */
/* @var $error string */
/* @var $publishConfirm string */
/* @var $removeConfirm string */
/* @var $tagUrl string */
/* @var $settingsUrl string */

$postId = (int)$post->id;
$inputId = 'vt-edit-post-vitrine-' . $postId;
?>
<div
    class="vt-post-vitrine-edit"
    data-vt-post-vitrine-edit
    data-post-id="<?= $postId ?>"
    data-tag-url="<?= Html::encode($tagUrl) ?>"
>
    <label class="form-check" for="<?= Html::encode($inputId) ?>">
        <input
            type="checkbox"
            class="form-check-input"
            id="<?= Html::encode($inputId) ?>"
            name="vitrine_article"
            value="1"
            <?= $tagged ? 'checked' : '' ?>
            <?= $enabled ? '' : 'disabled' ?>
            data-vt-post-edit-tag
            data-tagged="<?= $tagged ? '1' : '0' ?>"
            data-publish-confirm="<?= Html::encode($publishConfirm) ?>"
            data-remove-confirm="<?= Html::encode($removeConfirm) ?>"
        >
        <span class="form-check-label"><strong>Article Vitrine</strong></span>
    </label>
    <div class="form-text">
        <?php if (!$enabled): ?>
            <?= Html::encode((string)$error) ?>
        <?php elseif ($tagged): ?>
            Ce post est actuellement visible dans le Journal public de la Vitrine. Décochez cette case pour le retirer.
            Le changement est appliqué immédiatement.
        <?php else: ?>
            Cochez cette case pour publier ce post dans le Journal public de la Vitrine.
            Le changement est appliqué immédiatement.
        <?php endif; ?>
    </div>
    <?php if ($tagged && $settingsUrl !== ''): ?>
        <div class="form-text">
            <a href="<?= Html::encode($settingsUrl) ?>">Configurer dans le constructeur</a>
        </div>
    <?php endif; ?>
    <div class="vt-post-vitrine-edit__feedback small" data-vt-post-edit-feedback role="status" aria-live="polite"></div>
</div>
