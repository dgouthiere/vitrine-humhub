<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Heavy photo composer script, loaded only on screens that render a composer.
 */
class VitrineComposerAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $depends = [
        VitrineAsset::class,
        VitrinePresentationAsset::class,
    ];

    public $css = [
        'css/composer.css',
    ];

    public $js = [
        'js/vitrine-composer.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
