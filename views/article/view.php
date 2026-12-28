<?php

use humhub\helpers\Html;

/* @var $article array<string, mixed> */
/* @var $previous array<string, mixed>|null */
/* @var $next array<string, mixed>|null */
/* @var $related array<int, array<string, mixed>> */
/* @var $backUrl string */
/* @var $blogPageTitle string */
?>
<div class="vt-article-page">
    <div class="vt-article-page__top">
        <a class="vt-back-link" href="<?= Html::encode($backUrl) ?>">← <?= Html::encode($blogPageTitle) ?></a>
    </div>

    <?= $this->render('@vitrine/views/article/_content', [
        'article' => $article,
        'previewOnly' => false,
    ]) ?>

    <?php if ($previous !== null || $next !== null): ?>
        <nav class="vt-article-pager" aria-label="Articles précédent et suivant">
            <?php if ($previous !== null): ?>
                <a class="vt-article-pager__link vt-article-pager__link--previous" href="<?= Html::encode((string)($previous['url'] ?? '')) ?>" rel="prev">
                    <span class="vt-article-pager__label">← Précédent</span>
                    <strong class="vt-article-pager__title"><?= Html::encode((string)($previous['title'] ?? '')) ?></strong>
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <?php if ($next !== null): ?>
                <a class="vt-article-pager__link vt-article-pager__link--next" href="<?= Html::encode((string)($next['url'] ?? '')) ?>" rel="next">
                    <span class="vt-article-pager__label">Suivant →</span>
                    <strong class="vt-article-pager__title"><?= Html::encode((string)($next['title'] ?? '')) ?></strong>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
        <section class="vt-section vt-article-related">
            <div class="vt-section__head">
                <div>
                    <h2 class="vt-section__title">À lire aussi</h2>
                </div>
                <a class="vt-back-link" href="<?= Html::encode($backUrl) ?>">Tout le journal</a>
            </div>
            <div class="vt-blog-grid">
                <?php foreach ($related as $relatedArticle): ?>
                    <?= $this->render('@vitrine/views/blog/_card', ['article' => $relatedArticle]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
