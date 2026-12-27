<?php

use humhub\helpers\Html;

/* @var $article array<string, mixed> */

$cover = is_array($article['cover'] ?? null) ? $article['cover'] : null;
$url = (string)($article['url'] ?? '');
$title = (string)($article['title'] ?? '');
$categoryLabel = trim((string)($article['category_label'] ?? ''));
$dateLabel = trim((string)($article['date_label'] ?? ''));
$dateIso = trim((string)($article['date_iso'] ?? ''));
$excerpt = trim((string)($article['excerpt'] ?? ''));
$coverRatio = 3 / 2;
if ($cover !== null) {
    $coverWidth = (int)($cover['width'] ?? 0);
    $coverHeight = (int)($cover['height'] ?? 0);
    $rawRatio = $coverWidth > 0 && $coverHeight > 0
        ? $coverWidth / $coverHeight
        : (float)($cover['ratio'] ?? 0);
    if ($rawRatio > 0) {
        $coverRatio = $rawRatio;
    }
}
?>
<article class="vt-blog-card<?= $cover === null ? ' vt-blog-card--no-cover' : '' ?>">
    <?php if ($cover !== null): ?>
        <a
            class="vt-blog-card__media"
            href="<?= Html::encode($url) ?>"
            tabindex="-1"
            aria-hidden="true"
            style="--vt-cover-ratio: <?= Html::encode(number_format($coverRatio, 4, '.', '')) ?>;"
        >
            <img
                src="<?= Html::encode((string)($cover['thumb'] ?? $cover['url'] ?? '')) ?>"
                alt=""
                loading="lazy"
                decoding="async"
                <?php if ((int)($cover['width'] ?? 0) > 0 && (int)($cover['height'] ?? 0) > 0): ?>
                    width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
                <?php endif; ?>
            >
        </a>
    <?php endif; ?>
    <div class="vt-blog-card__body">
        <?php if ($categoryLabel !== '' || $dateLabel !== ''): ?>
            <p class="vt-blog-meta">
                <?php if ($categoryLabel !== ''): ?>
                    <span class="vt-blog-meta__cat"><?= Html::encode($categoryLabel) ?></span>
                <?php endif; ?>
                <?php if ($dateLabel !== ''): ?>
                    <time datetime="<?= Html::encode($dateIso) ?>"><?= Html::encode($dateLabel) ?></time>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <h3 class="vt-blog-card__title">
            <a href="<?= Html::encode($url) ?>"><?= Html::encode($title) ?></a>
        </h3>
        <?php if ($excerpt !== ''): ?>
            <p class="vt-blog-card__excerpt"><?= Html::encode($excerpt) ?></p>
        <?php endif; ?>
        <a class="vt-blog-card__more" href="<?= Html::encode($url) ?>">Lire l’article</a>
    </div>
</article>
