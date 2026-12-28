<?php

use humhub\components\Migration;
use humhub\helpers\Html;
use humhub\libs\UUID;
use humhub\modules\content\models\Content;
use humhub\modules\file\models\File;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\PostTag;
use yii\db\Query;

class m261228_010000_vitrine_migrate_articles_to_posts extends Migration
{
    public function up()
    {
        if ($this->db->getTableSchema('vitrine_article', true) === null) {
            return;
        }

        $adminId = (int)(new Query())
            ->select('id')
            ->from('{{%user}}')
            ->where(['username' => 'admin'])
            ->scalar($this->db);
        if ($adminId <= 0) {
            $adminId = (int)(new Query())->select('MIN(id)')->from('{{%user}}')->scalar($this->db);
        }

        $spaceId = (int)(new Query())
            ->select('id')
            ->from('{{%space}}')
            ->where(['like', 'name', 'Activités'])
            ->orderBy(['id' => SORT_ASC])
            ->scalar($this->db);
        if ($spaceId <= 0) {
            $spaceId = (int)(new Query())->select('MIN(id)')->from('{{%space}}')->scalar($this->db);
        }
        $space = $spaceId > 0 ? Space::findOne($spaceId) : null;
        if ($space === null) {
            return;
        }

        $articles = (new Query())
            ->from('vitrine_article')
            ->orderBy(['id' => SORT_ASC])
            ->all($this->db);

        foreach ($articles as $article) {
            $transaction = $this->db->beginTransaction();
            try {
                $this->migrateArticle($article, $space, $adminId);
                $transaction->commit();
            } catch (\Throwable $e) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                throw $e;
            }
        }
    }

    private function migrateArticle(array $article, Space $space, int $adminId): void
    {
        $articleId = (int)$article['id'];
        $slug = trim((string)$article['slug']);
        if ($slug === '') {
            $slug = PostPresentation::uniqueSlug((string)$article['title'], $articleId);
        }
        if (PostPresentation::find()->where(['slug' => $slug])->exists()) {
            return;
        }

        $isPublished = (string)$article['status'] === 'published';
        $title = trim((string)$article['title']);
        if ($title === '') {
            $title = 'Article #' . $articleId;
        }

        $createdAt = (string)($article['published_at'] ?: ($article['created_at'] ?: date('Y-m-d H:i:s')));
        $updatedAt = (string)($article['updated_at'] ?: $createdAt);
        $html = $this->bodyToRichText((string)$article['body'], (string)$article['excerpt'], $title);
        if (trim($html) === '') {
            $html = $title;
        }

        $state = $isPublished ? Content::STATE_PUBLISHED : Content::STATE_DRAFT;
        $visibility = $isPublished ? Content::VISIBILITY_PUBLIC : Content::VISIBILITY_PRIVATE;

        $post = new Post($space);
        $post->title = $title;
        $post->message = $html;
        $post->created_by = $adminId;
        $post->updated_by = $adminId;
        $post->updated_at = $updatedAt;
        $post->content->created_by = $adminId;
        $post->content->updated_by = $adminId;
        $post->content->state = $state;
        $post->content->visibility = $visibility;
        $post->save(false);

            $postId = (int)$post->id;
            $contentId = (int)$post->content->id;
            $state = $isPublished ? Content::STATE_PUBLISHED : Content::STATE_DRAFT;
            $visibility = $isPublished ? Content::VISIBILITY_PUBLIC : Content::VISIBILITY_PRIVATE;

            Post::updateAll([
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
                'created_by' => $adminId,
                'updated_by' => $adminId,
            ], ['id' => $postId]);
            Content::updateAll([
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'state' => $state,
                'visibility' => $visibility,
                'stream_sort_date' => $isPublished ? $createdAt : null,
            ], ['id' => $contentId]);

            // Copy old gallery images as new files attached to the post.
            $imageIds = array_map('intval', (new Query())
                ->select('image_id')
                ->from('vitrine_article_image')
                ->where(['article_id' => $articleId])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->column($this->db));
            $coverImageId = (int)($article['cover_image_id'] ?? 0);
            if ($coverImageId > 0 && !in_array($coverImageId, $imageIds, true)) {
                array_unshift($imageIds, $coverImageId);
            }

            $coverFileId = null;
            $sortOrder = 0;
            foreach ($imageIds as $imageId) {
                $galleryImage = GalleryImage::findOne((int)$imageId);
                if ($galleryImage === null || (int)$galleryImage->file_id <= 0) {
                    continue;
                }
                $oldFile = File::findOne((int)$galleryImage->file_id);
                if ($oldFile === null) {
                    continue;
                }
                try {
                    $content = $oldFile->getStore()->getContent();
                } catch (\Throwable $e) {
                    Yii::error($e, 'vitrine');
                    continue;
                }
                $newFile = new File([
                    'guid' => UUID::v4(),
                    'object_model' => Post::class,
                    'object_id' => (string)$postId,
                    'content_id' => $contentId,
                    'file_name' => $oldFile->file_name,
                    'title' => $oldFile->title,
                    'mime_type' => $oldFile->mime_type,
                    'size' => $oldFile->size,
                    'created_at' => $createdAt,
                    'created_by' => $adminId,
                    'updated_at' => $updatedAt,
                    'updated_by' => $adminId,
                    'show_in_stream' => 1,
                    'sort_order' => $sortOrder,
                ]);
                $newFile->save(false);
                $newFile->setStoredFileContent($content, true);
                if ($coverFileId === null && ($imageId === $coverImageId || $coverImageId <= 0)) {
                    $coverFileId = (int)$newFile->id;
                }
                $sortOrder++;
            }

            $presentation = new PostPresentation([
                'post_id' => $postId,
                'cover_file_id' => $coverFileId,
                'presentation' => PostPresentation::normalizePresentation((string)($article['presentation'] ?? '')),
                'text_side' => GalleryPresentation::normalizeTextSide($article['text_side'] ?? null),
                'text_width' => GalleryPresentation::normalizeTextWidth($article['text_width'] ?? null),
                'category' => in_array((string)$article['category'], array_keys(PostPresentation::CATEGORIES), true)
                    ? (string)$article['category']
                    : null,
                'featured_image_width' => PostPresentation::normalizeFeaturedImageWidth($article['featured_image_width'] ?? null),
                'slug' => $slug,
            ]);
            $decodedOptions = json_decode((string)($article['presentation_options'] ?? ''), true);
            $presentation->setPresentationOptionsArray(is_array($decodedOptions) ? $decodedOptions : []);
            $presentation->save(false);

            if ($isPublished) {
                $tag = new PostTag([
                    'post_id' => $postId,
                    'is_vitrine' => 1,
                    'tagged_at' => $createdAt,
                    'tagged_by' => $adminId,
                ]);
                $tag->save(false);
            }

            // Close legacy article media usages (archive, never reused).
            MediaUsage::updateAll([
                'state' => MediaUsage::STATE_WITHDRAWN,
                'withdrawn_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], [
                'target_type' => MediaUsage::TARGET_ARTICLE,
                'target_id' => $articleId,
                'state' => MediaUsage::STATE_PUBLISHED,
            ]);
    }

    public function down()
    {
        // Data migration is one-way; posts created from legacy articles remain.
    }

    private function bodyToRichText(string $body, string $excerpt = '', string $title = ''): string
    {
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));
        if ($body === '') {
            $body = trim($excerpt);
        }
        if ($body === '') {
            $body = trim($title);
        }

        return $body;
    }
}
