<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\assets\VitrineBuilderAsset;
use humhub\modules\vitrine\models\Page;
use yii\helpers\Url;

/* @var $pages Page[] */
/* @var $pageChanges array<int, array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}> */

VitrineAsset::register($this);
VitrineBuilderAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="vtb-app vtb-root-app">
    <?= $this->render('_vtb_hub_bar', ['activeTab' => 'pages']) ?>
    <main class="vtb-root-main">
        <div class="vtb-root-wrap">
            <div class="vtb-root-crumbs">
                <?= $this->render('@vitrine/views/_workbench_crumbs', ['crumbs' => [
                    ['label' => 'Vitrine', 'current' => true],
                ]]) ?>
            </div>
            <h1 class="vtb-root-title">Pages du site public</h1>
<div class="vt-admin">
    <div class="panel panel-default">
        <div class="panel-body">
            <div class="vt-admin-toolbar">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/vitrine/admin/edit'])) ?>">Nouvelle page</a>
                    <span class="text-body-secondary small" data-vt-sort-status hidden>Enregistrement de l’ordre…</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
                </div>
            </div>

            <?php if (empty($pages)): ?>
                <p class="text-body-secondary mb-0">Aucune page pour l’instant. Créez une première page pour construire la vitrine.</p>
            <?php else: ?>
                <p class="text-body-secondary small">
                    Glissez une page par sa poignée <span class="vt-drag-handle-example" aria-hidden="true"><i class="fa fa-bars"></i></span> pour modifier l’ordre du menu.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Page</th>
                                <th>URL</th>
                                <th>Statut</th>
                                <th>Dernière publication</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody
                            data-vt-sortable-pages
                            data-vt-reorder-url="<?= Html::encode(Url::to(['/vitrine/admin/reorder'])) ?>"
                            data-vt-csrf="<?= Html::encode(Yii::$app->request->csrfToken) ?>"
                            data-vt-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
                        >
                            <?php foreach ($pages as $page): ?>
                                <?php
                                $status = $page->getStatus();
                                $statusClass = $status === Page::STATUS_PUBLISHED
                                    ? 'text-bg-success'
                                    : ($status === Page::STATUS_MODIFIED ? 'text-bg-warning' : 'text-bg-secondary');
                                $changeSummary = is_array($pageChanges[(int)$page->id] ?? null)
                                    ? $pageChanges[(int)$page->id]
                                    : ['items' => [], 'oldest_at' => null];
                                $oldestChangeAt = trim((string)($changeSummary['oldest_at'] ?? ''));
                                $changeTitles = implode(' ; ', array_map(
                                    static fn(array $item): string => (string)($item['label'] ?? ''),
                                    (array)($changeSummary['items'] ?? [])
                                ));
                                ?>
                                <tr data-vt-page-id="<?= (int)$page->id ?>">
                                    <td>
                                        <span
                                            class="vt-drag-handle"
                                            data-vt-page-drag-handle
                                            title="Glisser pour réordonner"
                                            aria-label="Glisser pour réordonner la page <?= Html::encode($page->title) ?>"
                                        ><i class="fa fa-bars" aria-hidden="true"></i></span>
                                        <strong><?= Html::encode($page->title) ?></strong>
                                        <?php if (!(bool)$page->show_in_menu): ?>
                                            <span class="badge text-bg-light ms-1">Hors menu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code>/vitrine/page?slug=<?= Html::encode($page->slug) ?></code>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statusClass ?>"><?= Html::encode($page->getStatusLabel()) ?></span>
                                        <?php if ($page->isPublished() && $oldestChangeAt !== ''): ?>
                                            <div class="small vt-unpublished-date mt-1" title="<?= Html::encode($changeTitles) ?>">
                                                Non publié depuis le <?= Html::encode(Yii::$app->formatter->asDatetime($oldestChangeAt, 'short')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($page->published_at): ?>
                                            <?= Html::encode(Yii::$app->formatter->asDatetime($page->published_at, 'short')) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">Jamais publiée</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Modifier</a>
                                        <form
                                            method="post"
                                            action="<?= Html::encode(Url::to(['/vitrine/admin/delete', 'id' => $page->id])) ?>"
                                            class="d-inline"
                                            data-vt-confirm="Supprimer la page « <?= Html::encode($page->title) ?> » et toutes ses versions publiées ?"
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
        </div>
    </main>
</div>
