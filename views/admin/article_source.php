<?php

use humhub\helpers\Html;
use humhub\modules\post\models\forms\PostEditForm;
use humhub\modules\post\models\Post;
use yii\web\View;

/* @var $post Post */
/* @var $model PostEditForm */
/* @var $errors string[] */
/* @var $submitUrl string */
/* @var $fileHandlers array */
/* @var $viewContext string */

$saved = (string)Yii::$app->request->get('saved', '') === '1';
$postTitle = trim((string)$post->title) ?: 'Article';
?>
<div class="vt-article-source" data-saved="<?= $saved ? '1' : '0' ?>">
    <header class="vt-article-source__head">
        <div class="vt-article-source__heading">
            <span><?= Html::encode($postTitle) ?> — texte, photos jointes et catégorie sont édités dans HumHub ; la présentation reste réglée dans le constructeur.</span>
        </div>
        <button type="button" class="btn btn-sm btn-light" data-vt-article-source-close>Fermer</button>
    </header>
    <div class="vt-article-source__body">
        <?php if ($saved): ?>
            <div class="alert alert-success">Article enregistré.</div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= Html::encode($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?= $this->render('@humhub/modules/post/views/post/edit', [
            'model' => $model,
            'submitUrl' => $submitUrl,
            'fileHandlers' => $fileHandlers,
            'viewContext' => $viewContext,
        ]) ?>
    </div>
</div>
<?php
$this->registerJs(<<<'JS'
(function () {
    function post(type) {
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: type }, window.location.origin);
        }
    }
    document.querySelectorAll('[data-vt-article-source-close]').forEach(function (btn) {
        btn.addEventListener('click', function () { post('vt-article-source:close'); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { post('vt-article-source:close'); }
    });
    var form = document.querySelector('.vt-article-source form');
    if (form) {
        form.addEventListener('click', function (event) {
            var submitBtn = event.target.closest ? event.target.closest('button[type="submit"], [data-action-click="editSubmit"]') : null;
            if (!submitBtn) { return; }
            event.preventDefault();
            event.stopImmediatePropagation();
            form.submit();
        }, true);
    }
    var root = document.querySelector('.vt-article-source');
    if (root && root.getAttribute('data-saved') === '1') {
        post('vt-article-source:saved');
    }
})();
JS, View::POS_END);
