<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\Page;
use yii\helpers\Url;

/* @var $page Page */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$formUrl = Url::to(['/vitrine/admin/edit']);
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>
    <div class="vt-admin-toolbar">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>"> Retour aux pages</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <?php if ($page->hasErrors()): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($page->getFirstErrors() as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            Nouvelle page
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($formUrl) ?>">
                <?= $csrf ?>

                <?= $this->render('_page_form_fields', ['page' => $page]) ?>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer la page</button>
                </div>
            </form>
        </div>
    </div>

    <div class="alert alert-info">
        Après l'enregistrement, vous serez dirigé vers le constructeur pour ajouter et organiser les sections de la page.
    </div>
</div>
