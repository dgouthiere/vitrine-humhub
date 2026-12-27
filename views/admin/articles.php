<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\Article;
use yii\helpers\Url;

/* @var $articles Article[] */
/* @var $blogPage \humhub\modules\vitrine\models\Page|null */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>">← Pages de la vitrine</a>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/config'])) ?>">Réglages</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($blogPage !== null): ?>
                <a class="btn btn-sm btn-light" href="<?= Html::encode($blogPage->isPublished() ? $blogPage->getPublicUrl() : $blogPage->getPreviewUrl()) ?>" target="_blank" rel="noopener">Voir la page Journal</a>
            <?php endif; ?>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading d-flex flex-wrap align-items-center justify-content-between gap-2">
            <strong>Journal</strong> — articles du club
            <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to(['/vitrine/admin/article'])) ?>">Nouvel article</a>
        </div>
        <div class="panel-body">
            <?php if (empty($articles)): ?>
                <p class="text-body-secondary">Aucun article pour l’instant. Créez un premier article pour raconter une exposition, un projet, une sortie ou la vie du club.</p>
                <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/vitrine/admin/article'])) ?>">Écrire le premier article</a>
            <?php else: ?>
                <p class="text-body-secondary small">
                    Un article <strong>publié</strong> est visible immédiatement sur le site public. Un brouillon reste réservé à l’administration.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Catégorie</th>
                                <th>Statut</th>
                                <th>Date de publication</th>
                                <th>Dernière modification</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $article): ?>
                                <?php
                                $isPublished = $article->isPublished();
                                $statusClass = $isPublished ? 'text-bg-success' : 'text-bg-secondary';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= Html::encode((string)$article->title) ?></strong>
                                        <div class="small text-body-secondary">
                                            <code>/vitrine/journal/<?= Html::encode((string)$article->slug) ?></code>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($article->getCategoryLabel() !== ''): ?>
                                            <?= Html::encode($article->getCategoryLabel()) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statusClass ?>"><?= Html::encode(Article::statusOptions()[$article->status] ?? (string)$article->status) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($article->published_at): ?>
                                            <?= Html::encode(Yii::$app->formatter->asDate($article->published_at, 'long')) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($article->updated_at): ?>
                                            <?= Html::encode(Yii::$app->formatter->asDatetime($article->updated_at, 'short')) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/article', 'id' => $article->id])) ?>">Modifier</a>
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode($article->getPreviewUrl()) ?>" target="_blank" rel="noopener">Aperçu</a>
                                        <?php if ($isPublished): ?>
                                            <a class="btn btn-sm btn-light" href="<?= Html::encode($article->getPublicUrl()) ?>" target="_blank" rel="noopener">Voir</a>
                                        <?php endif; ?>
                                        <form
                                            method="post"
                                            action="<?= Html::encode(Url::to(['/vitrine/admin/delete-article', 'id' => $article->id])) ?>"
                                            class="d-inline"
                                            data-vt-confirm="Supprimer l’article « <?= Html::encode((string)$article->title) ?> » ?"
                                        >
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
