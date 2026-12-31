<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $errors string[] */
/* @var $cancelUrl string */
/* @var $actionUrl string */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$embed = !empty($embed);
?>
<div class="vt-admin<?= $embed ? ' vt-embed-admin' : '' ?>">
    <?php if (!$embed): ?>
        <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>
        <?= $this->render('_member_return_banner', ['profile' => $profile]) ?>
        <div class="vt-admin-toolbar">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a class="btn btn-sm btn-light" href="<?= Html::encode($cancelUrl) ?>">
                    ← Fiche de <?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Gérer l’apparence</strong>
            <span class="text-body-secondary small ms-2"><?= Html::encode($profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id) ?></span>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($actionUrl) ?>">
                <?= $csrf ?>
                <?= $this->render('@vitrine/views/member/_appearance_fields', ['profile' => $profile]) ?>
                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer l’apparence</button>
                    <a class="btn btn-light" href="<?= Html::encode($cancelUrl) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
