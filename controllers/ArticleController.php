<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\models\Article;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/**
 * Public article page of the journal: /vitrine/journal/<slug>
 */
class ArticleController extends Controller
{
    public $access = ControllerAccess::class;

    public $layout = '@vitrine/views/layouts/public';

    public function actionView($slug = null)
    {
        $slug = strtolower(trim((string)$slug));

        if ($slug === '') {
            throw new NotFoundHttpException('Article introuvable.');
        }

        $article = Article::find()->where(['slug' => $slug])->one();

        if ($article === null) {
            throw new NotFoundHttpException('Article introuvable.');
        }

        $preview = (bool)Yii::$app->request->get('preview', false) && VitrineAccess::canManage();

        if (!$preview && !$article->isPublished()) {
            throw new NotFoundHttpException('Article non publié.');
        }

        $data = BlogService::presentArticle($article, true);
        $adjacent = BlogService::adjacentArticles($article);
        $related = BlogService::relatedArticles($article, 3);
        $blogPage = BlogService::blogPage();
        $backUrl = $blogPage !== null
            ? $blogPage->getPublicUrl()
            : Url::to(['/vitrine']);

        $this->view->title = (string)$article->title;
        $this->view->params['vitrineCurrentSlug'] = $blogPage !== null ? (string)$blogPage->slug : '';
        $this->view->params['vitrineMetaDescription'] = $data['excerpt'] !== ''
            ? $data['excerpt']
            : $article->getExcerptText(200);
        $this->view->params['vitrinePreview'] = $preview;
        $this->view->params['vitrinePreviewMessage'] = 'Aperçu de l’article — il n’est pas encore publié sur le site public.';

        return $this->render('@vitrine/views/article/view', [
            'article' => $data,
            'previous' => $adjacent['previous'],
            'next' => $adjacent['next'],
            'related' => $related,
            'backUrl' => $backUrl,
            'blogPageTitle' => $blogPage !== null ? $blogPage->getMenuLabel() : 'Accueil',
        ]);
    }
}
