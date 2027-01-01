<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\Controller;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\post\models\forms\PostEditForm;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\components\AdminHubService;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\BuilderService;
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
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\VitrineText;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\Inflector;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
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

    public function actionGalleries()
    {
        return $this->render('galleries', [
            'spaceGalleries' => AdminHubService::spaceGalleryRows(),
            'galleryModuleAvailable' => Yii::$app->getModule('gallery_plus') !== null,
        ]);
    }

    public function actionHumhub()
    {
        return $this->render('humhub', [
            'links' => AdminHubService::humhubLinks(),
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

        if (!$page->isNewRecord) {
            if (Yii::$app->request->get('classic')) {
                return $this->redirect(Url::to(['/vitrine/admin/edit', 'id' => $page->id]));
            }
            $this->subLayout = null;

            return $this->render('workspace', [
                'page' => $page,
                'builderData' => BuilderService::workspaceData($page),
            ]);
        }

        return $this->render('edit', [
            'page' => $page,
        ]);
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

    /* ------------------------------------------------------------------
     * Unified builder workspace (JSON endpoints)
     * ------------------------------------------------------------------ */

    public function actionBuilderSave($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $container = Container::findOne((int)$id);
        if ($container === null || $container->page === null) {
            return $this->builderError('Conteneur introuvable.');
        }
        $page = $container->page;
        $post = Yii::$app->request->post();
        $data = BuilderService::normalizeContainerData($container->type, $post);
        $errors = $this->validateContainerData($page, $container, $data);

        if ($container->type === Container::TYPE_GALLERY && empty($data['content']['image_ids'])) {
            $errors[] = 'Sélectionnez au moins une photo pour cette section.';
        }

        if (empty($errors)) {
            $this->persistContainerData($container, $page, $post, $data, $errors);
        }
        if (!empty($errors)) {
            return $this->builderError($errors[0], $errors);
        }

        $response = $this->builderWorkspaceResponse($page, ['container_id' => (int)$container->id]);
        $previewData = PageBuilder::presentDraft($page);
        foreach ($previewData['containers'] as $item) {
            if ((int)($item['id'] ?? 0) === (int)$container->id) {
                $response['preview_html'] = $this->renderPartial('@vitrine/views/page/_container_' . $item['type'], [
                    'container' => $item,
                    'pageData' => $previewData,
                ]);
                break;
            }
        }

        return $response;
    }

    public function actionBuilderAdd($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $page = $this->findPage((int)$id);
        $request = Yii::$app->request;
        $type = (string)$request->post('type', Container::TYPE_TEXT);
        if (!array_key_exists($type, Container::typeOptions())) {
            return $this->builderError('Type de conteneur inconnu.');
        }

        $defaults = BuilderService::defaultsFor($type);
        $base = array_merge($defaults['settings'], $defaults['content']);
        $post = array_merge($base, $request->post());
        $data = BuilderService::normalizeContainerData($type, $post);

        $max = Container::find()->where(['page_id' => $page->id])->max('sort_order');
        $container = new Container([
            'page_id' => (int)$page->id,
            'type' => $type,
            'sort_order' => $max === null ? 0 : (int)$max + 1,
        ]);

        $errors = $this->validateContainerData($page, $container, $data);
        if ($type === Container::TYPE_GALLERY && empty($data['content']['image_ids'])) {
            $errors[] = 'Sélectionnez au moins une photo pour créer une section Photos.';
        }
        if (empty($errors)) {
            $this->persistContainerData($container, $page, $post, $data, $errors);
        }
        if (!empty($errors)) {
            return $this->builderError($errors[0], $errors);
        }

        $beforeId = (int)$request->post('before_id', 0);
        $afterId = (int)$request->post('after_id', 0);
        if ($beforeId > 0) {
            $this->reorderContainerAfter($page, (int)$container->id, 0, $beforeId);
        } elseif ($afterId > 0) {
            $this->reorderContainerAfter($page, (int)$container->id, $afterId);
        }

        return $this->builderWorkspaceResponse($page, ['container_id' => (int)$container->id]);
    }

    public function actionBuilderDuplicate($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $source = Container::findOne((int)$id);
        if ($source === null || $source->page === null) {
            return $this->builderError('Conteneur introuvable.');
        }
        $page = $source->page;
        $content = $source->getContent();
        if (isset($content['title']) && trim((string)$content['title']) !== '') {
            $content['title'] = trim((string)$content['title']) . ' (copie)';
        }
        $data = ['settings' => $source->getSettings(), 'content' => $content];
        $max = Container::find()->where(['page_id' => $page->id])->max('sort_order');
        $copy = new Container([
            'page_id' => (int)$page->id,
            'type' => $source->type,
            'sort_order' => $max === null ? 0 : (int)$max + 1,
        ]);

        $errors = $this->validateContainerData($page, $copy, $data);
        if ($source->type === Container::TYPE_GALLERY && empty($content['image_ids'])) {
            $errors[] = 'La section Photos dupliquée ne contient aucune photo : ajoutez-en au moins une avant de la dupliquer.';
        }
        if (empty($errors)) {
            $this->persistContainerData($copy, $page, [], $data, $errors);
        }
        if (!empty($errors)) {
            return $this->builderError($errors[0], $errors);
        }

        $this->reorderContainerAfter($page, (int)$copy->id, (int)$source->id);

        return $this->builderWorkspaceResponse($page, ['container_id' => (int)$copy->id]);
    }

    public function actionBuilderDelete($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $container = Container::findOne((int)$id);
        if ($container === null || $container->page === null) {
            return $this->builderError('Conteneur introuvable.');
        }
        $page = $container->page;
        EventTagService::removeContainer((int)$container->id);
        $container->delete();
        if ($page->getContainers()->exists()) {
            $errors = [];
            $this->reservePageGalleryImages($page, $errors);
        }
        $page->touch();
        PageChangeService::clearCache();

        return $this->builderWorkspaceResponse($page, ['deleted_id' => (int)$id]);
    }

    public function actionBuilderReorder($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $page = $this->findPage((int)$id);
        $posted = Yii::$app->request->post('order', []);
        if (is_string($posted)) {
            $decoded = json_decode($posted, true);
            $posted = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($posted)) {
            $posted = [];
        }
        $containers = $page->getContainers()->all();
        $byId = [];
        foreach ($containers as $container) {
            $byId[(int)$container->id] = $container;
        }
        $orderedIds = [];
        foreach ($posted as $postedId) {
            $postedId = (int)$postedId;
            if (isset($byId[$postedId]) && !in_array($postedId, $orderedIds, true)) {
                $orderedIds[] = $postedId;
            }
        }
        foreach ($containers as $container) {
            $cid = (int)$container->id;
            if (!in_array($cid, $orderedIds, true)) {
                $orderedIds[] = $cid;
            }
        }
        foreach ($orderedIds as $position => $cid) {
            $byId[$cid]->updateAttributes(['sort_order' => $position]);
        }
        $page->touch();
        PageChangeService::clearCache();

        return $this->builderWorkspaceResponse($page);
    }

    public function actionArticleSource($id)
    {
        $post = Post::findOne((int)$id);
        if ($post === null || !PostTagService::isTagged((int)$post->id)) {
            throw new NotFoundHttpException('Article introuvable.');
        }
        if (!$post->content->canEdit()) {
            throw new ForbiddenHttpException('Modification de cet article non autorisée.');
        }

        $model = new PostEditForm(['post' => $post]);
        $errors = [];

        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return $this->redirect(Url::to(['/vitrine/admin/article-source', 'id' => (int)$post->id, 'saved' => 1]));
            }
            $errors = $model->getFirstErrors();
        }

        $submitUrl = Url::to(['/vitrine/admin/article-source', 'id' => (int)$post->id]);
        $this->subLayout = null;
        $this->layout = '@vitrine/views/layouts/article-source';

        return $this->render('article_source', [
            'post' => $post,
            'model' => $model,
            'errors' => $errors,
            'submitUrl' => $submitUrl,
            'fileHandlers' => FileHandlerCollection::getByType([FileHandlerCollection::TYPE_IMPORT, FileHandlerCollection::TYPE_CREATE]),
            'viewContext' => 'stream',
        ]);
    }

    public function actionBuilderRefresh($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $page = $this->findPage((int)$id);

        return [
            'success' => true,
            'data' => BuilderService::workspaceData($page),
        ];
    }

    public function actionBuilderPreview($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $container = Container::findOne((int)$id);
        if ($container === null || $container->page === null || $container->type !== Container::TYPE_GALLERY) {
            return $this->builderError('Aperçu indisponible pour ce conteneur.');
        }
        $page = $container->page;
        $request = Yii::$app->request;
        $postedSettings = $request->post('settings', []);
        if (is_string($postedSettings)) {
            $decoded = json_decode($postedSettings, true);
            $postedSettings = is_array($decoded) ? $decoded : [];
        }
        $merged = array_merge($container->getSettings(), is_array($postedSettings) ? $postedSettings : []);
        $postedContent = $request->post('content', []);
        if (is_string($postedContent)) {
            $decodedContent = json_decode($postedContent, true);
            $postedContent = is_array($decodedContent) ? $decodedContent : [];
        }
        $mergedContent = array_merge($container->getContent(), is_array($postedContent) ? $postedContent : []);
        $imageIds = GalleryPhotoService::sanitizeIds((array)($mergedContent['image_ids'] ?? []));
        if (empty($imageIds)) {
            $imageIds = GalleryPhotoService::sanitizeIds((array)($container->getContent()['image_ids'] ?? []));
        }
        $mergedContent['image_ids'] = $imageIds;
        $mergedContent['images'] = GalleryPhotoService::imagesByIds(
            $imageIds,
            true,
            MediaUsage::TARGET_PAGE,
            (int)$page->id,
            false,
        );
        $mergedContent['title'] = trim((string)($mergedContent['title'] ?? ''));
        $mergedContent['subtitle'] = trim((string)($mergedContent['subtitle'] ?? ''));
        $columns = (int)($merged['columns'] ?? 3);
        $normalizedSettings = [
            'width' => in_array($merged['width'] ?? 'wide', ['narrow', 'normal', 'wide'], true) ? $merged['width'] : 'wide',
            'display' => GalleryPresentation::normalize($merged['display'] ?? 'masonry', 'masonry'),
            'columns' => in_array($columns, [2, 3, 4], true) ? $columns : 3,
            'text_side' => GalleryPresentation::normalizeTextSide($merged['text_side'] ?? null),
            'text_width' => GalleryPresentation::normalizeTextWidth($merged['text_width'] ?? null),
            'presentation_options' => GalleryPresentation::normalizePresentationOptions($merged['presentation_options'] ?? []),
        ];

        $data = PageBuilder::presentDraft($page);
        $selected = null;
        foreach ($data['containers'] as $item) {
            if ((int)($item['id'] ?? 0) === (int)$container->id) {
                $item['settings'] = $normalizedSettings;
                $item['content'] = $mergedContent;
                $selected = $item;
                break;
            }
        }
        if ($selected === null) {
            return $this->builderError('Conteneur introuvable dans le brouillon.');
        }
        $html = $this->renderPartial('@vitrine/views/page/_container_gallery', [
            'container' => $selected,
            'pageData' => $data,
        ]);

        return ['success' => true, 'html' => $html];
    }

    /**
     * Save the Journal layout settings of one tagged article (workspace source
     * overlay). Text and photos stay in the HumHub feed.
     */
    public function actionBuilderSavePost($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $container = Container::findOne((int)$id);
        if ($container === null || $container->type !== Container::TYPE_BLOG || $container->page === null) {
            return $this->builderError('Section Journal introuvable.');
        }
        $post = Post::findOne((int)Yii::$app->request->post('post_id', 0));
        if ($post === null || !PostTagService::isTagged((int)$post->id)) {
            return $this->builderError('Article introuvable ou non tagué « Article Vitrine ».');
        }

        $request = Yii::$app->request;
        $meta = [
            'presentation' => (string)$request->post('presentation', ''),
            'text_side' => (string)$request->post('text_side', ''),
            'text_width' => (int)$request->post('text_width', 0),
            'presentation_options' => (array)$request->post('presentation_options', []),
            'featured_presentation' => (string)$request->post('featured_presentation', ''),
            'featured_text_side' => (string)$request->post('featured_text_side', ''),
            'featured_text_width' => (int)$request->post('featured_text_width', 0),
            'featured_presentation_options' => (array)$request->post('featured_presentation_options', []),
            'cover_file_id' => (int)$request->post('cover_file_id', 0),
            'show_other_images' => (int)$request->post('show_other_images', 0),
            'category' => (string)$request->post('category', ''),
            'featured_image_width' => (int)$request->post('featured_image_width', 0),
            'slug' => (string)$request->post('slug', ''),
        ];

        $errors = BlogService::savePresentation($post, $meta);
        if (!empty($errors)) {
            return $this->builderError($errors[0], $errors);
        }
        PageChangeService::clearCache();

        return $this->builderWorkspaceResponse($container->page, ['post_id' => (int)$post->id]);
    }

    /**
     * Remove the « Article Vitrine » tag from one post (the post itself stays
     * in the HumHub feed).
     */
    public function actionBuilderRemovePost($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $container = Container::findOne((int)$id);
        if ($container === null || $container->type !== Container::TYPE_BLOG || $container->page === null) {
            return $this->builderError('Section Journal introuvable.');
        }
        $post = Post::findOne((int)Yii::$app->request->post('post_id', 0));
        if ($post === null) {
            return $this->builderError('Article introuvable.');
        }

        $errors = [];
        if (!PostTagService::setTagged($post, false, (int)Yii::$app->user->id, $errors)) {
            return $this->builderError($errors[0] ?? 'Retrait impossible.');
        }
        BlogService::flushEntriesCache();
        PageChangeService::clearCache();

        return $this->builderWorkspaceResponse($container->page, ['post_id' => (int)$post->id]);
    }

    public function actionBuilderSaveText($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->builderError('Méthode non autorisée.');
        }
        $text = VitrineText::findOne((int)$id);
        if ($text === null) {
            return $this->builderError('Texte introuvable.');
        }
        $page = $this->findPage((int)Yii::$app->request->post('page_id', 0));
        $text->title = trim((string)Yii::$app->request->post('title', ''));
        $text->subtitle = trim((string)Yii::$app->request->post('subtitle', ''));
        $text->body = (string)Yii::$app->request->post('body', '');
        if (!$text->validate()) {
            $errors = array_values($text->getFirstErrors());
            return $this->builderError($errors[0] ?? 'Texte invalide.', $errors);
        }
        $text->save(false);
        PageChangeService::clearCache();

        return $this->builderWorkspaceResponse($page, ['text_id' => (int)$text->id]);
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function builderWorkspaceResponse(Page $page, array $extra = []): array
    {
        return array_merge(['success' => true], $extra, [
            'data' => BuilderService::workspaceData($page),
        ]);
    }

    /**
     * @param string[] $errors
     * @return array<string, mixed>
     */
    private function builderError(string $message, array $errors = []): array
    {
        Yii::$app->response->statusCode = 200;

        return [
            'success' => false,
            'message' => $message,
            'errors' => !empty($errors) ? array_values($errors) : [$message],
        ];
    }

    private function reorderContainerAfter(Page $page, int $containerId, int $afterId, int $beforeId = 0): void
    {
        $containers = $page->getContainers()->all();
        $ordered = [];
        $moved = null;
        foreach ($containers as $container) {
            if ((int)$container->id === $containerId) {
                $moved = $container;
                continue;
            }
            $ordered[] = $container;
        }
        if ($moved === null) {
            return;
        }
        $insertAt = count($ordered);
        if ($beforeId > 0) {
            foreach ($ordered as $index => $container) {
                if ((int)$container->id === $beforeId) {
                    $insertAt = $index;
                    break;
                }
            }
        } elseif ($afterId > 0) {
            foreach ($ordered as $index => $container) {
                if ((int)$container->id === $afterId) {
                    $insertAt = $index + 1;
                    break;
                }
            }
        }
        array_splice($ordered, $insertAt, 0, [$moved]);
        foreach ($ordered as $position => $container) {
            $container->updateAttributes(['sort_order' => $position]);
        }
    }

    /**
     * Save settings/content and run the type-specific side effects inside one
     * transaction. Shared by the historical container form and the workspace.
     *
     * @param array<string, mixed> $post
     * @param array{settings: array<string, mixed>, content: array<string, mixed>} $data
     * @param string[] $errors
     */
    private function persistContainerData(Container $container, Page $page, array $post, array $data, array &$errors): bool
    {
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
                    (array)($post['event_illustrations'] ?? []),
                    (array)($post['event_poster_positions'] ?? []),
                    (array)($post['event_show_gallery'] ?? []),
                    (array)($post['event_show_files'] ?? []),
                    (array)($post['event_presentations'] ?? []),
                    (array)($post['event_text_sides'] ?? []),
                    (array)($post['event_text_widths'] ?? []),
                    (array)($post['event_presentation_options'] ?? [])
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
            PageChangeService::clearCache();

            return true;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, 'vitrine');
            $errors[] = $e->getMessage() ?: 'Impossible d enregistrer le conteneur.';

            return false;
        }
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
        } elseif ($container->type === Container::TYPE_EDITORIAL_TEXT) {
            $textId = (int)($content['text_id'] ?? 0);
            if ($textId <= 0 || VitrineText::findOne($textId) === null) {
                $errors[] = 'Sélectionnez un texte éditorial dans la bibliothèque.';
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
        $presentation->featured_presentation = PostPresentation::normalizeFeaturedPresentation(
            $meta['featured_presentation'] ?? PostPresentation::DEFAULT_FEATURED_PRESENTATION
        );
        $presentation->featured_text_side = GalleryPresentation::normalizeTextSide($meta['featured_text_side'] ?? null);
        $presentation->featured_text_width = GalleryPresentation::normalizeTextWidth($meta['featured_text_width'] ?? null);
        $presentation->setFeaturedPresentationOptionsArray((array)($meta['featured_presentation_options'] ?? []));
        $presentation->slug = trim((string)($meta['slug'] ?? '')) ?: 'preview';

        $placement = (string)Yii::$app->request->post('placement', 'detail');
        if (!in_array($placement, ['featured', 'card', 'detail'], true)) {
            $placement = 'detail';
        }

        $articleData = BlogService::presentArticle($post, true, $presentation);
        if ($placement === 'featured') {
            $html = $this->renderPartial('@vitrine/views/blog/_featured', [
                'article' => $articleData,
                'previewOnly' => true,
            ]);
        } elseif ($placement === 'card') {
            $html = $this->renderPartial('@vitrine/views/blog/_card', [
                'article' => $articleData,
                'previewOnly' => true,
            ]);
        } else {
            $html = $this->renderPartial('@vitrine/views/article/_content', [
                'article' => $articleData,
                'previewOnly' => true,
            ]);
        }

        return ['success' => true, 'html' => $html, 'placement' => $placement];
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

    private function isEmbedRequest(): bool
    {
        return (string)Yii::$app->request->get('embed', '') === '1';
    }

    /**
     * @return array<string, int>
     */
    private function embedParams(): array
    {
        return $this->isEmbedRequest() ? ['embed' => 1] : [];
    }

    /**
     * @return array<string, string>
     */
    private function embedTabParams(string $tab): array
    {
        return $this->isEmbedRequest() ? ['tab' => $tab] : [];
    }

    private function renderMemberEmbed(string $view, array $params)
    {
        if ($this->isEmbedRequest()) {
            $this->subLayout = null;
            $this->layout = '@vitrine/views/layouts/embed';
            $params['embed'] = true;
        } else {
            $params['embed'] = false;
        }

        return $this->render($view, $params);
    }

    public function actionMember($id)
    {
        $profile = $this->findMemberProfile((int)$id);
        $embed = $this->isEmbedRequest();
        $showPreview = !$embed || (string)Yii::$app->request->get('preview', '') === '1';
        $block = $showPreview ? MemberService::liveMemberBlock($profile, true) : [];
        $validationErrors = MemberService::validateProfileForSubmission($profile);
        $presentations = $profile->getPresentations()->all();
        $returnUrl = null;

        if (!$embed && (string)Yii::$app->request->get('from', '') === 'nos-membres') {
            $returnPage = Page::findOne((int)Yii::$app->request->get('returnPage', 0));
            if ($returnPage !== null) {
                $returnUrl = Url::to(['/vitrine/admin/edit', 'id' => (int)$returnPage->id]);
            }
        }

        $seriesList = $profile->getSeries()->with('photos')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all();

        if ($embed) {
            $activeTab = (string)Yii::$app->request->get('tab', 'profil');
            if (!in_array($activeTab, ['profil', 'series', 'apparence', 'historique'], true)) {
                $activeTab = 'profil';
            }

            return $this->renderMemberEmbed('member_workbench', [
                'profile' => $profile,
                'block' => $block,
                'showPreview' => $showPreview,
                'validationErrors' => $validationErrors,
                'presentations' => $presentations,
                'seriesList' => $seriesList,
                'memberChanges' => PageChangeService::memberChangeSummary($profile),
                'membersIndex' => MemberService::publishedMemberDirectory(),
                'activeTab' => $activeTab,
                'maxSeries' => MemberService::maxSeries(),
            ]);
        }

        return $this->renderMemberEmbed('member', [
            'profile' => $profile,
            'block' => $block,
            'showPreview' => $showPreview,
            'validationErrors' => $validationErrors,
            'presentations' => $presentations,
            'seriesList' => $seriesList,
            'memberChanges' => PageChangeService::memberChangeSummary($profile),
            'returnUrl' => $returnUrl,
        ]);
    }

    public function actionMemberPresentation($id, $presentation)
    {
        $profile = $this->findMemberProfile((int)$id);
        $version = $this->findMemberPresentation($profile, (int)$presentation);
        $latestId = (int)$profile->getPresentations()->select('id')->orderBy(['id' => SORT_DESC])->scalar();

        return $this->renderMemberEmbed('member_presentation', [
            'profile' => $profile,
            'presentation' => $version,
            'block' => MemberService::presentationToBlock($version, true),
            'summary' => MemberService::presentationSummary($version),
            'isCurrent' => (int)$version->id === $latestId,
            'memberUrl' => Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $this->embedParams())),
            'membersIndex' => MemberService::publishedMemberDirectory(),
        ]);
    }

    public function actionRestoreMemberPresentation($id, $presentation)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);
        $version = $this->findMemberPresentation($profile, (int)$presentation);
        $errors = MemberService::restorePresentation($profile, $version);

        if (!empty($errors)) {
            $this->view->error('Restauration incomplète : ' . implode(' ', $errors));
        } else {
            $this->view->success('Version du ' . Yii::$app->formatter->asDatetime($version->created_at, 'short') . ' restaurée dans le brouillon. Republiez la présentation pour l’appliquer sur la vitrine.');
        }

        return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$profile->id], $this->embedParams(), $this->embedTabParams('historique'))));
    }

    private function findMemberPresentation(MemberProfile $profile, int $presentationId): MemberPresentation
    {
        $version = MemberPresentation::find()
            ->where(['id' => $presentationId, 'profile_id' => (int)$profile->id])
            ->one();

        if ($version === null) {
            throw new NotFoundHttpException('Version introuvable.');
        }

        return $version;
    }

    public function actionMemberSaveProfile($id)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);

        $errors = MemberService::updateProfile($profile, [
            'first_name' => (string)Yii::$app->request->post('first_name', ''),
            'last_name' => (string)Yii::$app->request->post('last_name', ''),
            'bio' => (string)Yii::$app->request->post('bio', ''),
            'extra_links' => (array)Yii::$app->request->post('extra_links', []),
            'portrait' => UploadedFile::getInstanceByName('portrait'),
            'remove_portrait' => (int)Yii::$app->request->post('remove_portrait', 0) === 1,
        ]);

        if (!empty($errors)) {
            $this->view->error($errors[0]);
        } else {
            $this->view->success('Profil membre enregistré.');
        }

        return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('profil'))));
    }

    public function actionMemberAppearance($id)
    {
        $profile = $this->findMemberProfile((int)$id);
        $errors = [];
        $embed = $this->isEmbedRequest();

        if (Yii::$app->request->isPost) {
            $errors = MemberService::updateAppearance($profile, [
                'background_color' => (string)Yii::$app->request->post('background_color', ''),
                'veil_enabled' => (int)Yii::$app->request->post('veil_enabled', 0) === 1,
                'vellum_duration_ms' => (string)Yii::$app->request->post('vellum_duration_ms', MemberService::DEFAULT_VELLUM_DURATION_MS),
            ]);

            if (empty($errors)) {
                $this->view->success('Apparence enregistrée.');

                if ($embed) {
                    return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('apparence'))));
                }

                return $this->redirect(Url::to(array_merge(['/vitrine/admin/member-appearance', 'id' => $profile->id], $this->embedParams())));
            }
        }

        if ($embed) {
            if (!empty($errors)) {
                $this->view->error($errors[0]);
            }

            return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('apparence'))));
        }

        return $this->renderMemberEmbed('member_appearance', [
            'profile' => $profile,
            'errors' => $errors,
            'cancelUrl' => Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams())),
            'actionUrl' => Url::to(array_merge(['/vitrine/admin/member-appearance', 'id' => $profile->id], $this->embedParams())),
        ]);
    }

    public function actionMemberSeries($id, $series = null)
    {
        $profile = $this->findMemberProfile((int)$id);

        $isNew = $series === null;

        if ($isNew) {
            if ($profile->getSeries()->count() >= MemberService::maxSeries()) {
                $this->view->error('Ce membre a atteint le nombre maximum de séries.');

                return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('series'))));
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

                return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('series'))));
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

        return $this->renderMemberEmbed('member_series', [
            'profile' => $profile,
            'series' => $seriesModel,
            'seriesList' => $profile->getSeries()->with('photos')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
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

        return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams(), $this->embedTabParams('series'))));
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

        return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams())));
    }

    public function actionRejectMember($id)
    {
        $this->forcePostRequest();
        $profile = $this->findMemberProfile((int)$id);
        $reason = (string)Yii::$app->request->post('reason', '');
        MemberService::reject($profile, $reason);
        $this->view->success('Présentation refusée.');

        if ($this->isEmbedRequest()) {
            return $this->redirect(Url::to(array_merge(['/vitrine/admin/member', 'id' => $profile->id], $this->embedParams())));
        }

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

}
