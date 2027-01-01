<?php

namespace humhub\modules\vitrine\assets;

use humhub\assets\CoreBundleAsset;
use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * Shared Vitrine assets for HumHub admin/member screens.
 *
 * Public-only stylesheets (brand fonts, public base, lightbox, events, journal,
 * member pages) live in VitrinePublicAsset. The builder adds the public
 * stylesheets required by its inline previews (VitrineBuilderAsset), and the
 * text library preview uses VitrineTextPreviewAsset.
 */
class VitrineAsset extends AssetBundle
{
    public $sourcePath = '@vitrine/resources';

    public $depends = [
        CoreBundleAsset::class,
    ];

    public $css = [
        'css/presentations.css',
        'css/lightbox.css',
        'css/member-blocks.css',
        'css/member-area.css',
        'css/admin.css',
        'css/workbench.css',
        'css/builder.css',
        'css/admin-media.css',
        'css/shared-controls.css',
        'css/feed.css',
    ];

    public $js = [
        'js/vitrine.js',
        'js/vitrine-sortable.js',
        'js/vitrine-admin.js',
        'js/vitrine-workbench.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
