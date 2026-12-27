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
 * Public entry point of the showcase: /vitrine
 */
class SiteController extends Controller
{
    /**
     * Allow visitors regardless of HumHub's guest mode setting.
     */
    public $access = ControllerAccess::class;

    public $layout = '@vitrine/views/layouts/public';

    public function actionIndex()
    {
        $preview = (bool)Yii::$app->request->get('preview', false) && VitrineAccess::canManage();
        $page = Page::findPublishedHome();

        if ($page === null && $preview) {
            $page = Page::find()
                ->where(['is_home' => 1])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->one();
        }

        if ($page === null) {
            $this->view->title = 'Vitrine';
            $this->view->params['vitrineCurrentSlug'] = '';
            $this->view->params['vitrineMetaDescription'] = '';

            return $this->render('@vitrine/views/site/empty');
        }

        $version = $page->publishedVersion;

        if (!$preview && $version === null) {
            throw new NotFoundHttpException('Page non publiée.');
        }

        $data = $preview
            ? PageBuilder::presentDraft($page)
            : PageBuilder::presentSnapshot($version);

        $this->view->title = (string)$page->title;
        $this->view->params['vitrineCurrentSlug'] = (string)$page->slug;
        $this->view->params['vitrineMetaDescription'] = (string)$page->meta_description;
        $this->view->params['vitrinePreview'] = $preview;

        return $this->render('@vitrine/views/page/index', [
            'containers' => $data['containers'],
            'pageData' => $data,
        ]);
    }
}
