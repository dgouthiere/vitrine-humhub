<?php

use humhub\helpers\Html;

/* @var $crumbs array<int, array{label: string, url?: string, current?: bool, id?: string, tag?: string}> */

$crumbs = is_array($crumbs ?? null) ? $crumbs : [];
?>
<?php if (!empty($crumbs)): ?>
    <nav class="vtw-crumbs" aria-label="Fil d’Ariane">
        <ol>
            <?php foreach ($crumbs as $crumb): ?>
                <?php
                $isCurrent = !empty($crumb['current']);
                $tag = isset($crumb['tag']) && $crumb['tag'] === 'h1' ? 'h1' : 'span';
                $attrs = 'class="vtw-crumb' . ($isCurrent ? ' is-current' : '') . (isset($crumb['class']) ? ' ' . (string)$crumb['class'] : '') . '"';
                if (!empty($crumb['id'])) {
                    $attrs .= ' id="' . Html::encode((string)$crumb['id']) . '"';
                }
                if ($isCurrent) {
                    $attrs .= ' aria-current="page"';
                }
                ?>
                <li>
                    <?php if (!$isCurrent && !empty($crumb['url'])): ?>
                        <a class="vtw-crumb" href="<?= Html::encode((string)$crumb['url']) ?>"><?= Html::encode((string)($crumb['label'] ?? '')) ?></a>
                    <?php else: ?>
                        <<?= $tag ?> <?= $attrs ?>><?= Html::encode((string)($crumb['label'] ?? '')) ?></<?= $tag ?>>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
