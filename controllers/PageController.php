<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\vitrine\components\PageBuilder;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\models\Page;
use Yii;
use yii\web\NotFoundHttpException;

/**
 * Public page of the showcase: /vitrine/page?slug=...
 */
class PageController extends Controller
{
    public $access = ControllerAccess::class;

    public $layout = '@vitrine/views/layouts/public';

    public function actionIndex($slug = null)
    {
        $slug = strtolower(trim((string)$slug));

        if ($slug === '') {
            throw new NotFoundHttpException('Page introuvable.');
        }

        $page = Page::find()->where(['slug' => $slug])->one();

        if ($page === null) {
            throw new NotFoundHttpException('Page introuvable.');
        }

        $preview = (bool)Yii::$app->request->get('preview', false) && VitrineAccess::canManage();
        $builderFrame = $preview && (string)Yii::$app->request->get('builder', '') === '1';

        if (!$preview && !$page->isPublished()) {
            throw new NotFoundHttpException('Page non publiée.');
        }

        $data = $preview
            ? PageBuilder::presentDraft($page)
            : PageBuilder::presentSnapshot($page->publishedVersion);

        $this->view->title = (string)$page->title;
        $this->view->params['vitrineCurrentSlug'] = (string)$page->slug;
        $this->view->params['vitrineMetaDescription'] = (string)$page->meta_description;
        $this->view->params['vitrinePreview'] = $preview;
        $this->view->params['vitrineBuilder'] = $builderFrame;

        return $this->render('@vitrine/views/page/index', [
            'containers' => $data['containers'],
            'pageData' => $data,
        ]);
    }
}
