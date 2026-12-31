<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Unified page builder workspace (plan, live preview, inspector, source volet).
 */
class VitrineBuilderAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $depends = [
        VitrineAsset::class,
        VitrinePresentationAsset::class,
    ];

    public $css = [
        'css/builder-workspace.css',
    ];

    public $js = [
        'js/vitrine-builder.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
