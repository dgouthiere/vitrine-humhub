<?php

/* @var $containers array<int, array<string, mixed>> */
/* @var $pageData array<string, mixed> */
?>
<div class="vt-page">
    <?php foreach ($containers as $container): ?>
        <?= $this->render('_container_' . $container['type'], [
            'container' => $container,
            'pageData' => $pageData ?? [],
        ]) ?>
    <?php endforeach; ?>

    <?php if (empty($containers)): ?>
        <section class="vt-section vt-section--narrow">
            <p class="vt-empty">Cette page n’a pas encore de contenu.</p>
        </section>
    <?php endif; ?>
</div>
