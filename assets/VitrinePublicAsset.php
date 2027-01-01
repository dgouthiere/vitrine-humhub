<?php

namespace humhub\modules\vitrine\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Standalone public site assets (Vitrine front-end).
 *
 * Intentionally does NOT depend on AppAsset/CoreBundleAsset: the public site
 * keeps its own standalone design (no HumHub theme, Bootstrap or humhub.js).
 */
class VitrinePublicAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    /**
     * Keep plain end-of-body scripts (no defer/async) like the previous manual
     * <script> tags of the public layout.
     */
    public $defer = false;

    public $css = [
        'css/brand-fonts.css',
        'css/public-base.css',
        'css/presentations.css',
        'css/events.css',
        'css/lightbox.css',
        'css/member-blocks.css',
        'css/member-area.css',
        'css/member-pages.css',
        'css/event-posters.css',
        'css/journal.css',
    ];

    public $js = [
        'js/vitrine.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
