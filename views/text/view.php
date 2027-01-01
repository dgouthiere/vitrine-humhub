<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\assets\VitrineTextPreviewAsset;
use humhub\modules\vitrine\models\VitrineText;
use yii\helpers\Url;

/* @var $model VitrineText */
/* @var $bodyHtml string */
/* @var $usage \humhub\modules\vitrine\models\Page[] */

VitrineAsset::register($this);
// The preview renders public typography/styles (.vt-text-preview, .vt-eyebrow, .vt-section__title, .vt-article__body).
VitrineTextPreviewAsset::register($this);
$coverUrl = (int)$model->cover_file_id > 0
    ? Url::to(['/vitrine/media/text-file', 'id' => (int)$model->cover_file_id])
    : null;
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <div class="vt-admin-toolbar">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/index'])) ?>">&larr; Textes</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/edit', 'id' => $model->id])) ?>">Modifier</a>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Aperçu du texte</strong>
            <span class="text-body-secondary small ms-2"><?= Html::encode((string)$model->title) ?></span>
        </div>
        <div class="panel-body vt-text-preview">
            <?php if ($coverUrl !== null): ?>
                <img class="vt-text-preview__cover" src="<?= Html::encode($coverUrl) ?>" alt="">
            <?php endif; ?>
            <?php if (trim((string)$model->subtitle) !== ''): ?>
                <div class="vt-eyebrow"><?= Html::encode((string)$model->subtitle) ?></div>
            <?php endif; ?>
            <h1 class="vt-section__title"><?= Html::encode((string)$model->title) ?></h1>
            <div class="vt-article__body mt-3"><?= $bodyHtml ?></div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Utilisation</strong></div>
        <div class="panel-body">
            <?php if (empty($usage)): ?>
                <p class="text-body-secondary mb-0">Ce texte n’est utilisé sur aucune page pour l’instant.</p>
            <?php else: ?>
                <ul class="mb-0">
                    <?php foreach ($usage as $page): ?>
                        <li><a href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>"><?= Html::encode((string)$page->title) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
