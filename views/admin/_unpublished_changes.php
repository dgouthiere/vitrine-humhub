<?php

use humhub\helpers\Html;

/* @var $summary array{items: array<int, array<string, mixed>>, oldest_at: string|null} */
/* @var $hint string|null */

$items = is_array($summary['items'] ?? null) ? $summary['items'] : [];
$oldestAt = trim((string)($summary['oldest_at'] ?? ''));
if (empty($items) || $oldestAt === '') {
    return;
}
$hint = isset($hint)
    ? trim((string)$hint)
    : 'Vérifiez l’aperçu du brouillon puis republiez la page pour publier ces changements.';
$visibleItems = array_slice($items, 0, 8);
$hiddenCount = max(0, count($items) - count($visibleItems));
?>
<div class="vt-unpublished-changes" role="status">
    <div class="vt-unpublished-changes__head">
        <strong>Modifications non publiées depuis le <?= Html::encode(Yii::$app->formatter->asDatetime($oldestAt, 'short')) ?></strong>
    </div>
    <ul class="vt-unpublished-changes__list">
        <?php foreach ($visibleItems as $item): ?>
            <?php
            $date = trim((string)($item['date'] ?? ''));
            $url = trim((string)($item['url'] ?? ''));
            ?>
            <li>
                <span><?= Html::encode((string)($item['label'] ?? '')) ?></span>
                <?php if ($date !== ''): ?>
                    <span class="text-body-secondary">(<?= Html::encode(Yii::$app->formatter->asDatetime($date, 'short')) ?>)</span>
                <?php endif; ?>
                <?php if ($url !== ''): ?>
                    <a href="<?= Html::encode($url) ?>"><?= Html::encode((string)($item['action_label'] ?? 'Ouvrir')) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        <?php if ($hiddenCount > 0): ?>
            <li class="text-body-secondary">
                … et <?= $hiddenCount ?> autre<?= $hiddenCount > 1 ? 's' : '' ?> modification<?= $hiddenCount > 1 ? 's' : '' ?>.
            </li>
        <?php endif; ?>
    </ul>
    <?php if ($hint !== ''): ?>
        <p class="vt-unpublished-changes__hint"><?= Html::encode($hint) ?></p>
    <?php endif; ?>
</div>
