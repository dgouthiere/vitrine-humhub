<?php

use humhub\helpers\Html;

/* @var $body string */

$blocks = preg_split('/\R{2,}/', trim((string)$body));
foreach ((array)$blocks as $block) {
    $block = trim((string)$block);
    if ($block === '') {
        continue;
    }

    $lines = preg_split('/\R/', $block);
    $firstLine = trim((string)($lines[0] ?? ''));
    if (preg_match('/^##\s+(.+)$/u', $firstLine, $matches)) {
        ?>
        <h2 class="vt-article__subheading"><?= Html::encode(trim($matches[1])) ?></h2>
        <?php
        array_shift($lines);
        $rest = trim(implode("\n", $lines));
        if ($rest !== '') {
            ?>
            <p><?= nl2br(Html::encode($rest)) ?></p>
            <?php
        }
        continue;
    }

    ?>
    <p><?= nl2br(Html::encode($block)) ?></p>
    <?php
}
