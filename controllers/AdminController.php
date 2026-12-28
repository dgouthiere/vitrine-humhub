<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\Controller;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\CalendarEventService;
use humhub\modules\vitrine\components\EventTagService;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\MediaUsageService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\components\PageBuilder;
use humhub\modules\vitrine\components\PageChangeService;
use humhub\modules\vitrine\components\PostTagRenderer;
use humhub\modules\vitrine\components\PostTagService;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\EventPoster;
use humhub\modules\vitrine\models\EventPublication;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\Inflector;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Admin page builder: /vitrine/admin
 */
class AdminController extends Controller
{
    public $subLayout = '@humhub/modules/admin/views/layouts/main';

    protected function getAccessRules()
    {
        return [
            ['permission' => ManageSettings::class],
        ];
    }

    public function actionIndex()
    {
        $pages = Page::find()
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $pageChanges = [];
        foreach ($pages as $page) {
            $pageChanges[(int)$page->id] = PageChangeService::pageChanges($page);
        }

        return $this->render('index', [
            'pages' => $pages,
            'pageChanges' => $pageChanges,
        ]);
    }

    public function actionReorder()
    {
        $this->forcePostRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;

        $posted = Yii::$app->request->post('order', []);
        if (!is_array($posted)) {
            $posted = [];
        }

        $orderedIds = [];
        foreach ($posted as $id) {
            $id = (int)$id;
            if ($id > 0 && !in_array($id, $orderedIds, true)) {
                $orderedIds[] = $id;
            }
        }

        $existingIds = array_map('intval', Page::find()->select('id')->column());
        $validOrder = array_values(array_intersect($orderedIds, $existingIds));
        $remaining = array_values(array_diff($existingIds, $validOrder));

        $finalOrder = $validOrder;
        if (!empty($remaining)) {
            $remainingOrdered = array_map('intval', Page::find()
                ->select('id')
                ->where(['id' => $remaining])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->column());
            $finalOrder = array_merge($finalOrder, $remainingOrdered);
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($finalOrder as $position => $id) {
                Page::updateAll(['sort_order' => $position], ['id' => $id]);
            }
            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, 'vitrine');
            Yii::$app->response->statusCode = 500;

            return [
                'success' => false,
                'message' => 'Impossible d’enregistrer l’ordre des pages.',
            ];
        }

        return [
            'success' => true,
            'order' => $finalOrder,
        ];
    }

    public function actionEdit($id = null)
    {
        if ($id === null) {
            $maxSort = (int)Page::find()->max('sort_order');
            $page = new Page([
                'is_home' => Page::find()->count() === 0 ? 1 : 0,
                'show_in_menu' => 1,
                'sort_order' => $maxSort + 10,
            ]);
        } else {
            $page = $this->findPage((int)$id);
        }

        if (Yii::$app->request->isPost && $page->load(Yii::$app->request->post())) {
            $page->slug = strtolower(trim((string)$page->slug));
            if ($page->slug === '') {
                $page->slug = Inflector::slug((string)$page->title);
            }
            if (trim((string)$page->slug) === '') {
                $page->slug = 'page';
            }

            if ($page->validate() && $page->save()) {
                $this->view->saved();

                return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
            }
        }

        $containers = $page->isNewRecord ? [] : $page->getContainers()->all();

        return $this->render('edit', [
            'page' => $page,
            'containers' => $containers,
            'changeSummary' => $page->isNewRecord
                ? ['items' => [], 'oldest_at' => null, 'has_changes' => false]
                : PageChangeService::pageChanges($page),
        ]);
    }

    public function actionAddContainer($id)
    {
        $this->forcePostRequest();

        $page = $this->findPage((int)$id);
        $type = (string)Yii::$app->request->post('type', Container::TYPE_TEXT);

        if (!array_key_exists($type, Container::typeOptions())) {
            throw new BadRequestHttpException('Type de conteneur inconnu.');
        }

        $max = Container::find()->where(['page_id' => $page->id])->max('sort_order');
        $defaults = $this->defaultsFor($type);

        $container = new Container([
            'page_id' => (int)$page->id,
            'type' => $type,
            'sort_order' => $max === null ? 0 : (int)$max + 1,
        ]);
        $container->setSettings($defaults['settings']);
        $container->setContent($defaults['content']);

        if (!$container->save()) {
            $this->view->error('Impossible de créer le conteneur.');
        } else {
            $page->touch();
        }

        return $this->redirect(Url::to(['/vitrine/admin/container', 'id' => $container->id]));
    }

    public function actionEventPreview($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return ['success' => false, 'message' => 'Méthode non autorisée.'];
        }

        $eventId = (int)$id;
        $options = (array)Yii::$app->request->post('event_presentation_options', []);
        $state = [
            'presentation' => (string)Yii::$app->request->post('presentation', EventPoster::PRESENTATION_CLASSIC),
            'text_side' => (string)Yii::$app->request->post('text_side', GalleryPresentation::DEFAULT_TEXT_SIDE),
            'text_width' => (int)Yii::$app->request->post('text_width', GalleryPresentation::DEFAULT_TEXT_WIDTH),
            'position' => (string)Yii::$app->request->post('position', EventPoster::POSITION_LEFT),
            'presentation_options' => is_array($options[$eventId] ?? null) ? $options[$eventId] : [],
            'illustration_file_id' => (int)Yii::$app->request->post('illustration_file_id', 0),
            'show_gallery' => (int)Yii::$app->request->post('show_gallery', 0) === 1,
            'show_files' => (int)Yii::$app->request->post('show_files', 0) === 1,
        ];

        $event = CalendarEventService::previewEvent($eventId, $state);
        if ($event === null) {
            return ['success' => false, 'message' => 'Événement introuvable.'];
        }

        $html = $this->renderPartial('@vitrine/views/_event_item', [
            'event' => $event,
            'showLink' => (int)Yii::$app->request->post('show_link', 0) === 1,
            'previewOnly' => true,
        ]);

        return ['success' => true, 'html' => $html];
    }

    public function actionContainer($id)
    {
        $container = Container::findOne((int)$id);

        if ($container === null) {
            throw new NotFoundHttpException('Conteneur introuvable.');
        }

        $page = $container->page;

        if ($page === null) {
            throw new NotFoundHttpException('Page introuvable.');
        }

        $post = Yii::$app->request->post();
        if (Yii::$app->request->isPost
            && $container->type === Container::TYPE_EVENTS) {
            // Published events stay selected through hidden inputs; the
            // dedicated remove/restore buttons update the draft selection.
            $requested = GalleryPhotoService::sanitizeIds((array)($post['event_ids'] ?? []));
            $keptPublished = GalleryPhotoService::sanitizeIds((array)($post['event_published_ids'] ?? []));
            $restored = GalleryPhotoService::sanitizeIds((array)($post['event_restore'] ?? []));
            $removed = GalleryPhotoService::sanitizeIds((array)($post['event_remove'] ?? []));
            $post['event_ids'] = array_values(array_diff(
                array_values(array_unique(array_merge($requested, $keptPublished, $restored))),
                $removed
            ));
        }

        if (Yii::$app->request->isPost) {
            $data = $this->containerDataFromPost($container->type, $post);
            $validationErrors = $this->validateContainerData($page, $container, $data);

            if (empty($validationErrors)) {
                $transaction = Yii::$app->db->beginTransaction();
                $reserveErrors = [];
                try {
                    $container->setSettings($data['settings']);
                    $container->setContent($data['content']);

                    if (!$container->save()) {
                        throw new \RuntimeException('Impossible d enregistrer le conteneur.');
                    }

                    if ($container->type === Container::TYPE_EVENTS) {
                        CalendarEventService::savePostersFromPost(
                            (array)Yii::$app->request->post('event_illustrations', []),
                            (array)Yii::$app->request->post('event_poster_positions', []),
                            (array)Yii::$app->request->post('event_show_gallery', []),
                            (array)Yii::$app->request->post('event_show_files', []),
                            (array)Yii::$app->request->post('event_presentations', []),
                            (array)Yii::$app->request->post('event_text_sides', []),
                            (array)Yii::$app->request->post('event_text_widths', []),
                            (array)Yii::$app->request->post('event_presentation_options', [])
                        );
                        EventTagService::reserveContainer(
                            (int)$page->id,
                            (int)$container->id,
                            (array)($data['content']['event_ids'] ?? []),
                            (int)Yii::$app->user->id,
                            $reserveErrors,
                        );
                    } elseif ($container->type === Container::TYPE_GALLERY) {
                        $this->reservePageGalleryImages($page, $reserveErrors);
                    } elseif ($container->type === Container::TYPE_BLOG) {
                        $metaRows = (array)($post['post_meta'] ?? []);
                        foreach ($metaRows as $postId => $meta) {
                            $postModel = Post::findOne((int)$postId);
                            if ($postModel === null || !PostTagService::isTagged((int)$postId) || !is_array($meta)) {
                                continue;
                            }
                            $presentationErrors = BlogService::savePresentation($postModel, $meta);
                            if (!empty($presentationErrors)) {
                                throw new \RuntimeException($presentationErrors[0]);
                            }
                        }
                    }

                    if (!empty($reserveErrors)) {
                        throw new \RuntimeException($reserveErrors[0]);
                    }

                    $page->touch();
                    $transaction->commit();
                    $this->view->saved();

                    return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
                } catch (\Throwable $e) {
                    if ($transaction->isActive) {
                        $transaction->rollBack();
                    }
                    Yii::error($e, 'vitrine');
                    $this->view->error($e->getMessage() ?: 'Impossible d enregistrer le conteneur.');
                }
            } else {
                foreach ($validationErrors as $validationError) {
                    $this->view->error($validationError);
                }
            }
        }

        $content = $container->getContent();
        if ($container->type === Container::TYPE_GALLERY
            && (string)($content['source'] ?? '') === 'latest'
            && empty($content['image_ids'])
            && $page->publishedVersion !== null) {
            // Legacy "latest" blocks are converted to manual selection using
            // the photos actually frozen in the published page.
            $snapshot = $page->publishedVersion->getDecodedSnapshot();
            foreach ((array)($snapshot['containers'] ?? []) as $snapshotContainer) {
                if ((int)($snapshotContainer['id'] ?? 0) === (int)$container->id
                    && (string)($snapshotContainer['type'] ?? '') === Container::TYPE_GALLERY) {
                    $content['image_ids'] = GalleryPhotoService::sanitizeIds(
                        (array)($snapshotContainer['content']['image_ids'] ?? []),
                    );
                    break;
                }
            }
        }
        $images = $container->type === Container::TYPE_GALLERY
            ? GalleryPhotoService::composerEntriesForTarget(MediaUsage::TARGET_PAGE, (int)$page->id)
            : [];
        $eventPosters = [];
        $eventHistory = [];
        $eventCandidates = [];
        $selectedEventIds = [];
        $blogArticles = [];
        $blogCounts = ['published' => 0, 'draft' => 0];
        $containerChangeSummary = [
            'items' => [],
            'oldest_at' => null,
            'has_changes' => false,
            'event_changes' => [],
            'event_count' => 0,
        ];

        if ($container->type === Container::TYPE_EVENTS) {
            $eventPosters = CalendarEventService::posterMap();
            if (array_key_exists('event_ids', $content)) {
                $selectedEventIds = GalleryPhotoService::sanitizeIds($content['event_ids']);
            } else {
                $selectedEventIds = array_map('intval', array_keys($eventPosters));
            }

            $eventHistory = CalendarEventService::publishedHistory((int)$container->id, $selectedEventIds);
            $containerChangeSummary = PageChangeService::containerChangeSummary($page, (int)$container->id);
            $publishedRoots = array_map(
                static fn(array $item): int => (int)($item['root_event_id'] ?? 0),
                $eventHistory
            );

            $candidates = CalendarEventService::upcoming([
                'limit' => 200,
                'days' => max(1, min(730, (int)($content['days'] ?? 365))),
                'show_cancelled' => !empty($content['show_cancelled']) ? 1 : 0,
            ], true);
            $reservedIds = array_map('intval', EventPublication::find()
                ->select('event_id')
                ->where([
                    'container_id' => (int)$container->id,
                    'state' => EventPublication::STATE_RESERVED,
                ])
                ->column());

            foreach ($candidates as $candidate) {
                $rootId = (int)($candidate['root_event_id'] ?? $candidate['event_id'] ?? 0);
                if ($rootId <= 0 || in_array($rootId, $publishedRoots, true)) {
                    continue;
                }
                $candidate['reserved'] = in_array($rootId, $reservedIds, true);
                $eventCandidates[] = $candidate;
            }
            // Next upcoming event first so the most urgent one is on top.
            usort($eventCandidates, static function (array $a, array $b): int {
                return strcmp((string)($a['start'] ?? ''), (string)($b['start'] ?? ''));
            });
        } elseif ($container->type === Container::TYPE_BLOG) {
            $blogArticles = BlogService::adminTaggedArticles();
            foreach ($blogArticles as &$blogRow) {
                $postModel = $blogRow['post'];
                $presModel = $blogRow['presentation'];
                $images = [];
                foreach (BlogService::postImages($postModel) as $file) {
                    $imageTitle = trim((string)$file->title);
                    if ($imageTitle === '') {
                        $imageTitle = (string)$file->file_name;
                    }
                    $images[] = [
                        'id' => (int)$file->id,
                        'title' => $imageTitle,
                        'thumb' => BlogService::postFileUrl((int)$file->id, ImageVariant::WIDTH_THUMB),
                    ];
                }
                $blogRow['images'] = $images;
                $blogRow['preview'] = BlogService::presentArticle($postModel, true, $presModel);
            }
            unset($blogRow);
            $blogCounts = ['published' => BlogService::publishedCount()];
        }

        return $this->render('container', [
            'container' => $container,
            'page' => $page,
            'settings' => $container->getSettings(),
            'content' => $content,
            'images' => $images,
            'blogArticles' => $blogArticles,
            'blogCounts' => $blogCounts,
            'eventPosters' => $eventPosters,
            'eventHistory' => $eventHistory,
            'eventCandidates' => $eventCandidates,
            'containerChangeSummary' => $containerChangeSummary,
            'selectedEventIds' => $selectedEventIds,
            'selectedIds' => GalleryPhotoService::sanitizeIds($content['image_ids'] ?? []),
        ]);
    }

    /**
     * Live status of the published events of one events container, polled by
     * the already opened builder so Calendar changes show up without saving.
     */
    public function actionContainerStatus($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $container = Container::findOne((int)$id);
        if ($container === null || $container->page === null || $container->type !== Container::TYPE_EVENTS) {
            return ['success' => false];
        }

        $page = $container->page;
        $content = $container->getContent();
        $selectedEventIds = GalleryPhotoService::sanitizeIds($content['event_ids'] ?? []);
        $history = CalendarEventService::publishedHistory((int)$container->id, $selectedEventIds);
        $eventPosters = CalendarEventService::posterMap();
        $summary = PageChangeService::containerChangeSummary($page, (int)$container->id);
        $eventChanges = (array)($summary['event_changes'] ?? []);

        $events = [];
        foreach ($history as $event) {
            $rootId = (int)($event['root_event_id'] ?? $event['event_id'] ?? 0);
            $eventId = (int)($event['event_id'] ?? $rootId);
            $posterEntry = $eventPosters[$eventId] ?? $eventPosters[$rootId] ?? null;
            $pendingRemoval = !empty($event['pending_removal'])
                || empty($event['tagged'])
                || !empty($event['missing']);
            $changedAt = $pendingRemoval ? null : ($eventChanges[$rootId] ?? null);
            $dateLabels = CalendarEventService::historyDateLabels($event);
            $rowClass = 'vt-event-history-row'
                . ($pendingRemoval ? ' vt-event-history-row--removing' : '')
                . (!$pendingRemoval && $changedAt !== null ? ' vt-event-history-row--changed' : '');
            $title = trim((string)($event['title'] ?? ''));
            if ($title === '') {
                $title = 'Événement #' . $rootId;
            }

            $events[] = [
                'event_id' => $rootId,
                'title' => $title,
                'date_line' => CalendarEventService::historyDateLine($event),
                'dates' => trim(implode(' · ', array_filter([$dateLabels['created'], $dateLabels['updated']]))),
                'changed' => $changedAt !== null,
                'changed_at' => (string)($changedAt ?? ''),
                'pending_removal' => $pendingRemoval,
                'badges' => CalendarEventService::historyBadges(
                    $event,
                    $pendingRemoval,
                    $changedAt
                ),
                'thumb' => CalendarEventService::historyThumb(
                    $event,
                    is_array($posterEntry) ? $posterEntry : null
                ),
                'row_class' => $rowClass,
            ];
        }

        return [
            'success' => true,
            'events' => $events,
        ];
    }

    private function validateContainerData(Page $page, Container $container, array $data): array
    {
        $errors = [];
        $content = (array)($data['content'] ?? []);

        if ($container->type === Container::TYPE_GALLERY) {
            $imageIds = GalleryPhotoService::sanitizeIds($content['image_ids'] ?? []);
            if (!empty($imageIds)) {
                $taggedCount = (int)\humhub\modules\gallery_plus\models\GalleryImage::find()
                    ->where(['id' => $imageIds, 'is_vitrine' => 1])
                    ->count();
                if ($taggedCount !== count($imageIds)) {
                    $errors[] = 'Une des photos selectionnees n est pas taguée Vitrine.';
                }
                $fileIds = MediaUsageService::imageFileIds($imageIds);
                foreach (MediaUsageService::validateAvailability(
                    $fileIds,
                    MediaUsage::TARGET_PAGE,
                    (int)$page->id,
                ) as $error) {
                    $errors[] = $error;
                }
            }
        } elseif ($container->type === Container::TYPE_EVENTS) {
            foreach ((array)($content['event_ids'] ?? []) as $eventId) {
                if (!EventTagService::isTagged((int)$eventId)) {
                    $errors[] = 'Un evenement selectionne n est pas tagué Vitrine.';
                    break;
                }
            }
        }

        return $errors;
    }

    private function reservePageGalleryImages(Page $page, array &$errors = []): void
    {
        $imageIds = [];
        foreach ($page->getContainers()->all() as $item) {
            if ($item->type !== Container::TYPE_GALLERY) {
                continue;
            }
            $content = $item->getContent();
            if ((string)($content['source'] ?? 'selection') !== 'selection') {
                continue;
            }
            foreach ((array)($content['image_ids'] ?? []) as $imageId) {
                $imageIds[] = (int)$imageId;
            }
        }

        $fileIds = MediaUsageService::imageFileIds($imageIds);
        $origins = [];
        foreach ($fileIds as $fileId) {
            $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
        }
        MediaUsageService::reserveTarget(
            MediaUsage::TARGET_PAGE,
            (int)$page->id,
            $fileIds,
            $origins,
            null,
            MediaUsageService::targetLabel(MediaUsage::TARGET_PAGE, (int)$page->id),
            (int)Yii::$app->user->id,
            $errors,
        );
    }

    public function actionMoveContainer($id)
    {
        $this->forcePostRequest();

        $container = Container::findOne((int)$id);

        if ($container === null) {
            throw new NotFoundHttpException('Conteneur introuvable.');
        }

        $page = $this->findPage((int)$container->page_id);
        $direction = (string)Yii::$app->request->post('direction', 'up');
        $containers = $page->getContainers()->all();

        $index = null;
        foreach ($containers as $i => $item) {
            if ((int)$item->id === (int)$container->id) {
                $index = $i;
                break;
            }
        }

        if ($index !== null) {
            $target = $direction === 'down' ? $index + 1 : $index - 1;
            if (isset($containers[$target])) {
                $tmp = $containers[$index];
                $containers[$index] = $containers[$target];
                $containers[$target] = $tmp;

                foreach ($containers as $position => $item) {
                    $item->updateAttributes(['sort_order' => $position]);
                }

                $page->touch();
            }
        }

        return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
    }

    public function actionDeleteContainer($id)
    {
        $this->forcePostRequest();

        $container = Container::findOne((int)$id);

        if ($container === null) {
            throw new NotFoundHttpException('Conteneur introuvable.');
        }

        $page = $this->findPage((int)$container->page_id);
        EventTagService::removeContainer((int)$container->id);
        $container->delete();
        if ($page->getContainers()->exists()) {
            $errors = [];
            $this->reservePageGalleryImages($page, $errors);
        }
        $page->touch();
        $this->view->success('Conteneur supprimé.');

        return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
    }

    public function actionDelete($id)
    {
        $this->forcePostRequest();

        $page = $this->findPage((int)$id);
        $transaction = Yii::$app->db->beginTransaction();

        try {
            MediaUsageService::withdrawTarget(MediaUsage::TARGET_PAGE, (int)$page->id);
            EventTagService::removePage((int)$page->id);
            Container::deleteAll(['page_id' => $page->id]);
            \humhub\modules\vitrine\models\PageVersion::deleteAll(['page_id' => $page->id]);
            $page->delete();
            $transaction->commit();
            $this->view->success('Page supprimée.');
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            $this->view->error('Suppression impossible : ' . $e->getMessage());
        }

        return $this->redirect(Url::to(['/vitrine/admin/index']));
    }

    public function actionPublish($id)
    {
        $this->forcePostRequest();

        $page = $this->findPage((int)$id);

        try {
            PageBuilder::publish($page);
            $this->view->success('Page publiée.');
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            $this->view->error('Publication impossible : ' . $e->getMessage());
        }

        return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
    }

    /**
     * Admin screen listing the photo/event media usage history.
     */
    public function actionMediaUsage($search = null)
    {
        $filters = [
            'search' => trim((string)Yii::$app->request->get('search', $search ?? '')),
            'author' => (int)Yii::$app->request->get('author', 0),
            'gallery' => trim((string)Yii::$app->request->get('gallery', '')),
            'state' => trim((string)Yii::$app->request->get('state', '')),
            'target' => trim((string)Yii::$app->request->get('target', '')),
            'date_from' => trim((string)Yii::$app->request->get('date_from', '')),
            'date_to' => trim((string)Yii::$app->request->get('date_to', '')),
        ];

        return $this->render('media_usage', [
            'rows' => MediaUsageService::historyRows($filters),
            'filters' => $filters,
            'search' => $filters['search'],
            'filterOptions' => MediaUsageService::historyFilterOptions(),
        ]);
    }

    public function actionResetMediaUsage($fileId)
    {
        $this->forcePostRequest();
        $errors = MediaUsageService::resetUsage((int)$fileId);

        if (empty($errors)) {
            $this->view->success('Historique du media reinitialise.');
        } else {
            $this->view->error($errors[0]);
        }

        return $this->redirect(Url::to(['/vitrine/admin/media-usage']));
    }

    private function findPage(int $id): Page
    {
        $page = Page::findOne($id);

        if ($page === null) {
            throw new NotFoundHttpException('Page introuvable.');
        }

        return $page;
    }

    public function actionPostPreview($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Post::findOne((int)$id);
        if ($post === null || !PostTagService::isTagged((int)$post->id)) {
            return ['success' => false, 'message' => 'Article introuvable.'];
        }

        $posted = Yii::$app->request->post();
        $meta = $posted['post_meta'][(int)$post->id] ?? $posted;
        if (!is_array($meta)) {
            $meta = [];
        }

        $presentation = new PostPresentation(['post_id' => (int)$post->id]);
        $coverId = (int)($meta['cover_file_id'] ?? 0);
        $presentation->cover_file_id = $coverId > 0 ? $coverId : null;
        $presentation->show_other_images = (int)($meta['show_other_images'] ?? 0) === 1 ? 1 : 0;
        $category = trim((string)($meta['category'] ?? ''));
        $presentation->category = $category !== '' ? $category : null;
        $presentation->presentation = PostPresentation::normalizePresentation($meta['presentation'] ?? '');
        $presentation->text_side = GalleryPresentation::normalizeTextSide($meta['text_side'] ?? null);
        $presentation->text_width = GalleryPresentation::normalizeTextWidth($meta['text_width'] ?? null);
        $presentation->setPresentationOptionsArray((array)($meta['presentation_options'] ?? []));
        $presentation->featured_image_width = PostPresentation::normalizeFeaturedImageWidth(
            $meta['featured_image_width'] ?? null
        );
        $presentation->slug = trim((string)($meta['slug'] ?? '')) ?: 'preview';

        $articleData = BlogService::presentArticle($post, true, $presentation);
        $html = $this->renderPartial('@vitrine/views/article/_content', [
            'article' => $articleData,
            'previewOnly' => true,
        ]);

        return ['success' => true, 'html' => $html];
    }

    public function actionPostTag()
    {
        $this->forcePostRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Post::findOne((int)Yii::$app->request->post('post_id', 0));
        if ($post === null) {
            return ['success' => false, 'message' => 'Post introuvable.'];
        }

        $tagged = (int)Yii::$app->request->post('tagged', 0) === 1;
        $errors = [];
        if (!PostTagService::setTagged($post, $tagged, (int)Yii::$app->user->id, $errors)) {
            return ['success' => false, 'message' => $errors[0] ?? 'Action impossible.'];
        }

        return [
            'success' => true,
            'tagged' => PostTagService::isTagged((int)$post->id),
            'html' => PostTagRenderer::render($post),
            'editHtml' => PostTagRenderer::renderEditField($post),
        ];
    }

    public function actionMembers()
    {
        $pending = MemberProfile::find()
            ->where(['status' => MemberProfile::STATUS_SUBMITTED])
            ->orderBy(['submitted_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        $publishedItems = MemberService::publishedProfilePresentations();
        $rejected = MemberProfile::find()
            ->where(['status' => MemberProfile::STATUS_REJECTED])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        $users = User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->orderBy(['username' => SORT_ASC])
            ->all();
        $profileUserIds = array_map('intval', MemberProfile::find()->select('user_id')->column());
        $memberChanges = [];
        foreach ($publishedItems as $item) {
            $memberChanges[(int)$item['profile']->id] = PageChangeService::memberChangeSummary($item['profile']);
        }

        return $this->render('members', [
            'pending' => $pending,
            'publishedItems' => $publishedItems,
            'rejected' => $rejected,
            'users' => $users,
            'profileUserIds' => $profileUserIds,
            'memberChanges' => $memberChanges,
        ]);
    }

    public function actionCreateMember()
    {
        $this->forcePostRequest();
        $userId = (int)Yii::$app->request->post('user_id', 0);
        $user = User::findOne($userId);

        if ($user === null || (int)$user->status !== User::STATUS_ENABLED) {
            $this->view->error('Membre introuvable.');

            return $this->redirect(Url::to(['/vitrine/admin/members']));
        }

        $profile = MemberProfile::find()->where(['user_id' => $userId])->one();

        if ($profile !== null) {
            $this->view->info('Ce membre possède déjà un profil vitrine.');

            return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
        }

        $profile = new MemberProfile([
            'user_id' => $userId,
            'status' => MemberProfile::STATUS_DRAFT,
        ]);

        if ($user->profile !== null) {
            $profile->first_name = trim((string)$user->profile->firstname);
            $profile->last_name = trim((string)$user->profile->lastname);
        }

        if ($profile->save()) {
            $this->view->success('Profil vitrine créé. Vous pouvez le préremplir avant validation.');

            return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
        }

        $this->view->error('Impossible de créer le profil vitrine.');

        return $this->redirect(Url::to(['/vitrine/admin/members']));
    }

    public function actionMember($id)
    {
        $profile = $this->findMemberProfile((int)$id);

        $block = MemberService::liveMemberBlock($profile, true);
        $validationErrors = MemberService::validateProfileForSubmission($profile);
        $presentations = $profile->getPresentations()->all();

        return $this->render('member', [
            'profile' => $profile,
            'block' => $block,
            'validationErrors' => $validationErrors,
            'presentations' => $presentations,
            'seriesList' => $profile->getSeries()->with('photos')->all(),
            'memberChanges' => PageChangeService::memberChangeSummary($profile),
        ]);
    }

    public function actionMemberSaveProfile($id)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);

        $errors = MemberService::updateProfile($profile, [
            'first_name' => (string)Yii::$app->request->post('first_name', ''),
            'last_name' => (string)Yii::$app->request->post('last_name', ''),
            'bio' => (string)Yii::$app->request->post('bio', ''),
            'website' => (string)Yii::$app->request->post('website', ''),
            'contact_email' => (string)Yii::$app->request->post('contact_email', ''),
            'facebook' => (string)Yii::$app->request->post('facebook', ''),
            'linkedin' => (string)Yii::$app->request->post('linkedin', ''),
            'instagram' => (string)Yii::$app->request->post('instagram', ''),
            'behance' => (string)Yii::$app->request->post('behance', ''),
            'flickr' => (string)Yii::$app->request->post('flickr', ''),
            'portrait' => UploadedFile::getInstanceByName('portrait'),
            'remove_portrait' => (int)Yii::$app->request->post('remove_portrait', 0) === 1,
        ]);

        if (!empty($errors)) {
            $this->view->error($errors[0]);
        } else {
            $this->view->success('Profil membre enregistré.');
        }

        return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
    }

    public function actionMemberAppearance($id)
    {
        $profile = $this->findMemberProfile((int)$id);
        $errors = [];

        if (Yii::$app->request->isPost) {
            $errors = MemberService::updateAppearance($profile, [
                'background_color' => (string)Yii::$app->request->post('background_color', ''),
                'veil_enabled' => (int)Yii::$app->request->post('veil_enabled', 0) === 1,
                'vellum_duration_ms' => (string)Yii::$app->request->post('vellum_duration_ms', MemberService::DEFAULT_VELLUM_DURATION_MS),
            ]);

            if (empty($errors)) {
                $this->view->success('Apparence enregistrée.');

                return $this->redirect(Url::to(['/vitrine/admin/member-appearance', 'id' => $profile->id]));
            }
        }

        return $this->render('member_appearance', [
            'profile' => $profile,
            'errors' => $errors,
            'cancelUrl' => Url::to(['/vitrine/admin/member', 'id' => $profile->id]),
            'actionUrl' => Url::to(['/vitrine/admin/member-appearance', 'id' => $profile->id]),
        ]);
    }

    public function actionMemberSeries($id, $series = null)
    {
        $profile = $this->findMemberProfile((int)$id);

        $isNew = $series === null;

        if ($isNew) {
            if ($profile->getSeries()->count() >= MemberService::maxSeries()) {
                $this->view->error('Ce membre a atteint le nombre maximum de séries.');

                return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
            }

            $seriesModel = new MemberSeries([
                'profile_id' => (int)$profile->id,
                'display_mode' => 'row',
                'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                'presentation_options' => GalleryPresentation::encodePresentationOptions([]),
            ]);
            $selectedIds = [];
        } else {
            $seriesModel = $this->findSeriesForProfile((int)$series, $profile);
            $selectedIds = array_map('intval', $seriesModel->getPhotos()->select('image_id')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->column());
        }

        $errors = [];

        if (Yii::$app->request->isPost) {
            $postedTitle = trim((string)Yii::$app->request->post('title', ''));
            $postedIds = GalleryPhotoService::sanitizeIds((array)Yii::$app->request->post('image_ids', []));
            $postedDisplay = (string)Yii::$app->request->post('display_mode', 'row');
            $postedIntro = trim((string)Yii::$app->request->post('intro', ''));
            $postedCover = (int)Yii::$app->request->post('cover_image_id', 0);
            $postedTextSide = (string)Yii::$app->request->post('text_side', GalleryPresentation::DEFAULT_TEXT_SIDE);
            $postedTextWidth = (int)Yii::$app->request->post('text_width', GalleryPresentation::DEFAULT_TEXT_WIDTH);
            $postedPresentationOptions = (array)Yii::$app->request->post('presentation_options', []);

            $errors = MemberService::saveSeries(
                $profile,
                $isNew ? null : $seriesModel,
                $postedTitle,
                $postedIds,
                $postedDisplay,
                $postedIntro,
                $postedCover > 0 ? $postedCover : null,
                $postedTextSide,
                $postedTextWidth,
                $postedPresentationOptions,
            );

            if (empty($errors)) {
                $this->view->success('Série enregistrée.');

                return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
            }

            $seriesModel->title = $postedTitle;
            $seriesModel->display_mode = $postedDisplay;
            $seriesModel->intro = $postedIntro === '' ? null : $postedIntro;
            $seriesModel->text_side = GalleryPresentation::normalizeTextSide($postedTextSide);
            $seriesModel->text_width = GalleryPresentation::normalizeTextWidth($postedTextWidth);
            $seriesModel->presentation_options = GalleryPresentation::encodePresentationOptions($postedPresentationOptions);
            $seriesModel->cover_image_id = ($postedCover > 0 && in_array($postedCover, $postedIds, true)) ? $postedCover : null;
            $selectedIds = $postedIds;
        }

        return $this->render('member_series', [
            'profile' => $profile,
            'series' => $seriesModel,
            'isNew' => $isNew,
            'composerImages' => MemberService::composerImagesForProfile($profile, $isNew ? 0 : (int)$seriesModel->id),
            'selectedIds' => $selectedIds,
            'maxPhotos' => MemberService::maxPhotosPerSeries(),
            'errors' => $errors,
        ]);
    }

    public function actionMemberDeleteSeries($id)
    {
        $this->forcePostRequest();
        $series = MemberSeries::findOne((int)$id);

        if ($series === null) {
            throw new NotFoundHttpException('Série introuvable.');
        }

        $profile = $this->findMemberProfile((int)$series->profile_id);

        if (MemberService::deleteSeries($profile, $series)) {
            $this->view->success('Série supprimée.');
        } else {
            $this->view->error('Impossible de supprimer la série.');
        }

        return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
    }

    public function actionApproveMember($id)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);

        try {
            MemberService::approve($profile, (int)Yii::$app->user->id);
            $this->view->success('Présentation validée et publiée.');
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            $this->view->error('Validation impossible : ' . $e->getMessage());
        }

        return $this->redirect(Url::to(['/vitrine/admin/member', 'id' => $profile->id]));
    }

    public function actionRejectMember($id)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);
        $reason = (string)Yii::$app->request->post('reason', '');
        MemberService::reject($profile, $reason);
        $this->view->success('Présentation refusée.');

        return $this->redirect(Url::to(['/vitrine/admin/members']));
    }

    public function actionReorderMembers()
    {
        $this->forcePostRequest();
        Yii::$app->response->format = Response::FORMAT_JSON;

        $posted = Yii::$app->request->post('order', []);
        if (!is_array($posted)) {
            $posted = [];
        }

        try {
            $order = MemberService::reorder($posted);
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            Yii::$app->response->statusCode = 500;

            return [
                'success' => false,
                'message' => 'Impossible d’enregistrer l’ordre des membres.',
            ];
        }

        return [
            'success' => true,
            'order' => $order,
        ];
    }

    private function findMemberProfile(int $id): MemberProfile
    {
        $profile = MemberProfile::findOne($id);

        if ($profile === null) {
            throw new NotFoundHttpException('Profil membre introuvable.');
        }

        return $profile;
    }

    private function findSeriesForProfile(int $id, MemberProfile $profile): MemberSeries
    {
        $series = MemberSeries::findOne($id);

        if ($series === null || (int)$series->profile_id !== (int)$profile->id) {
            throw new NotFoundHttpException('Série introuvable.');
        }

        return $series;
    }

    private function defaultsFor(string $type): array
    {
        switch ($type) {
            case Container::TYPE_GALLERY:
                return [
                    'settings' => [
                        'width' => 'wide',
                        'display' => 'masonry',
                        'columns' => 3,
                        'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                        'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                        'presentation_options' => GalleryPresentation::normalizePresentationOptions([]),
                    ],
                    'content' => [
                        'title' => 'Photographies',
                        'subtitle' => '',
                        'source' => 'selection',
                        'image_ids' => [],
                    ],
                ];

            case Container::TYPE_EVENTS:
                return [
                    'settings' => ['width' => 'normal'],
                    'content' => [
                        'title' => 'Agenda',
                        'subtitle' => '',
                        'event_ids' => [],
                        'limit' => 3,
                        'days' => 365,
                        'show_cancelled' => 0,
                        'show_link' => 0,
                    ],
                ];

            case Container::TYPE_MEMBERS:
                return [
                    'settings' => ['width' => 'wide'],
                    'content' => [
                        'title' => 'Nos membres',
                        'subtitle' => '',
                    ],
                ];

            case Container::TYPE_BLOG:
                return [
                    'settings' => ['width' => 'wide'],
                    'content' => [
                        'title' => 'Journal',
                        'subtitle' => '',
                        'limit' => 9,
                        'show_filter' => 1,
                    ],
                ];

            default:
                return [
                    'settings' => ['width' => 'normal', 'align' => 'left'],
                    'content' => [
                        'eyebrow' => '',
                        'title' => 'Titre de la section',
                        'body' => '',
                        'button_label' => '',
                        'button_url' => '',
                    ],
                ];
        }
    }

    private function containerDataFromPost(string $type, array $post): array
    {
        $pick = static function ($value, array $allowed, $default) {
            return in_array($value, $allowed, true) ? $value : $default;
        };

        switch ($type) {
            case Container::TYPE_GALLERY:
                $width = $pick($post['width'] ?? 'wide', ['normal', 'wide'], 'wide');
                $display = \humhub\modules\vitrine\components\GalleryPresentation::normalize(
                    $post['display'] ?? 'masonry',
                    'masonry',
                );
                $columns = (int)($post['columns'] ?? 3);
                $columns = in_array($columns, [2, 3, 4], true) ? $columns : 3;
                $textSide = GalleryPresentation::normalizeTextSide(
                    $post['text_side'] ?? GalleryPresentation::DEFAULT_TEXT_SIDE
                );
                $textWidth = GalleryPresentation::normalizeTextWidth(
                    $post['text_width'] ?? GalleryPresentation::DEFAULT_TEXT_WIDTH
                );
                $presentationOptions = GalleryPresentation::normalizePresentationOptions(
                    $post['presentation_options'] ?? []
                );

                return [
                    'settings' => [
                        'width' => $width,
                        'display' => $display,
                        'columns' => $columns,
                        'text_side' => $textSide,
                        'text_width' => $textWidth,
                        'presentation_options' => $presentationOptions,
                    ],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'source' => 'selection',
                        'image_ids' => GalleryPhotoService::sanitizeIds((array)($post['image_ids'] ?? [])),
                    ],
                ];

            case Container::TYPE_EVENTS:
                $width = $pick($post['width'] ?? 'normal', ['normal', 'wide'], 'normal');
                $limit = max(1, min(12, (int)($post['limit'] ?? 3)));
                $days = max(1, min(730, (int)($post['days'] ?? 365)));

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'event_ids' => array_values(array_unique(array_filter(array_map(
                            [EventTagService::class, 'resolveRootEventId'],
                            GalleryPhotoService::sanitizeIds((array)($post['event_ids'] ?? [])),
                        )))),
                        'limit' => $limit,
                        'days' => $days,
                        'show_cancelled' => (int)($post['show_cancelled'] ?? 0) === 1 ? 1 : 0,
                        'show_link' => (int)($post['show_link'] ?? 0) === 1 ? 1 : 0,
                    ],
                ];

            case Container::TYPE_MEMBERS:
                $width = $pick($post['width'] ?? 'wide', ['normal', 'wide'], 'wide');

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                    ],
                ];

            case Container::TYPE_BLOG:
                $width = $pick($post['width'] ?? 'wide', ['normal', 'wide'], 'wide');
                $limit = max(1, min(24, (int)($post['limit'] ?? 9)));

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'limit' => $limit,
                        'show_filter' => (int)($post['show_filter'] ?? 0) === 1 ? 1 : 0,
                    ],
                ];

            default:
                $width = $pick($post['width'] ?? 'normal', ['normal', 'wide', 'narrow'], 'normal');
                $align = $pick($post['align'] ?? 'left', ['left', 'center'], 'left');

                return [
                    'settings' => ['width' => $width, 'align' => $align],
                    'content' => [
                        'eyebrow' => trim((string)($post['eyebrow'] ?? '')),
                        'title' => trim((string)($post['title'] ?? '')),
                        'body' => trim((string)($post['body'] ?? '')),
                        'button_label' => trim((string)($post['button_label'] ?? '')),
                        'button_url' => trim((string)($post['button_url'] ?? '')),
                    ],
                ];
        }
    }
}
