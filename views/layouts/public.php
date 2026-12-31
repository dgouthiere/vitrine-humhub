<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\BrandService;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\Module;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $content string */

$module = Yii::$app->getModule('vitrine');
$siteTitle = $module instanceof Module ? $module->getSiteTitle() : Yii::$app->name;
$siteSubtitle = $module instanceof Module ? $module->getSiteSubtitle() : '';
$siteName = trim($siteTitle . ' ' . $siteSubtitle);
$pages = Page::findPublishedMenu();
$currentSlug = (string)($this->params['vitrineCurrentSlug'] ?? '');
$metaDescription = trim((string)($this->params['vitrineMetaDescription'] ?? ''));
$isPreview = !empty($this->params['vitrinePreview']);
$isBuilder = !empty($this->params['vitrineBuilder']);
$previewMessage = trim((string)($this->params['vitrinePreviewMessage'] ?? ''));
$brandFontStack = $module instanceof Module ? $module->getBrandFontStack() : BrandService::fontStack(BrandService::FONT_DEFAULT);
$brandLogoUrl = $module instanceof Module ? $module->getBrandLogoUrl() : null;
$brandLogoPosition = $brandLogoUrl !== null && $module instanceof Module
    ? $module->getBrandLogoPosition()
    : BrandService::POSITION_NONE;
if ($brandLogoUrl === null || !in_array($brandLogoPosition, [BrandService::POSITION_BEFORE, BrandService::POSITION_AFTER], true)) {
    $brandLogoPosition = BrandService::POSITION_NONE;
}
$showBrandLogo = $brandLogoPosition !== BrandService::POSITION_NONE;
$homeUrl = Url::to(['/vitrine']);
$loginUrl = Url::to(['/user/auth/login']);
$dashboardUrl = Url::to(['/dashboard']);
$memberHomeUrl = $module instanceof Module ? $module->resolveMemberHomeUrl() : null;
$memberUrl = Yii::$app->user->isGuest ? $loginUrl : ($memberHomeUrl ?? $dashboardUrl);
$pageTitle = trim((string)$this->title);
$documentTitle = $pageTitle !== '' && $pageTitle !== $siteName ? $pageTitle . ' — ' . $siteName : $siteName;

// The public site is intentionally standalone: no HumHub theme/core assets,
// only the small vitrine stylesheet and script.
$assetsUrl = $module instanceof Module ? $module->getAssetsUrl() : '';
$publicCssFiles = [
    'brand-fonts.css',
    'public-base.css',
    'presentations.css',
    'events.css',
    'lightbox.css',
    'member-blocks.css',
    'member-area.css',
    'member-pages.css',
    'event-posters.css',
    'journal.css',
];
if ($isBuilder) {
    $publicCssFiles[] = 'builder-frame.css';
}
$jsVersion = @filemtime(Yii::getAlias('@vitrine/resources/js/vitrine.js')) ?: '';
$builderFrameVersion = @filemtime(Yii::getAlias('@vitrine/resources/js/vitrine-builder-frame.js')) ?: '';
?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($documentTitle) ?></title>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= Html::encode($metaDescription) ?>">
    <?php endif; ?>
    <?php foreach ($publicCssFiles as $cssFile): ?>
        <?php $cssVersion = @filemtime(Yii::getAlias('@vitrine/resources/css/' . $cssFile)) ?: ''; ?>
        <link rel="stylesheet" href="<?= Html::encode($assetsUrl . '/css/' . $cssFile . '?v=' . $cssVersion) ?>">
    <?php endforeach; ?>
</head>
<body class="vt-site<?= $isBuilder ? ' vt-builder-frame' : '' ?>" style="--vt-serif: <?= Html::encode($brandFontStack) ?>;">

<?php if ($isPreview && !$isBuilder): ?>
    <p class="vt-preview-banner">
        <?= Html::encode($previewMessage !== '' ? $previewMessage : 'Aperçu du brouillon — cette page n’est pas encore publiée sur le site public.') ?>
    </p>
<?php endif; ?>

<header class="vt-header">
    <div class="vt-wrap vt-header__inner">
        <a
            class="vt-brand<?= $showBrandLogo ? ' vt-brand--logo-' . Html::encode($brandLogoPosition) : '' ?>"
            href="<?= Html::encode($homeUrl) ?>"
            aria-label="<?= Html::encode($siteName) ?> — Accueil"
        >
            <?php if ($showBrandLogo && $brandLogoPosition === BrandService::POSITION_BEFORE): ?>
                <img class="vt-brand__logo" src="<?= Html::encode((string)$brandLogoUrl) ?>" alt="" decoding="async">
            <?php endif; ?>
            <?php if ($showBrandLogo): ?>
                <span class="vt-brand__text">
                    <span class="vt-brand__top"><?= Html::encode($siteTitle) ?></span>
                    <?php if ($siteSubtitle !== ''): ?>
                        <span class="vt-brand__bottom"><?= Html::encode($siteSubtitle) ?></span>
                    <?php endif; ?>
                </span>
            <?php else: ?>
                <span class="vt-brand__top"><?= Html::encode($siteTitle) ?></span>
                <?php if ($siteSubtitle !== ''): ?>
                    <span class="vt-brand__bottom"><?= Html::encode($siteSubtitle) ?></span>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($showBrandLogo && $brandLogoPosition === BrandService::POSITION_AFTER): ?>
                <img class="vt-brand__logo" src="<?= Html::encode((string)$brandLogoUrl) ?>" alt="" decoding="async">
            <?php endif; ?>
        </a>

        <nav class="vt-nav" aria-label="Navigation principale">
            <?php foreach ($pages as $page): ?>
                <?php $isActive = $currentSlug !== '' && $currentSlug === $page->slug; ?>
                <a
                    class="vt-nav__link<?= $isActive ? ' is-active' : '' ?>"
                    href="<?= Html::encode(Url::to(['/vitrine/page', 'slug' => $page->slug])) ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                ><?= Html::encode($page->getMenuLabel()) ?></a>
            <?php endforeach; ?>

            <a class="vt-nav__link" href="<?= Html::encode($memberUrl) ?>">Espace membres</a>
        </nav>
    </div>
</header>

<main class="vt-main" id="main-content">
    <div class="vt-wrap">
        <?= $content ?>
    </div>
</main>

<footer class="vt-footer">
    <div class="vt-wrap vt-footer__inner">
        <p>&copy; <?= date('Y') ?> <?= Html::encode($siteName) ?></p>
    </div>
</footer>

<script src="<?= Html::encode($assetsUrl . '/js/vitrine.js?v=' . $jsVersion) ?>"></script>
<?php if ($isBuilder): ?>
    <script src="<?= Html::encode($assetsUrl . '/js/vitrine-builder-frame.js?v=' . $builderFrameVersion) ?>"></script>
<?php endif; ?>
</body>
</html>
