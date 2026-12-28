<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\PostTagService;
use humhub\modules\vitrine\models\PostPresentation;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */
/* @var $blogArticles array<int, array{post: \humhub\modules\post\models\Post, presentation: PostPresentation, data: array<string, mixed>, eligible: bool, images: array<int, array{id: int, title: string, thumb: string}>, selected_image_ids: int[], preview: array<string, mixed>}> */
/* @var $blogCounts array{published: int} */

$width = (string)($settings['width'] ?? 'wide');
$limit = (int)($content['limit'] ?? 9);
$limit = max(1, min(24, $limit));
$showFilter = !array_key_exists('show_filter', $content) || (bool)$content['show_filter'];
$blogArticles = is_array($blogArticles ?? null) ? $blogArticles : [];
$publishedCount = (int)($blogCounts['published'] ?? count($blogArticles));
$presentationCatalog = PostPresentation::presentationOptions();
$previewUrl = Url::to(['/vitrine/admin/post-preview']);
?>
<div class="alert alert-info">
    Ce bloc affiche le journal public du club.
    Les articles sont des posts du fil HumHub tagués Article Vitrine par un administrateur.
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

<hr>

<div class="vt-event-section">
    <h4 class="h5">Articles publiés sur la Vitrine (<span data-vt-blog-count><?= $publishedCount ?></span>)</h4>

    <div
        class="vt-event-history"
        data-vt-post-rows
        data-vt-post-preview-url="<?= Html::encode($previewUrl) ?>"
    >
        <p class="text-body-secondary" data-vt-blog-empty<?= empty($blogArticles) ? '' : ' hidden' ?>>
            Aucun article tagué pour l’instant. Rédigez un post dans le fil HumHub, publiez-le, puis cliquez sur
            « Publier sur la Vitrine » sur l’entrée du post.
        </p>
        <?php foreach ($blogArticles as $row): ?>
                <?php
                $post = $row['post'];
                $presentation = $row['presentation'];
                $data = is_array($row['data'] ?? null) ? $row['data'] : [];
                $postId = (int)$post->id;
                $title = (string)($data['title'] ?? '');
                $cover = is_array($data['cover'] ?? null) ? $data['cover'] : null;
                $meta = array_filter([
                    trim((string)($data['date_label'] ?? '')),
                    trim((string)($data['category_label'] ?? '')),
                ], static fn (string $value): bool => $value !== '');
                $presValue = PostPresentation::normalizePresentation($presentation->presentation ?? PostPresentation::DEFAULT_PRESENTATION);
                $selectedDescription = (string)($presentationCatalog[$presValue]['description'] ?? '');
                $textSide = GalleryPresentation::normalizeTextSide($presentation->text_side ?? null);
                $textWidth = GalleryPresentation::normalizeTextWidth($presentation->text_width ?? null);
                $presOptions = $presentation->getPresentationOptionsArray();
                $category = (string)($presentation->category ?? '');
                $featuredWidth = PostPresentation::normalizeFeaturedImageWidth($presentation->featured_image_width ?? PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH);
                $slug = (string)($presentation->slug ?? '');
                $images = is_array($row['images'] ?? null) ? $row['images'] : [];
                $imageIds = array_map('intval', array_column($images, 'id'));
                $coverId = (int)($presentation->cover_file_id ?? 0);
                if ($coverId > 0 && !in_array($coverId, $imageIds, true)) {
                    $coverId = 0;
                }
                $showOtherImages = (int)($presentation->show_other_images ?? 1) === 1;
                $preview = is_array($row['preview'] ?? null) ? $row['preview'] : [];
                ?>
                <div
                    class="vt-event-history-row vt-post-row"
                    data-vt-post-row
                    data-post-id="<?= $postId ?>"
                    data-vt-image-count="<?= count($images) ?>"
                >
                    <div class="vt-event-history-row__summary">
                        <div class="vt-event-history-row__thumb" aria-hidden="true">
                            <?php if ($cover !== null && trim((string)($cover['thumb'] ?? $cover['url'] ?? '')) !== ''): ?>
                                <img src="<?= Html::encode((string)($cover['thumb'] ?? $cover['url'] ?? '')) ?>" alt="" loading="lazy" decoding="async">
                            <?php endif; ?>
                        </div>
                        <div class="vt-event-history-row__main">
                            <div class="vt-event-history-row__title">
                                <strong><?= Html::encode($title) ?></strong>
                                <?php if (empty($row['eligible'])): ?>
                                    <span class="badge text-bg-warning ms-1">Non public — masqué sur la Vitrine</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($meta)): ?>
                                <div class="vt-event-history-row__meta text-body-secondary small"><?= Html::encode(implode(' · ', $meta)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="vt-event-history-row__actions">
                            <button
                                type="button"
                                class="btn btn-sm btn-light"
                                data-vt-article-toggle
                                data-mode="view"
                                aria-expanded="false"
                                aria-controls="vt-post-details-<?= $postId ?>"
                            >Voir</button>
                            <button
                                type="button"
                                class="btn btn-sm btn-light"
                                data-vt-article-toggle
                                data-mode="edit"
                                aria-expanded="false"
                                aria-controls="vt-post-details-<?= $postId ?>"
                            >Modifier</button>
                            <button
                                type="button"
                                class="btn btn-sm btn-light"
                                data-vt-source-modal
                                data-url="<?= Html::encode($post->getUrl()) ?>"
                                data-title="Post dans le fil — <?= Html::encode($title) ?>"
                            >Ouvrir dans le fil</button>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-vt-post-untag
                                data-post-id="<?= $postId ?>"
                                data-tag-url="<?= Html::encode(Url::to(['/vitrine/admin/post-tag'])) ?>"
                                data-vt-tag-confirm="<?= Html::encode(PostTagService::REMOVE_CONFIRM) ?>"
                                data-vt-tag-confirm-title="Retirer de la Vitrine"
                            >Retirer</button>
                        </div>
                    </div>

                    <div class="vt-event-history-row__details vt-post-row__details" id="vt-post-details-<?= $postId ?>" hidden>
                        <p class="text-body-secondary small mb-2">
                            Le texte et les images du post se modifient dans le fil. Ici vous réglez la mise en page Journal de l’article.
                            Les changements enregistrés sont appliqués immédiatement sur la Vitrine.
                        </p>

                            <div class="row g-3 vt-presentation-row">
                                <div class="col-md-3">
                                    <label class="form-label" for="vt-post-presentation-<?= $postId ?>">Présentation</label>
                                <select
                                    class="form-select"
                                    id="vt-post-presentation-<?= $postId ?>"
                                    name="post_meta[<?= $postId ?>][presentation]"
                                    data-vt-article-presentation
                                >
                                    <?php foreach ($presentationCatalog as $modeKey => $modeOption): ?>
                                        <option
                                            value="<?= Html::encode($modeKey) ?>"
                                            title="<?= Html::encode($modeOption['description']) ?>"
                                            <?= $presValue === $modeKey ? 'selected' : '' ?>
                                        >
                                            <?= Html::encode($modeOption['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-9">
                                <div class="form-label d-none d-md-block" aria-hidden="true">&nbsp;</div>
                                <div class="vt-presentation-help" data-vt-presentation-help-for="#vt-post-presentation-<?= $postId ?>" role="note" aria-live="polite"><?= Html::encode($selectedDescription) ?></div>
                            </div>
                        </div>

                        <div
                            class="row g-3 mt-1"
                            data-vt-text-image-controls
                            data-vt-presentation-select="#vt-post-presentation-<?= $postId ?>"
                            <?= $presValue === GalleryPresentation::TEXT_IMAGE_MODE ? '' : 'hidden' ?>
                        >
                            <div class="col-md-3">
                                <label class="form-label" for="vt-post-text-side-<?= $postId ?>">Position du texte</label>
                                <select class="form-select" id="vt-post-text-side-<?= $postId ?>" name="post_meta[<?= $postId ?>][text_side]">
                                    <?php foreach (GalleryPresentation::textSideOptions() as $sideKey => $sideLabel): ?>
                                        <option value="<?= Html::encode($sideKey) ?>" <?= $textSide === $sideKey ? 'selected' : '' ?>>
                                            <?= Html::encode($sideLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <div class="vt-range-inline">
                                    <label class="form-label" for="vt-post-text-width-<?= $postId ?>">
                                        Largeur de la colonne texte <span data-vt-text-width-output><?= (int)$textWidth ?> %</span>
                                    </label>
                                    <input
                                        type="range"
                                        class="form-range"
                                        id="vt-post-text-width-<?= $postId ?>"
                                        name="post_meta[<?= $postId ?>][text_width]"
                                        min="<?= GalleryPresentation::MIN_TEXT_WIDTH ?>"
                                        max="<?= GalleryPresentation::MAX_TEXT_WIDTH ?>"
                                        step="5"
                                        value="<?= (int)$textWidth ?>"
                                        data-vt-text-width-input
                                    >
                                </div>
                            </div>
                        </div>

                        <?= $this->render('@vitrine/views/_presentation_option_fields', [
                            'idPrefix' => 'vt-post-' . $postId,
                            'selectId' => 'vt-post-presentation-' . $postId,
                            'presentationOptions' => $presOptions,
                            'currentMode' => $presValue,
                            'namePrefix' => 'post_meta[' . $postId . '][presentation_options]',
                        ]) ?>

                        <div class="vt-event-poster-row__editor">
                            <div class="vt-event-poster-row__media">
                                <div class="vt-event-poster-row__label">Illustration</div>
                                <?php if (empty($images)): ?>
                                    <p class="vt-event-poster-row__empty-note">Aucune photo jointe à ce post.</p>
                                <?php else: ?>
                                    <div class="vt-event-candidates" role="radiogroup" aria-label="Illustration pour <?= Html::encode($title) ?>">
                                        <label class="vt-event-candidate vt-event-candidate--none">
                                            <input
                                                type="radio"
                                                name="post_meta[<?= $postId ?>][cover_file_id]"
                                                value=""
                                                data-vt-article-illustration
                                                <?= $coverId <= 0 ? 'checked' : '' ?>
                                            >
                                            <span>Aucune illustration</span>
                                        </label>
                                        <?php foreach ($images as $image): ?>
                                            <?php $imageId = (int)$image['id']; ?>
                                            <label class="vt-event-candidate">
                                                <input
                                                    type="radio"
                                                    name="post_meta[<?= $postId ?>][cover_file_id]"
                                                    value="<?= $imageId ?>"
                                                    data-vt-article-illustration
                                                    <?= $coverId === $imageId ? 'checked' : '' ?>
                                                >
                                                <img src="<?= Html::encode((string)$image['thumb']) ?>" alt="" loading="lazy" decoding="async">
                                                <span class="vt-event-candidate__title"><?= Html::encode((string)$image['title']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="vt-event-poster-row__side">
                                <div>
                                    <input type="hidden" name="post_meta[<?= $postId ?>][show_other_images]" value="0">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            id="vt-post-gallery-<?= $postId ?>"
                                            name="post_meta[<?= $postId ?>][show_other_images]"
                                            value="1"
                                            data-vt-article-show-gallery
                                            <?= $showOtherImages && $coverId > 0 && count($images) > 1 ? 'checked' : '' ?>
                                            <?= ($coverId <= 0 || count($images) <= 1) ? 'disabled' : '' ?>
                                        >
                                        <label class="form-check-label small" for="vt-post-gallery-<?= $postId ?>">
                                            Afficher les autres photos jointes
                                        </label>
                                    </div>
                                    <div class="form-text">
                                        <?= count($images) > 1 ? 'Les autres photos seront affichées avec l’illustration dans l’article.' : 'Aucune autre photo jointe à ce post.' ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-3 align-items-start">
                            <div class="col-md-4">
                                <label class="form-label" for="vt-post-category-<?= $postId ?>">Catégorie</label>
                                <select class="form-select" id="vt-post-category-<?= $postId ?>" name="post_meta[<?= $postId ?>][category]">
                                    <option value="">Sans catégorie</option>
                                    <?php foreach (PostPresentation::categoryOptions() as $key => $label): ?>
                                        <option value="<?= Html::encode($key) ?>" <?= $category === $key ? 'selected' : '' ?>>
                                            <?= Html::encode($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="vt-post-featured-width-<?= $postId ?>">Largeur de la couverture dans l’encart « À la une »</label>
                                <select class="form-select" id="vt-post-featured-width-<?= $postId ?>" name="post_meta[<?= $postId ?>][featured_image_width]">
                                    <?php foreach (PostPresentation::featuredImageWidthOptions() as $widthValue => $widthLabel): ?>
                                        <option value="<?= (int)$widthValue ?>" <?= $featuredWidth === (int)$widthValue ? 'selected' : '' ?>>
                                            <?= Html::encode($widthLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="vt-post-slug-<?= $postId ?>">Identifiant dans l’URL (slug)</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="vt-post-slug-<?= $postId ?>"
                                    name="post_meta[<?= $postId ?>][slug]"
                                    value="<?= Html::encode($slug) ?>"
                                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                                    placeholder="ex. exposition-annuelle-2026"
                                >
                            </div>
                        </div>

                        <div class="vt-event-poster-row__preview">
                            <div class="vt-event-poster-row__label">Aperçu de la page de l’article</div>
                            <div class="vt-event-preview" data-vt-post-preview>
                                <?= $this->render('@vitrine/views/article/_content', [
                                    'article' => $preview,
                                    'previewOnly' => true,
                                ]) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
    </div>

    <p class="text-body-secondary small mt-2 mb-0">
        Pour ajouter un article : publiez un post dans le fil HumHub, puis cliquez sur « Publier sur la Vitrine » sur son entrée.
    </p>
</div>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
