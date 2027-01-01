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
        // Public stylesheets needed by the inline previews of the source volet
        // (Journal articles and Agenda events are rendered inside the builder).
        'css/events.css',
        'css/event-posters.css',
        'css/journal.css',
        'css/builder-workspace.css',
    ];

    public $js = [
        'js/builder/state.js',
        'js/builder/bridge.js',
        'js/builder/inspector.js',
        'js/vitrine-builder.js',
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}
