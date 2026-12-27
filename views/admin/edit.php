<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\Page;
use yii\helpers\Url;

/* @var $page Page */
/* @var $containers Container[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$isNew = $page->isNewRecord;
$formUrl = $isNew
    ? Url::to(['/vitrine/admin/edit'])
    : Url::to(['/vitrine/admin/edit', 'id' => $page->id]);
$status = $page->getStatus();
$statusClass = $status === Page::STATUS_PUBLISHED
    ? 'text-bg-success'
    : ($status === Page::STATUS_MODIFIED ? 'text-bg-warning' : 'text-bg-secondary');
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>">← Toutes les pages</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/articles'])) ?>">Journal</a>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/config'])) ?>">Réglages</a>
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
            <?= $isNew ? 'Nouvelle page' : 'Page : ' . Html::encode($page->title) ?>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($formUrl) ?>">
                <?= $csrf ?>

                <div class="mb-3">
                    <label class="form-label" for="vt-page-title">Titre de la page</label>
                    <input
                        type="text"
                        class="form-control"
                        id="vt-page-title"
                        name="Page[title]"
                        value="<?= Html::encode((string)$page->title) ?>"
                        required
                    >
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="vt-page-slug">Identifiant dans l’URL (slug)</label>
                        <input
                            type="text"
                            class="form-control"
                            id="vt-page-slug"
                            name="Page[slug]"
                            value="<?= Html::encode((string)$page->slug) ?>"
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            placeholder="ex. a-propos"
                        >
                        <div class="form-text">Laissez vide pour le générer depuis le titre.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="vt-page-menu-label">Libellé dans le menu (optionnel)</label>
                        <input
                            type="text"
                            class="form-control"
                            id="vt-page-menu-label"
                            name="Page[menu_label]"
                            value="<?= Html::encode((string)$page->menu_label) ?>"
                            placeholder="Par défaut : le titre de la page"
                        >
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="vt-page-meta">Description pour les moteurs de recherche</label>
                    <textarea class="form-control" id="vt-page-meta" name="Page[meta_description]" rows="2" maxlength="500"><?= Html::encode((string)$page->meta_description) ?></textarea>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-12 d-flex flex-column justify-content-end">
                        <div class="form-check">
                            <input type="hidden" name="Page[is_home]" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="vt-page-home"
                                name="Page[is_home]"
                                value="1"
                                <?= (bool)$page->is_home ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="vt-page-home">Page d’accueil de la vitrine</label>
                        </div>
                        <div class="form-check">
                            <input type="hidden" name="Page[show_in_menu]" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="vt-page-menu"
                                name="Page[show_in_menu]"
                                value="1"
                                <?= (bool)$page->show_in_menu ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="vt-page-menu">Afficher dans le menu du site</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer la page</button>
                    <?php if (!$isNew): ?>
                        <a class="btn btn-light" href="<?= Html::encode($page->getPreviewUrl()) ?>" target="_blank" rel="noopener">Aperçu du brouillon</a>
                        <?php if ($page->isPublished()): ?>
                            <a class="btn btn-light" href="<?= Html::encode($page->getPublicUrl()) ?>" target="_blank" rel="noopener">Voir la page publiée</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if ($isNew): ?>
        <div class="alert alert-info">
            Enregistrez d’abord la page pour pouvoir ajouter et organiser ses conteneurs.
        </div>
    <?php else: ?>
        <div class="panel panel-default">
            <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <strong>Statut :</strong>
                    <span class="badge <?= $statusClass ?>"><?= Html::encode($page->getStatusLabel()) ?></span>
                    <?php if ($page->published_at): ?>
                        <span class="text-body-secondary ms-2">
                            Dernière publication : <?= Html::encode(Yii::$app->formatter->asDatetime($page->published_at, 'short')) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($page->isPublished() && $page->hasUnpublishedChanges()): ?>
                        <div class="text-warning small mt-1">Des modifications ne sont pas encore publiées.</div>
                    <?php endif; ?>
                </div>
                <form
                    method="post"
                    action="<?= Html::encode(Url::to(['/vitrine/admin/publish', 'id' => $page->id])) ?>"
                >
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-primary">
                        <?= $page->isPublished() ? 'Republier la page' : 'Publier la page' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">
                Conteneurs de la page
            </div>
            <div class="panel-body">
                <?php if (empty($containers)): ?>
                    <p class="text-body-secondary">Aucun conteneur pour l’instant. Ajoutez un premier bloc de contenu ci-dessous.</p>
                <?php else: ?>
                    <?php foreach ($containers as $index => $container): ?>
                        <div class="vt-container-item">
                            <div>
                                <div class="vt-container-item__title">
                                    <?= (int)$index + 1 ?>. <?= Html::encode($container->getTypeLabel()) ?>
                                </div>
                                <div class="vt-container-item__meta">
                                    <?= Html::encode($container->getSummary()) ?>
                                </div>
                            </div>
                            <div class="vt-container-item__actions">
                                <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/container', 'id' => $container->id])) ?>">Modifier</a>

                                <?php if ($index > 0): ?>
                                    <form method="post" action="<?= Html::encode(Url::to(['/vitrine/admin/move-container', 'id' => $container->id])) ?>">
                                        <?= $csrf ?>
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn btn-sm btn-light" title="Monter" aria-label="Monter">↑</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($index < count($containers) - 1): ?>
                                    <form method="post" action="<?= Html::encode(Url::to(['/vitrine/admin/move-container', 'id' => $container->id])) ?>">
                                        <?= $csrf ?>
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn btn-sm btn-light" title="Descendre" aria-label="Descendre">↓</button>
                                    </form>
                                <?php endif; ?>

                                <form
                                    method="post"
                                    action="<?= Html::encode(Url::to(['/vitrine/admin/delete-container', 'id' => $container->id])) ?>"
                                    data-vt-confirm="Supprimer ce conteneur ?"
                                >
                                    <?= $csrf ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <hr>

                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (Container::typeOptions() as $type => $label): ?>
                        <form method="post" action="<?= Html::encode(Url::to(['/vitrine/admin/add-container', 'id' => $page->id])) ?>">
                            <?= $csrf ?>
                            <input type="hidden" name="type" value="<?= Html::encode($type) ?>">
                            <button type="submit" class="btn btn-light">+ <?= Html::encode($label) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
