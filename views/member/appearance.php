<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use yii\helpers\Url;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $errors string[] */
/* @var $cancelUrl string */
/* @var $actionUrl string */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="vt-member">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode($cancelUrl) ?>">← Ma page membre</a>
        </div>
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <h1 class="h3 mb-3">Apparence de ma page membre</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default vt-member-panel">
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($actionUrl) ?>">
                <?= $csrf ?>
                <?= $this->render('_appearance_fields', ['profile' => $profile]) ?>
                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer l’apparence</button>
                    <a class="btn btn-light" href="<?= Html::encode($cancelUrl) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
