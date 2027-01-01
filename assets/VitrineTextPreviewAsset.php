<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;

/**
 * Public typography/styles needed by the admin text library preview
 * (views/text/view.php) without loading the public runtime script.
 */
class VitrineTextPreviewAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $css = [
        'css/brand-fonts.css',
        'css/public-base.css',
        'css/journal.css',
    ];
}
