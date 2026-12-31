<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Shared presentation picker cards, wireframes and ghost preview helpers.
 */
class VitrinePresentationAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $css = [
        'css/presentation-picker.css',
    ];

    public $js = [
        'js/vitrine-presentations.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
