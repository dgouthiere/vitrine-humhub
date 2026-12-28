<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\PostTagService;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\models\PostPresentation;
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

        $presentation = PostPresentation::find()->where(['slug' => $slug])->one();

        if ($presentation === null) {
            throw new NotFoundHttpException('Article introuvable.');
        }

        $post = Post::findOne((int)$presentation->post_id);

        if ($post === null) {
            throw new NotFoundHttpException('Article introuvable.');
        }

        $preview = (bool)Yii::$app->request->get('preview', false) && VitrineAccess::canManage();

        if (!$preview && (!PostTagService::isTagged((int)$post->id) || !PostTagService::isEligible($post))) {
            throw new NotFoundHttpException('Article non publié.');
        }

        $data = BlogService::presentArticle($post, true, $presentation);
        $adjacent = BlogService::adjacentArticles($post);
        $related = BlogService::relatedArticles($post, 3);
        $blogPage = BlogService::blogPage();
        $backUrl = $blogPage !== null
            ? $blogPage->getPublicUrl()
            : Url::to(['/vitrine']);

        $this->view->title = (string)$data['title'];
        $this->view->params['vitrineCurrentSlug'] = $blogPage !== null ? (string)$blogPage->slug : '';
        $this->view->params['vitrineMetaDescription'] = $data['excerpt'] !== ''
            ? $data['excerpt']
            : mb_substr((string)$data['body'], 0, 200);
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
