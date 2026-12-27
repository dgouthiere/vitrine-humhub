<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\VitrineAccess;
use yii\helpers\Url;

$canManage = VitrineAccess::canManage();
?>
<section class="vt-empty-site">
    <h1>La vitrine est en préparation</h1>
    <p>Le site public du club n’est pas encore publié.</p>
    <?php if ($canManage): ?>
        <p>
            <a class="vt-button" href="<?= Html::encode(Url::to(['/vitrine/admin'])) ?>">Ouvrir le constructeur</a>
        </p>
    <?php else: ?>
        <p>
            <a class="vt-button" href="<?= Html::encode(Url::to(['/user/auth/login'])) ?>">Se connecter</a>
        </p>
    <?php endif; ?>
</section>
