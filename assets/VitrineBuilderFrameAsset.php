<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Assets injected into the public page when it is rendered inside the builder
 * preview iframe (builder=1).
 */
class VitrineBuilderFrameAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $defer = false;

    public $css = [
        'css/builder-frame.css',
    ];

    public $js = [
        'js/vitrine-builder-frame.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
