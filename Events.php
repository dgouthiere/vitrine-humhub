<?php

namespace humhub\modules\vitrine;

use humhub\helpers\ControllerHelper;
use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\gallery_plus\components\GalleryFilterEvent;
use humhub\modules\gallery_plus\components\GalleryImageFormEvent;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\post\models\Post;
use humhub\modules\space\widgets\Menu;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\user\widgets\AccountTopMenu;
use humhub\modules\vitrine\components\CandidatePhotoService;
use humhub\modules\vitrine\components\EventTagService;
use humhub\modules\vitrine\components\MediaUsageService;
use humhub\modules\vitrine\components\PostTagRenderer;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\Module;
use humhub\modules\vitrine\widgets\DashboardSpaces;
use humhub\widgets\TopMenu;
use Yii;
use yii\db\Query;
use yii\helpers\Url;

class Events
{
    public static function onGalleryImageFormRender($event)
    {
        if (!$event instanceof GalleryImageFormEvent || !$event->image instanceof GalleryImage) {
            return;
        }

        $event->html = Yii::$app->view->renderFile(Yii::getAlias('@vitrine/views/gallery/_image_candidate_field.php'), [
            'image' => $event->image,
            'isCandidate' => CandidatePhotoService::isCandidate((int)$event->image->id),
            'publishedTargets' => MediaUsageService::publishedTargetsForImage((int)$event->image->id),
        ]);
    }

    public static function onGalleryImageFormSave($event)
    {
        if (!$event instanceof GalleryImageFormEvent || !$event->image instanceof GalleryImage) {
            return;
        }

        CandidatePhotoService::setCandidate(
            (int)$event->image->id,
            (int)Yii::$app->request->post('proposeVitrine', 0) === 1,
            (int)Yii::$app->user->id
        );
    }

    public static function onCalendarEntryChanged($event)
    {
        if (!$event instanceof \yii\db\AfterSaveEvent
            || !$event->sender instanceof CalendarEntry) {
            return;
        }

        $entry = $event->sender;
        $eventId = (int)$entry->id;
        if ($eventId <= 0) {
            return;
        }

        $rootId = EventTagService::resolveRootEventId($eventId);
        $post = Yii::$app->request instanceof \yii\web\Request ? Yii::$app->request->post() : [];
        if (array_key_exists('proposeVitrine', $post)) {
            EventTagService::setTagged(
                $rootId,
                (int)$post['proposeVitrine'] === 1,
                (int)Yii::$app->user->id,
                (string)($post['vitrine_tag_decision'] ?? ''),
            );
        }

        // Cancelling a published + tagged event keeps it visible as cancelled
        // until the builder removes it (three-button choice is exposed in UI).
        $oldClosed = (int)$entry->getOldAttribute('closed');
        if ((int)$entry->closed === 1 && $oldClosed === 0
            && EventTagService::isTagged($rootId)
            && EventTagService::hasActivePublication($rootId)) {
            EventTagService::setActivePublicationsState(
                $rootId,
                \humhub\modules\vitrine\models\EventPublication::STATE_CANCELLED_VISIBLE,
            );
        }
    }

    public static function onViewAfterRender($event)
    {
        $params = is_array($event->params ?? null) ? $event->params : [];

        // Feed posts: append the admin "Article Vitrine" badge to tagged wall entries.
        if (isset($params['post'])
            && $params['post'] instanceof Post
            && isset($params['renderOptions'])
            && $params['renderOptions'] instanceof \humhub\modules\content\widgets\stream\WallStreamEntryOptions) {
            \humhub\modules\vitrine\assets\VitrineAsset::register(Yii::$app->view);
            $event->output .= PostTagRenderer::render($params['post']);

            return;
        }

        $viewFile = (string)($event->viewFile ?? '');

        // Post edit form: insert the admin "Article Vitrine" checkbox inside the form.
        if (substr($viewFile, -strlen('/post/views/post/edit.php')) === '/post/views/post/edit.php') {
            $postEditForm = $params['model'] ?? null;
            if (!$postEditForm instanceof \humhub\modules\post\models\forms\PostEditForm
                || !$postEditForm->post instanceof Post) {
                return;
            }

            $fieldHtml = PostTagRenderer::renderEditField($postEditForm->post);
            $formEnd = strrpos((string)$event->output, '</form>');
            if ($fieldHtml === '' || $formEnd === false) {
                return;
            }

            \humhub\modules\vitrine\assets\VitrineAsset::register(Yii::$app->view);
            $event->output = substr($event->output, 0, $formEnd) . $fieldHtml . substr($event->output, $formEnd);

            return;
        }

        if (substr($viewFile, -strlen('/calendar/views/entry/edit-basic.php')) !== '/calendar/views/entry/edit-basic.php') {
            return;
        }

        $formModel = $params['calendarEntryForm'] ?? null;
        if (!$formModel instanceof \humhub\modules\calendar\models\forms\CalendarEntryForm) {
            return;
        }

        $entry = $formModel->entry ?? null;
        if (!$entry instanceof CalendarEntry || (int)$entry->id <= 0) {
            // New event: default untagged, still expose the indicator.
            $eventId = 0;
            $tagged = false;
            $published = false;
        } else {
            $eventId = (int)$entry->id;
            $tagged = EventTagService::isTagged($eventId);
            $published = EventTagService::hasActivePublication($eventId);
        }

        \humhub\modules\vitrine\assets\VitrineAsset::register(Yii::$app->view);

        $event->output .= Yii::$app->view->renderFile(
            Yii::getAlias('@vitrine/views/calendar/_event_tag_field.php'),
            [
                'eventId' => $eventId,
                'tagged' => $tagged,
                'published' => $published,
                'warning' => EventTagService::untagWarningText(),
            ],
        );
    }

    public static function onGalleryFiltersCollect($event)
    {
        if (!$event instanceof GalleryFilterEvent) {
            return;
        }

        if ($event->scope === 'gallery') {
            $event->definitions[] = [
                'id' => 'vitrine',
                'scope' => 'gallery',
                'block_label' => 'Vitrine',
                'icon' => 'fa-camera',
                'label' => 'Toutes les galeries',
                'options' => [
                    'all' => 'Toutes',
                    'only' => 'Galeries avec photos Vitrine',
                ],
                'default' => 'all',
                'apply' => static function ($query, $value) {
                    if ($value !== 'only') {
                        return;
                    }
                    $query->andWhere([
                        'exists',
                        (new Query())
                            ->select('vgi.id')
                            ->from(['vgi' => GalleryImage::tableName()])
                            ->where('vgi.gallery_id = gallery_plus_gallery.id')
                            ->andWhere(['vgi.is_vitrine' => 1]),
                    ]);
                },
            ];

            return;
        }

        if ($event->scope === 'image') {
            $event->definitions[] = [
                'id' => 'vitrine',
                'scope' => 'image',
                'block_label' => 'Vitrine',
                'icon' => 'fa-camera',
                'label' => 'Toutes les photos',
                'options' => [
                    'all' => 'Toutes',
                    'only' => 'Photos Vitrine',
                ],
                'default' => 'all',
                'gallery_only' => true,
                'apply' => static function ($query, $value) {
                    if ($value !== 'only') {
                        return;
                    }
                    $query->andWhere(['gallery_plus_image.is_vitrine' => 1]);
                },
            ];
        }
    }

    public static function onAccountTopMenuInit($event)
    {
        if (Yii::$app->user->isGuest) {
            return;
        }

        /* @var AccountTopMenu $menu */
        $menu = $event->sender;
        $menu->addEntry(new MenuLink([
            'id' => 'account-vitrine-member',
            'label' => 'Ma page membre',
            'icon' => 'camera',
            'url' => Url::to(['/vitrine/member']),
            'sortOrder' => 150,
        ]));
    }

    public static function onTopMenuInit($event)
    {
        if (Yii::$app->user->isGuest) {
            return;
        }

        /* @var TopMenu $menu */
        $menu = $event->sender;
        $isVitrineAdmin = ControllerHelper::isActivePath('vitrine', ['admin', 'config']);
        $isMemberPage = ControllerHelper::isActivePath('vitrine', 'member');
        $entry = new MenuLink([
            'label' => 'Vitrine',
            'url' => Url::to(['/vitrine']),
            'icon' => 'camera',
            'sortOrder' => 450,
            'isActive' => !$isVitrineAdmin && !$isMemberPage && ControllerHelper::isActivePath('vitrine'),
        ]);
        // The showcase is a standalone page: load it outside HumHub's PJAX shell.
        $entry->setPjaxEnabled(false);
        $menu->addEntry($entry);

        if (VitrineAccess::canManage()) {
            $builderEntry = new MenuLink([
                'label' => 'Constructeur Vitrine',
                'url' => Url::to(['/vitrine/admin']),
                'icon' => 'cubes',
                'sortOrder' => 451,
                'isActive' => $isVitrineAdmin,
            ]);
            // The builder uses the admin layout: do not swap it into the space PJAX shell.
            $builderEntry->setPjaxEnabled(false);
            $menu->addEntry($builderEntry);
        }
    }

    public static function onSpaceMenuInit($event)
    {
        if (!VitrineAccess::canManage()) {
            return;
        }

        /* @var Menu $menu */
        $menu = $event->sender;
        $adminUrl = Url::to(['/vitrine/admin']);
        $entry = new MenuLink([
            'label' => 'Constructeur Vitrine',
            'url' => $adminUrl,
            'icon' => 'cubes',
            'sortOrder' => 9100,
            'isActive' => ControllerHelper::isActivePath('vitrine'),
        ]);
        // The builder uses the admin layout: do not swap it into the space PJAX shell.
        $entry->setPjaxEnabled(false);
        $menu->addEntry($entry);
    }

    public static function onAdminMenuInit($event)
    {
        if (!VitrineAccess::canManage()) {
            return;
        }

        /* @var AdminMenu $menu */
        $menu = $event->sender;
        $entry = new MenuLink([
            'id' => 'vitrine-builder',
            'label' => 'Constructeur Vitrine',
            'url' => Url::to(['/vitrine/admin']),
            'icon' => 'cubes',
            'sortOrder' => 1100,
            'isActive' => ControllerHelper::isActivePath('vitrine'),
            'isVisible' => true,
        ]);
        $menu->addEntry($entry);
    }

    public static function onDashboardSidebarInit($event)
    {
        if (Yii::$app->user->isGuest || !method_exists($event->sender, 'addWidget')) {
            return;
        }

        $event->sender->addWidget(DashboardSpaces::class, [], ['sortOrder' => 120]);
    }

    /**
     * Send visitors to the public showcase while sending members to their
     * configured landing page when they open the site root.
     */
    public static function onBeforeRequest($event)
    {
        if (!Yii::$app instanceof \yii\web\Application
            || !Yii::$app->request instanceof \yii\web\Request) {
            return;
        }

        if (!Yii::$app->user->isGuest
            && Yii::$app->request->isGet
            && !Yii::$app->request->isAjax
            && !Yii::$app->request->isPjax) {
            // The member's spaces are listed in the dashboard sidebar, so the
            // top-left space chooser is redundant in the HumHub navigation.
            Yii::$app->view->registerCss(
                '#space-menu { display: none !important; } #top-menu-nav > li:has(#space-menu) { display: none !important; }',
                ['id' => 'vitrine-hide-space-menu']
            );
        }

        if (!Yii::$app->user->isGuest && Yii::$app->session->has('vitrineMemberHomeReturn')) {
            $marker = Yii::$app->session->get('vitrineMemberHomeReturn');
            Yii::$app->session->remove('vitrineMemberHomeReturn');
            if (Yii::$app->session->get(Yii::$app->user->returnUrlParam) === $marker) {
                Yii::$app->session->remove(Yii::$app->user->returnUrlParam);
            }
        }

        if (!Yii::$app->request->isGet
            || Yii::$app->request->isAjax
            || Yii::$app->request->isPjax) {
            return;
        }

        $path = trim((string)Yii::$app->request->getPathInfo(), '/');

        if ($path !== '') {
            return;
        }

        if (Yii::$app->user->isGuest) {
            Yii::$app->response->redirect(Url::to(['/vitrine']), 302);
            Yii::$app->response->send();
            Yii::$app->end();
        }

        $module = Yii::$app->getModule('vitrine');
        if (!$module instanceof Module) {
            return;
        }

        $target = $module->resolveMemberHomeUrl();
        if ($target === null) {
            return;
        }

        Yii::$app->response->redirect($target, 302);
        Yii::$app->response->send();
        Yii::$app->end();
    }

    /**
     * Apply the configured member landing page after a regular login when no
     * explicit return URL was stored (e.g. a protected page was requested).
     */
    public static function onUserAfterLogin($event)
    {
        if (!Yii::$app instanceof \yii\web\Application || Yii::$app->user->isGuest) {
            return;
        }

        if ($event instanceof \yii\web\UserEvent && $event->cookieBased) {
            return;
        }

        $module = Yii::$app->getModule('vitrine');
        if (!$module instanceof Module) {
            return;
        }

        $target = $module->resolveMemberHomeUrl();
        if ($target === null) {
            return;
        }

        if (Yii::$app->session->has(Yii::$app->user->returnUrlParam)) {
            return;
        }

        Yii::$app->user->setReturnUrl($target);
        Yii::$app->session->set('vitrineMemberHomeReturn', $target);
    }
}
