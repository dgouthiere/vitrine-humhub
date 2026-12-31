<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\VitrineText;
use yii\helpers\Url;

/* @var $texts VitrineText[] */
/* @var $usage array<int, \humhub\modules\vitrine\models\Page[]> */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Textes</strong> — bibliothèque éditoriale du Cercle
        </div>
        <div class="panel-body">
            <div class="vt-admin-toolbar">
                <div>
                    <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/vitrine/text/edit'])) ?>">Nouveau texte</a>
                </div>
            </div>

            <p class="text-body-secondary small">
                Ces textes appartiennent au Cercle et peuvent être réutilisés dans n’importe quelle page vitrine via un conteneur
                <strong>Bloc éditorial</strong>. Modifier un texte met à jour les pages qui l’utilisent sans les republier.
            </p>

            <?php if (empty($texts)): ?>
                <p class="text-body-secondary mb-0">Aucun texte pour l’instant. Créez un premier texte pour l’utiliser dans le constructeur.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Texte</th>
                                <th>Utilisé sur</th>
                                <th>Dernière modification</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($texts as $text): ?>
                                <?php $pages = $usage[(int)$text->id] ?? []; ?>
                                <tr data-vt-text-id="<?= (int)$text->id ?>">
                                    <td>
                                        <strong><?= Html::encode((string)$text->title) ?></strong>
                                        <?php if (trim((string)$text->subtitle) !== ''): ?>
                                            <div class="small text-body-secondary"><?= Html::encode((string)$text->subtitle) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (empty($pages)): ?>
                                            <span class="text-body-secondary small">Non utilisé</span>
                                        <?php else: ?>
                                            <?php foreach ($pages as $page): ?>
                                                <a class="badge text-bg-light text-decoration-none me-1" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>"><?= Html::encode((string)$page->title) ?></a>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $text->updated_at ? Html::encode(Yii::$app->formatter->asDatetime($text->updated_at, 'short')) : '-' ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/view', 'id' => $text->id])) ?>">Voir</a>
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/text/edit', 'id' => $text->id])) ?>">Modifier</a>
                                        <form method="post" action="<?= Html::encode(Url::to(['/vitrine/text/delete', 'id' => $text->id])) ?>" class="d-inline" data-vt-confirm="Supprimer le texte « <?= Html::encode((string)$text->title) ?> » ?">
                                            <?= $csrf ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
