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
        'css/vitrine.css',
    ];

    public $js = [
        'js/vitrine.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
