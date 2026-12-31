<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\post\models\Post;
use Yii;
use yii\helpers\Url;

/**
 * Renders the admin "Article Vitrine" indicator on a feed post entry.
 */
class PostTagRenderer
{
    public static function render(Post $post): string
    {
        if (!VitrineAccess::canManage() || !PostTagService::isTagged((int)$post->id)) {
            return '';
        }

        $blogContainer = BlogService::blogContainer();

        return Yii::$app->view->renderFile(Yii::getAlias('@vitrine/views/post/_post_tag_field.php'), [
            'post' => $post,
            'settingsUrl' => $blogContainer !== null && $blogContainer->page !== null
                ? Url::to(['/vitrine/admin/edit', 'id' => (int)$blogContainer->page_id])
                : '',
        ]);
    }

    public static function renderEditField(Post $post): string
    {
        if (!VitrineAccess::canManage() || (int)$post->id <= 0) {
            return '';
        }

        $postId = (int)$post->id;
        $tagged = PostTagService::isTagged($postId);
        $eligible = PostTagService::isEligible($post);
        $enabled = $tagged || $eligible;
        $blogContainer = $tagged ? BlogService::blogContainer() : null;

        return Yii::$app->view->renderFile(Yii::getAlias('@vitrine/views/post/_post_tag_edit_field.php'), [
            'post' => $post,
            'tagged' => $tagged,
            'enabled' => $enabled,
            'error' => (!$tagged && !$eligible) ? PostTagService::eligibilityError($post) : '',
            'publishConfirm' => PostTagService::PUBLISH_CONFIRM,
            'removeConfirm' => PostTagService::REMOVE_CONFIRM,
            'tagUrl' => Url::to(['/vitrine/admin/post-tag']),
            'settingsUrl' => $blogContainer !== null && $blogContainer->page !== null
                ? Url::to(['/vitrine/admin/edit', 'id' => (int)$blogContainer->page_id])
                : '',
        ]);
    }
}
