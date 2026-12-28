<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\PostTag;
use Yii;

/**
 * Admin-controlled "Article Vitrine" tag for HumHub feed posts.
 *
 * The Journal is live: tagging a published public post makes it immediately
 * visible on the showcase, removing the tag hides it immediately.
 */
class PostTagService
{
    public const PUBLISH_CONFIRM = 'Publier cet article sur la Vitrine ? Il sera visible immédiatement sur le site public.';
    public const REMOVE_CONFIRM = 'Retirer cet article de la Vitrine ? Il disparaîtra immédiatement du Journal public.';

    public static function isTagged(int $postId): bool
    {
        if ($postId <= 0) {
            return false;
        }

        return PostTag::find()
            ->where(['post_id' => $postId, 'is_vitrine' => 1])
            ->exists();
    }

    /**
     * A post may be shown publicly only when it is a published content with
     * public visibility. The space itself may be any space (admin decision).
     */
    public static function isEligible(Post $post): bool
    {
        $content = $post->content;
        if ($content === null) {
            return false;
        }
        if ((int)$content->state !== Content::STATE_PUBLISHED) {
            return false;
        }
        if ((int)$content->visibility !== Content::VISIBILITY_PUBLIC) {
            return false;
        }

        return trim((string)$post->message) !== '' || trim((string)$post->title) !== '';
    }

    public static function eligibilityError(Post $post): string
    {
        $content = $post->content;
        if ($content === null) {
            return 'Contenu du post introuvable.';
        }
        if ((int)$content->state !== Content::STATE_PUBLISHED) {
            return 'Ce post n’est pas publié : publiez-le dans le fil avant de le proposer sur la Vitrine.';
        }
        if ((int)$content->visibility !== Content::VISIBILITY_PUBLIC) {
            return 'Ce post n’a pas une visibilité publique : passez-le en visibilité publique pour l’afficher sur la Vitrine.';
        }

        return 'Ce post est vide.';
    }

    /**
     * @param string[] $errors
     */
    public static function setTagged(Post $post, bool $tagged, ?int $userId = null, array &$errors = []): bool
    {
        $postId = (int)$post->id;
        if ($postId <= 0) {
            $errors[] = 'Post introuvable.';

            return false;
        }
        if ($tagged && !self::isEligible($post)) {
            $errors[] = self::eligibilityError($post);

            return false;
        }

        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $now = date('Y-m-d H:i:s');
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $tag = PostTag::findOne(['post_id' => $postId]);
            if ($tag === null) {
                $tag = new PostTag(['post_id' => $postId]);
            }

            if ($tagged) {
                if ((int)$tag->is_vitrine !== 1) {
                    $tag->tagged_at = $now;
                }
                $tag->is_vitrine = 1;
                $tag->tagged_by = $userId;
            } else {
                $tag->is_vitrine = 0;
                $tag->tagged_at = null;
                $tag->tagged_by = null;
            }
            $tag->save(false);

            if ($tagged) {
                $presentation = PostPresentation::findOne(['post_id' => $postId]);
                if ($presentation === null) {
                    $files = BlogService::postImages($post);
                    $presentation = new PostPresentation([
                        'post_id' => $postId,
                        'cover_file_id' => !empty($files) ? (int)$files[0]->id : null,
                        'presentation' => PostPresentation::DEFAULT_PRESENTATION,
                        'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                        'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                        'featured_image_width' => PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH,
                        'show_other_images' => 1,
                        'slug' => PostPresentation::uniqueSlug(BlogService::articleTitle($post), $postId),
                    ]);
                    $presentation->setPresentationOptionsArray([]);
                    $presentation->save(false);
                }
            }

            $transaction->commit();
            BlogService::flushEntriesCache();

            return true;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, 'vitrine');
            $errors[] = 'Impossible d’enregistrer le tag Vitrine.';

            return false;
        }
    }
}
