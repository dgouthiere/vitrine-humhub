<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use humhub\modules\gallery_plus\assets\SortableAsset;
use yii\web\View;

class VitrineAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $depends = [
        SortableAsset::class,
    ];

    public $css = [
        'css/brand-fonts.css',
        'css/public-base.css',
        'css/presentations.css',
        'css/events.css',
        'css/lightbox.css',
        'css/admin.css',
        'css/workbench.css',
        'css/member-blocks.css',
        'css/member-area.css',
        'css/member-pages.css',
        'css/event-posters.css',
        'css/builder.css',
        'css/journal.css',
        'css/composer.css',
        'css/admin-media.css',
        'css/shared-controls.css',
        'css/feed.css',
    ];

    public $js = [
        'js/vitrine.js',
        'js/vitrine-admin.js',
        'js/vitrine-workbench.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
