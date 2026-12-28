<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\Page;
use yii\helpers\Url;

/* @var $container Container */
/* @var $page Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */
/* @var $images array<int, array<string, mixed>> */
/* @var $selectedIds int[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$formUrl = Url::to(['/vitrine/admin/container', 'id' => $container->id]);
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">
                ← Retour à la page « <?= Html::encode($page->title) ?> »
            </a>
        </div>
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode($page->getPreviewUrl()) ?>" target="_blank" rel="noopener">Aperçu du brouillon</a>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            Modifier le conteneur — <?= Html::encode($container->getTypeLabel()) ?>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($formUrl) ?>">
                <?= $csrf ?>
                <?= $this->render('_container_' . $container->type, [
                    'container' => $container,
                    'page' => $page,
                    'settings' => $settings,
                    'content' => $content,
                    'images' => $images,
                    'blogArticles' => $blogArticles ?? [],
                    'blogCounts' => $blogCounts ?? [],
                    'eventPosters' => $eventPosters ?? [],
                    'eventHistory' => $eventHistory ?? [],
                    'eventCandidates' => $eventCandidates ?? [],
                    'containerChangeSummary' => $containerChangeSummary ?? [],
                    'selectedEventIds' => $selectedEventIds ?? [],
                    'selectedIds' => $selectedIds,
                ]) ?>
            </form>
        </div>
    </div>
</div>
