<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */

$width = (string)($settings['width'] ?? 'wide');
$limit = (int)($content['limit'] ?? 9);
$limit = max(1, min(24, $limit));
$showFilter = !array_key_exists('show_filter', $content) || (bool)$content['show_filter'];
?>
<div class="alert alert-info">
    Ce bloc affiche le <strong>journal du club</strong> : article à la une, cartes et filtre par catégorie.
    Les articles sont gérés à part, dans la liste du journal ; un article publié apparaît immédiatement sur la vitrine,
    sans avoir à republier la page.
    <div class="mt-2">
        <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/articles'])) ?>" target="_blank" rel="noopener">
            Gérer les articles du journal
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="vt-blog-title">Titre de la section (optionnel)</label>
        <input type="text" class="form-control" id="vt-blog-title" name="title" value="<?= Html::encode((string)($content['title'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="vt-blog-subtitle">Sous-titre (optionnel)</label>
        <input type="text" class="form-control" id="vt-blog-subtitle" name="subtitle" value="<?= Html::encode((string)($content['subtitle'] ?? '')) ?>">
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-3">
        <label class="form-label" for="vt-blog-limit">Articles par page</label>
        <input type="number" class="form-control" id="vt-blog-limit" name="limit" min="1" max="24" value="<?= $limit ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="vt-blog-width">Largeur du bloc</label>
        <select class="form-select" id="vt-blog-width" name="width">
            <option value="normal" <?= $width === 'normal' ? 'selected' : '' ?>>Normale</option>
            <option value="wide" <?= $width === 'wide' ? 'selected' : '' ?>>Large</option>
        </select>
    </div>
    <div class="col-md-6 d-flex flex-column justify-content-end">
        <div class="form-check">
            <input type="hidden" name="show_filter" value="0">
            <input
                class="form-check-input"
                type="checkbox"
                id="vt-blog-filter"
                name="show_filter"
                value="1"
                <?= $showFilter ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="vt-blog-filter">Afficher le filtre par catégorie</label>
        </div>
    </div>
</div>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
