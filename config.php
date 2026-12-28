<?php

use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\dashboard\widgets\Sidebar;
use humhub\modules\gallery_plus\components\GalleryFilterRegistry;
use humhub\modules\gallery_plus\components\GalleryImageFormEvent;
use humhub\modules\space\widgets\Menu;
use humhub\modules\user\widgets\AccountTopMenu;
use humhub\modules\vitrine\Events;
use humhub\widgets\TopMenu;
use yii\base\Application;
use yii\db\BaseActiveRecord;
use yii\web\User;

return [
    'id' => 'vitrine',
    'class' => 'humhub\\modules\\vitrine\\Module',
    'namespace' => 'humhub\\modules\\vitrine',
    'urlManagerRules' => [
        'vitrine' => 'vitrine/site/index',
        'vitrine/membres' => 'vitrine/members/index',
        'vitrine/membres/au-hasard' => 'vitrine/members/random',
        'vitrine/membres/<slug:[A-Za-z0-9_-]+>' => 'vitrine/members/view',
        'vitrine/contact/member' => 'vitrine/contact/member',
        'vitrine/journal/<slug:[A-Za-z0-9_-]+>' => 'vitrine/article/view',
        'vitrine/media/event-file/<id:\d+>' => 'vitrine/media/event-file',
        'vitrine/media/event-document/<id:\d+>' => 'vitrine/media/event-document',
        'vitrine/media/post-file/<id:\d+>' => 'vitrine/media/post-file',
        'vitrine/media/portrait/<id:\d+>' => 'vitrine/media/portrait',
        'vitrine/media/brand-logo' => 'vitrine/media/brand-logo',
        'vitrine/media/<id:\d+>' => 'vitrine/media/index',
    ],
    'events' => [
        [TopMenu::class, TopMenu::EVENT_INIT, [Events::class, 'onTopMenuInit']],
        [AccountTopMenu::class, AccountTopMenu::EVENT_INIT, [Events::class, 'onAccountTopMenuInit']],
        [Menu::class, Menu::EVENT_INIT, [Events::class, 'onSpaceMenuInit']],
        [AdminMenu::class, AdminMenu::EVENT_RUN, [Events::class, 'onAdminMenuInit']],
        [Sidebar::class, Sidebar::EVENT_INIT, [Events::class, 'onDashboardSidebarInit']],
        [GalleryImageFormEvent::class, 'render', [Events::class, 'onGalleryImageFormRender']],
        [GalleryImageFormEvent::class, 'save', [Events::class, 'onGalleryImageFormSave']],
        [GalleryFilterRegistry::class, 'collect', [Events::class, 'onGalleryFiltersCollect']],
        [CalendarEntry::class, BaseActiveRecord::EVENT_AFTER_INSERT, [Events::class, 'onCalendarEntryChanged']],
        [CalendarEntry::class, BaseActiveRecord::EVENT_AFTER_UPDATE, [Events::class, 'onCalendarEntryChanged']],
        [\humhub\components\View::class, \yii\base\View::EVENT_AFTER_RENDER, [Events::class, 'onViewAfterRender']],
        [User::class, 'afterLogin', [Events::class, 'onUserAfterLogin']],
        [Application::class, Application::EVENT_BEFORE_REQUEST, [Events::class, 'onBeforeRequest']],
    ],
];
