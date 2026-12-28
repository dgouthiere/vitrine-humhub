<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\MemberService;
use yii\helpers\Url;

/* @var $member array<string, mixed> */
/* @var $prev array{slug: string, name: string, portrait_url: string}|null */
/* @var $next array{slug: string, name: string, portrait_url: string}|null */
/* @var $styleOptions array<string, array{label: string, description: string}> */

VitrineAsset::register($this);

$name = trim((string)($member['display_name'] ?? ''));
$slug = trim((string)($member['slug'] ?? ''));
$memberUrl = Url::to(['/vitrine/members/view', 'slug' => $slug]);
$indexUrl = Url::to(['/vitrine/members/index']);
$portraitUrl = trim((string)($member['portrait_url'] ?? ''));
$bio = trim((string)($member['bio'] ?? ''));
$links = MemberService::profileLinks($member);
$hasEmailLink = false;
$seriesList = is_array($member['series'] ?? null) ? $member['series'] : [];
$seriesTotal = count($seriesList);
$photoTotal = 0;
foreach ($seriesList as $seriesItem) {
    $photoTotal += count((array)($seriesItem['images'] ?? []));
}
$backgroundColor = trim((string)($member['background_color'] ?? ''));
if ($backgroundColor !== '' && !preg_match('/^#[0-9a-f]{6}$/i', $backgroundColor)) {
    $backgroundColor = '';
}
$backgroundColor = strtolower($backgroundColor);
$textColor = (string)($member['text_color'] ?? '#111111');
$heroStyle = $backgroundColor !== '' ? '--vt-member-bg: ' . $backgroundColor . '; --vt-member-ink: ' . $textColor . ';' : '';
$vellumDurationMs = MemberService::normalizeVellumDuration($member['vellum_duration_ms'] ?? null);
$openSeriesKey = trim((string)Yii::$app->request->get('serie', ''));
?>
<div
    class="vt-member-page"
    data-vt-member-page
    data-vt-member-url="<?= Html::encode($memberUrl) ?>"
>
    <div class="vt-member-page__top">
        <a class="vt-back-link" href="<?= Html::encode($indexUrl) ?>">← Tous les membres</a>
        <a class="vt-back-link" href="<?= Html::encode(Url::to(['/vitrine'])) ?>">Vitrine</a>
    </div>

    <header class="vt-member-hero<?= $backgroundColor !== '' ? ' vt-member-hero--tinted' : '' ?>"<?= $heroStyle !== '' ? ' style="' . Html::encode($heroStyle) . '"' : '' ?>>
        <?php if ($portraitUrl !== ''): ?>
            <img
                class="vt-member-hero__portrait"
                src="<?= Html::encode($portraitUrl) ?>"
                alt="Portrait de <?= Html::encode($name) ?>"
                decoding="async"
            >
        <?php endif; ?>
        <div class="vt-member-hero__body">
            <h1 class="vt-member-hero__name"><?= Html::encode($name) ?></h1>
            <?php if ($bio !== ''): ?>
                <div class="vt-member-hero__bio">
                    <?php foreach (preg_split('/\R{2,}/', $bio) as $paragraph): ?>
                        <?php if (trim($paragraph) !== ''): ?>
                            <p><?= nl2br(Html::encode(trim($paragraph))) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($links)): ?>
                <div class="vt-member-links">
                    <?php foreach ($links as $link): ?>
                        <?php if (($link['key'] ?? '') === 'email'): ?>
                            <?php $hasEmailLink = true; ?>
                            <button
                                type="button"
                                class="vt-member-link vt-member-link--email"
                                data-vt-contact-open
                                title="<?= Html::encode($link['label']) ?>"
                                aria-label="<?= Html::encode($link['label']) ?>"
                                aria-haspopup="dialog"
                            >
                                <span class="vt-member-link__mark" aria-hidden="true"><?= Html::encode($link['mark'] ?? '@') ?></span>
                                <span class="vt-member-link__label"><?= Html::encode($link['label']) ?></span>
                            </button>
                        <?php else: ?>
                            <a
                                class="vt-member-link vt-member-link--<?= Html::encode($link['key']) ?>"
                                href="<?= Html::encode($link['url']) ?>"
                                title="<?= Html::encode($link['label']) ?>"
                                aria-label="<?= Html::encode($link['label']) ?>"
                                target="_blank" rel="noopener noreferrer"
                            >
                                <span class="vt-member-link__mark" aria-hidden="true"><?php if (!empty($link['icon'])): ?><?= $link['icon'] ?><?php else: ?><?= Html::encode($link['mark'] ?? '') ?><?php endif; ?></span>
                                <span class="vt-member-link__label"><?= Html::encode($link['label']) ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <section class="vt-member-page__series" aria-labelledby="vt-member-series-title">
        <div class="vt-section__head">
            <div>
                <h2 class="vt-section__title" id="vt-member-series-title">Séries</h2>
            </div>
            <?php if ($seriesTotal > 0): ?>
                <span class="vt-member-page__count">
                    <?= (int)$seriesTotal ?> série<?= $seriesTotal > 1 ? 's' : '' ?> · <?= (int)$photoTotal ?> photo<?= $photoTotal > 1 ? 's' : '' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (empty($seriesList)): ?>
            <p class="vt-empty">Aucune série publiée pour ce membre.</p>
        <?php else: ?>
            <div class="vt-series-cards vt-series-cards--<?= max(1, min(3, $seriesTotal)) ?>">
                <?php foreach ($seriesList as $seriesIndex => $seriesItem): ?>
                    <?php
                    $seriesKey = (string)($seriesItem['key'] ?? 's' . ($seriesIndex + 1));
                    $seriesTitle = trim((string)($seriesItem['title'] ?? ''));
                    $seriesIntro = trim((string)($seriesItem['intro'] ?? ''));
                    $seriesImages = is_array($seriesItem['images'] ?? null) ? $seriesItem['images'] : [];
                    $seriesMode = (string)($seriesItem['display_mode'] ?? 'row');
                    $modeLabel = $styleOptions[$seriesMode]['label'] ?? MemberService::seriesDisplayLabel($seriesMode);
                    $coverImage = null;
                    $coverId = (int)($seriesItem['cover_image_id'] ?? 0);
                    foreach ($seriesImages as $image) {
                        if ($coverId > 0 && (int)($image['id'] ?? 0) === $coverId) {
                            $coverImage = $image;
                            break;
                        }
                    }
                    if ($coverImage === null && !empty($seriesImages)) {
                        $coverImage = $seriesImages[0];
                    }
                    $seriesUrl = $memberUrl . '?serie=' . rawurlencode($seriesKey);
                    ?>
                    <a
                        class="vt-series-card"
                        href="<?= Html::encode($seriesUrl) ?>"
                        data-vt-open-series="<?= Html::encode($seriesKey) ?>"
                    >
                        <span class="vt-series-card__media">
                            <?php if ($coverImage !== null): ?>
                                <img
                                    src="<?= Html::encode((string)($coverImage['thumb'] ?? $coverImage['url'] ?? '')) ?>"
                                    alt="<?= Html::encode((string)($coverImage['alt'] ?? $seriesTitle)) ?>"
                                    loading="lazy"
                                    decoding="async"
                                    <?php if ((int)($coverImage['width'] ?? 0) > 0 && (int)($coverImage['height'] ?? 0) > 0): ?>
                                        width="<?= (int)$coverImage['width'] ?>" height="<?= (int)$coverImage['height'] ?>"
                                    <?php endif; ?>
                                >
                            <?php else: ?>
                                <span class="vt-cover-card__placeholder" aria-hidden="true">Série</span>
                            <?php endif; ?>
                        </span>
                        <span class="vt-series-card__body">
                            <span class="vt-series-card__kicker">
                                Série <?= Html::encode(str_pad((string)($seriesIndex + 1), 2, '0', STR_PAD_LEFT)) ?>
                                / <?= Html::encode(str_pad((string)$seriesTotal, 2, '0', STR_PAD_LEFT)) ?>
                            </span>
                            <strong class="vt-series-card__title"><?= Html::encode($seriesTitle) ?></strong>
                            <?php if ($seriesIntro !== ''): ?>
                                <span class="vt-series-card__intro"><?= Html::encode(MemberService::excerpt($seriesIntro, 170)) ?></span>
                            <?php endif; ?>
                            <span class="vt-series-card__meta">
                                <?= count($seriesImages) ?> photo<?= count($seriesImages) > 1 ? 's' : '' ?>
                                · <?= Html::encode($modeLabel) ?>
                            </span>
                            <span class="vt-series-card__cta">Ouvrir la série <span aria-hidden="true">→</span></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <nav class="vt-member-pager" aria-label="Autres membres">
        <?php if ($prev !== null): ?>
            <a class="vt-member-pager__link vt-member-pager__link--prev" href="<?= Html::encode(Url::to(['/vitrine/members/view', 'slug' => $prev['slug']])) ?>">
                <span class="vt-member-pager__label">← Membre précédent</span>
                <span class="vt-member-pager__member">
                    <?php if (($prev['portrait_url'] ?? '') !== ''): ?>
                        <img class="vt-member-pager__portrait" src="<?= Html::encode($prev['portrait_url']) ?>" alt="" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <span class="vt-member-pager__name"><?= Html::encode($prev['name']) ?></span>
                </span>
            </a>
        <?php else: ?>
            <span class="vt-member-pager__spacer" aria-hidden="true"></span>
        <?php endif; ?>

        <a class="vt-member-pager__index" href="<?= Html::encode($indexUrl) ?>">Tous les membres</a>

        <?php if ($next !== null): ?>
            <a class="vt-member-pager__link vt-member-pager__link--next" href="<?= Html::encode(Url::to(['/vitrine/members/view', 'slug' => $next['slug']])) ?>">
                <span class="vt-member-pager__label">Membre suivant →</span>
                <span class="vt-member-pager__member">
                    <?php if (($next['portrait_url'] ?? '') !== ''): ?>
                        <img class="vt-member-pager__portrait" src="<?= Html::encode($next['portrait_url']) ?>" alt="" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <span class="vt-member-pager__name"><?= Html::encode($next['name']) ?></span>
                </span>
            </a>
        <?php else: ?>
            <span class="vt-member-pager__spacer" aria-hidden="true"></span>
        <?php endif; ?>
    </nav>

    <?php foreach ($seriesList as $seriesIndex => $seriesItem): ?>
        <?php
        $seriesKey = (string)($seriesItem['key'] ?? 's' . ($seriesIndex + 1));
        $nextSeries = $seriesList[$seriesIndex + 1] ?? null;
        $prevSeries = $seriesIndex > 0 ? $seriesList[$seriesIndex - 1] : null;
        ?>
        <?= $this->render('_series_dialog', [
            'series' => $seriesItem,
            'seriesKey' => $seriesKey,
            'seriesNumber' => $seriesIndex + 1,
            'seriesTotal' => $seriesTotal,
            'memberName' => $name,
            'memberUrl' => $memberUrl,
            'indexUrl' => $indexUrl,
            'styleOptions' => $styleOptions,
            'vellumDurationMs' => $vellumDurationMs,
            'openSeriesKey' => $openSeriesKey,
            'nextSeries' => $nextSeries,
            'prevSeries' => $prevSeries,
            'nextMember' => $next,
        ]) ?>
    <?php endforeach; ?>

    <?php if ($hasEmailLink): ?>
        <?= $this->render('_contact_modal', [
            'memberName' => $name,
            'memberSlug' => $slug,
        ]) ?>
    <?php endif; ?>
</div>
