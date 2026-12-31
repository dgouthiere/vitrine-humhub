<?php

use humhub\helpers\Html;
use humhub\modules\content\widgets\richtext\RichTextField;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\VitrineText;
use yii\helpers\Url;

/* @var $model VitrineText */
/* @var $isNew bool */
/* @var $errors string[] */
/* @var $coverFile \humhub\modules\file\models\File|null */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$coverUrl = $coverFile !== null ? Url::to(['/vitrine/media/text-file', 'id' => $coverFile->id]) : null;
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <div class="vt-admin-toolbar">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/index'])) ?>">&larr; Textes</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (!$isNew): ?>
                <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/view', 'id' => $model->id])) ?>">Voir</a>
            <?php endif; ?>
        </div>
    </div>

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
            <strong><?= $isNew ? 'Nouveau texte' : 'Modifier le texte' ?></strong>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($isNew ? Url::to(['/vitrine/text/edit']) : Url::to(['/vitrine/text/edit', 'id' => $model->id])) ?>" enctype="multipart/form-data">
                <?= $csrf ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label" for="vt-text-title">Titre</label>
                        <input type="text" class="form-control" id="vt-text-title" name="VitrineText[title]" value="<?= Html::encode((string)$model->title) ?>" maxlength="255" required>
                        <div class="form-text">Titre affiché par défaut dans les pages qui utilisent ce texte.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="vt-text-subtitle">Sur-titre (optionnel)</label>
                        <input type="text" class="form-control" id="vt-text-subtitle" name="VitrineText[subtitle]" value="<?= Html::encode((string)$model->subtitle) ?>" maxlength="255">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="vt-text-body-input">Contenu</label>
                    <?= RichTextField::widget([
                        'model' => $model,
                        'attribute' => 'body',
                        'id' => 'vt-text-body',
                        'preset' => 'full',
                        'placeholder' => 'Rédigez ici le texte du Cercle…',
                    ]) ?>
                    <div class="form-text">Utilisez la barre d’outils pour les titres, listes, liens, gras et images. Le contenu est enregistré en texte enrichi HumHub.</div>
                </div>

                <div class="row g-3 align-items-start mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="vt-text-cover">Image de couverture (optionnelle)</label>
                        <input type="file" class="form-control" id="vt-text-cover" name="cover" accept="image/png,image/jpeg,image/webp,image/gif">
                        <div class="form-text">PNG, JPG, WebP ou GIF, 5 Mo maximum.</div>
                        <?php if ($coverFile !== null): ?>
                            <div class="vt-config-logo-preview mt-2">
                                <img src="<?= Html::encode((string)$coverUrl) ?>" alt="Image de couverture actuelle">
                            </div>
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="vt-text-remove-cover" name="remove_cover" value="1">
                                <label class="form-check-label" for="vt-text-remove-cover">Retirer l’image de couverture actuelle</label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Utilisation</label>
                        <p class="text-body-secondary small mb-0">
                            Ce texte est disponible dans les conteneurs <strong>Bloc éditorial</strong> du constructeur de pages.
                            Il appartient au Cercle, indépendamment des espaces HumHub.
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer le texte</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/index'])) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
