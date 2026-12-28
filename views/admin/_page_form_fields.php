<?php

use humhub\helpers\Html;

/* @var $page \humhub\modules\vitrine\models\Page */

$page = $page ?? null;
if ($page === null) {
    return;
}
?>
<div class="row g-3">
    <div class="col-md-4">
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
    <div class="col-md-4">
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
    <div class="col-md-4">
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
    <div class="col-md-6">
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
    </div>
    <div class="col-md-6">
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
