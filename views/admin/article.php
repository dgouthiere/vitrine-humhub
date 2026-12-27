<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\Article;
use humhub\modules\vitrine\widgets\PhotoComposer;
use yii\helpers\Url;

/* @var $article Article */
/* @var $composerImages array<int, array<string, mixed>> */
/* @var $selectedIds int[] */
/* @var $coverId int */
/* @var $publishedDateInput string */
/* @var $errors string[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$isNew = $article->isNewRecord;
$formUrl = $isNew
    ? Url::to(['/vitrine/admin/article'])
    : Url::to(['/vitrine/admin/article', 'id' => $article->id]);
$displayErrors = !empty($errors) ? $errors : ($article->hasErrors() ? array_values($article->getFirstErrors()) : []);
$selectedFeaturedWidth = Article::normalizeFeaturedImageWidth($article->featured_image_width ?? Article::DEFAULT_FEATURED_IMAGE_WIDTH);
$featuredWidthOptions = Article::featuredImageWidthOptions();
if (!array_key_exists($selectedFeaturedWidth, $featuredWidthOptions)) {
    $featuredWidthOptions[$selectedFeaturedWidth] = $selectedFeaturedWidth . ' %';
    ksort($featuredWidthOptions);
}
$showExcerpt = !empty($article->show_excerpt);
$presentation = Article::normalizePresentation($article->presentation ?? Article::DEFAULT_PRESENTATION);
$textSide = GalleryPresentation::normalizeTextSide($article->text_side ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($article->text_width ?? null);
$presentationOptions = $article->getPresentationOptionsArray();
$presentationCatalog = Article::presentationOptions();
$selectedPresentationDescription = (string)($presentationCatalog[$presentation]['description'] ?? '');
$selectedIds = array_map('intval', (array)$selectedIds);
?>
<div class="vt-admin">
    <div class="vt-admin-toolbar">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/articles'])) ?>">← Journal</a>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>">Pages de la vitrine</a>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine/config'])) ?>">Réglages</a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (!$isNew): ?>
                <a class="btn btn-sm btn-light" href="<?= Html::encode($article->getPreviewUrl()) ?>" target="_blank" rel="noopener">Aperçu</a>
                <?php if ($article->isPublished()): ?>
                    <a class="btn btn-sm btn-light" href="<?= Html::encode($article->getPublicUrl()) ?>" target="_blank" rel="noopener">Voir l’article</a>
                <?php endif; ?>
            <?php endif; ?>
            <a class="btn btn-sm btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
        </div>
    </div>

    <?php if (!empty($displayErrors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($displayErrors as $error): ?>
                    <li><?= Html::encode((string)$error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <?= $isNew ? 'Nouvel article' : 'Article : ' . Html::encode((string)$article->title) ?>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= Html::encode($formUrl) ?>">
                <?= $csrf ?>

                <div class="mb-3">
                    <label class="form-label" for="vt-article-title">Titre de l’article</label>
                    <input
                        type="text"
                        class="form-control"
                        id="vt-article-title"
                        name="title"
                        value="<?= Html::encode((string)$article->title) ?>"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="vt-article-slug">Identifiant dans l’URL (slug)</label>
                        <input
                            type="text"
                            class="form-control"
                            id="vt-article-slug"
                            name="slug"
                            value="<?= Html::encode((string)$article->slug) ?>"
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            placeholder="ex. exposition-annuelle-2026"
                        >
                        <div class="form-text">
                            Laissez vide pour le générer depuis le titre.
                            <?php if (!$isNew && (string)$article->slug !== ''): ?>
                                URL publique : <code>/vitrine/journal/<?= Html::encode((string)$article->slug) ?></code>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="vt-article-category">Catégorie</label>
                        <select class="form-select" id="vt-article-category" name="category">
                            <option value="">Sans catégorie</option>
                            <?php foreach (Article::categoryOptions() as $key => $label): ?>
                                <option value="<?= Html::encode($key) ?>" <?= (string)$article->category === $key ? 'selected' : '' ?>>
                                    <?= Html::encode($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-4">
                        <label class="form-label" for="vt-article-published-date">Date de publication</label>
                        <input
                            type="date"
                            class="form-control"
                            id="vt-article-published-date"
                            name="published_date"
                            value="<?= Html::encode((string)$publishedDateInput) ?>"
                        >
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="vt-article-status">Statut</label>
                        <select class="form-select" id="vt-article-status" name="status">
                            <?php foreach (Article::statusOptions() as $key => $label): ?>
                                <option value="<?= Html::encode($key) ?>" <?= (string)$article->status === $key ? 'selected' : '' ?>>
                                    <?= Html::encode($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-text mb-2">
                            Un article <strong>publié</strong> apparaît immédiatement sur la page Journal du site public, sans republier la page.
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="vt-article-excerpt">Extrait / chapeau (optionnel)</label>
                    <textarea class="form-control" id="vt-article-excerpt" name="excerpt" rows="3" maxlength="1200"><?= Html::encode((string)$article->excerpt) ?></textarea>
                    <div class="form-text">Utilisé dans les listes du journal et la description ; laissez vide pour générer un extrait depuis le texte.</div>
                    <label class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="vt-article-show-excerpt" name="show_excerpt" value="1" <?= $showExcerpt ? 'checked' : '' ?>>
                        <span class="form-check-label">Afficher aussi le chapeau en tête de l’article</span>
                    </label>
                    <div class="form-text">Décoché, l’extrait n’est pas répété dans la page détail de l’article.</div>
                </div>

                <div class="mt-3">
                    <div class="row g-3 align-items-start">
                        <div class="col-md-4">
                            <label class="form-label" for="vt-article-featured-width">Largeur de l’image dans l’annonce</label>
                            <select class="form-select" id="vt-article-featured-width" name="featured_image_width">
                                <?php foreach ($featuredWidthOptions as $widthValue => $widthLabel): ?>
                                    <option value="<?= (int)$widthValue ?>" <?= $selectedFeaturedWidth === (int)$widthValue ? 'selected' : '' ?>>
                                        <?= Html::encode($widthLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <div class="form-text pt-md-4">
                                Part de la largeur occupée par la couverture quand l’article est mis en avant dans le Journal. Le texte occupe le reste (valeurs de 15 % à 60 %).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="vt-article-body">Texte de l’article</label>
                    <textarea class="form-control" id="vt-article-body" name="body" rows="16" maxlength="60000" required><?= Html::encode((string)$article->body) ?></textarea>
                    <div class="form-text">
                        Séparez les paragraphes par une ligne vide. Commencez une ligne par <code>## </code> pour créer un intertitre.
                    </div>
                </div>

                <div class="row g-3 mt-1 align-items-start">
                    <div class="col-lg-4">
                        <label class="form-label" for="vt-article-presentation">Présentation</label>
                        <select class="form-select" id="vt-article-presentation" name="presentation">
                            <?php foreach ($presentationCatalog as $modeKey => $modeOption): ?>
                                <option
                                    value="<?= Html::encode($modeKey) ?>"
                                    title="<?= Html::encode($modeOption['description']) ?>"
                                    <?= $presentation === $modeKey ? 'selected' : '' ?>
                                >
                                    <?= Html::encode($modeOption['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-8">
                        <div class="form-label d-none d-lg-block" aria-hidden="true">&nbsp;</div>
                        <div class="vt-presentation-help" data-vt-presentation-help-for="#vt-article-presentation" role="note" aria-live="polite"><?= Html::encode($selectedPresentationDescription) ?></div>
                    </div>
                </div>

                <div
                    class="row g-3 mt-1"
                    data-vt-text-image-controls
                    data-vt-presentation-select="#vt-article-presentation"
                    <?= $presentation === GalleryPresentation::TEXT_IMAGE_MODE ? '' : 'hidden' ?>
                >
                    <div class="col-md-5">
                        <label class="form-label" for="vt-article-text-side">Position du texte</label>
                        <select class="form-select" id="vt-article-text-side" name="text_side">
                            <?php foreach (GalleryPresentation::textSideOptions() as $sideKey => $sideLabel): ?>
                                <option value="<?= Html::encode($sideKey) ?>" <?= $textSide === $sideKey ? 'selected' : '' ?>>
                                    <?= Html::encode($sideLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="vt-article-text-width">
                            Largeur de la colonne texte <span data-vt-text-width-output><?= (int)$textWidth ?> %</span>
                        </label>
                        <input
                            type="range"
                            class="form-range"
                            id="vt-article-text-width"
                            name="text_width"
                            min="<?= GalleryPresentation::MIN_TEXT_WIDTH ?>"
                            max="<?= GalleryPresentation::MAX_TEXT_WIDTH ?>"
                            step="5"
                            value="<?= (int)$textWidth ?>"
                            data-vt-text-width-input
                        >
                    </div>
                </div>

                <?= $this->render('@vitrine/views/_presentation_option_fields', [
                    'idPrefix' => 'vt-article',
                    'selectId' => 'vt-article-presentation',
                    'presentationOptions' => $presentationOptions,
                    'currentMode' => $presentation,
                ]) ?>

                <hr>

                <h4 class="mb-3">Photos de l’article</h4>

                <?= PhotoComposer::widget([
                    'idPrefix' => 'vt-article-composer',
                    'selectedIds' => $selectedIds,
                    'images' => $composerImages,
                    'mode' => $presentation === Article::PRESENTATION_CLASSIC ? 'classic' : $presentation,
                    'defaultMode' => Article::PRESENTATION_CLASSIC,
                    'columns' => 3,
                    'showCover' => true,
                    'coverImageId' => (int)$coverId,
                    'intro' => (string)$article->body,
                    'title' => (string)$article->title,
                    'textSide' => $textSide,
                    'textWidth' => $textWidth,
                    'presentationOptions' => $presentationOptions,
                    'modeInputSelector' => '#vt-article-presentation',
                    'titleInputSelector' => '#vt-article-title',
                    'introInputSelector' => '#vt-article-body',
                    'textSideInputSelector' => '#vt-article-text-side',
                    'textWidthInputSelector' => '#vt-article-text-width',
                    'storyFormatInputSelector' => '#vt-article-story-format',
                    'showCaptionsInputSelector' => '#vt-article-show-captions',
                    'viewerDelayInputSelector' => '#vt-article-viewer-delay',
                    'introOutsideEditorial' => false,
                    'context' => 'article',
                ]) ?>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer l’article</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/articles'])) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
