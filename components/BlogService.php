<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\vitrine\models\Article;
use humhub\modules\vitrine\models\ArticleImage;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\Page;
use Yii;
use yii\db\Expression;
use yii\helpers\Url;

/**
 * Reads, presents and saves the light editorial blog of the Vitrine.
 */
class BlogService
{
    private static ?Page $blogPageCache = null;
    private static bool $blogPageResolved = false;

    /**
     * Presentation array of an article for listings (full = false) or the
     * dedicated article page (full = true).
     */
    public static function presentArticle(Article $article, bool $full = false, ?array $coverOverride = null, bool $coverResolved = false): array
    {
        $articleId = (int)$article->id;
        $isPublished = $article->status === Article::STATUS_PUBLISHED;
        $cover = null;
        $coverId = (int)$article->cover_image_id;
        if ($coverId > 0) {
            if ($coverResolved) {
                $cover = $coverOverride;
            } else {
                $coverImages = GalleryPhotoService::imagesByIds(
                    [$coverId],
                    true,
                    MediaUsage::TARGET_ARTICLE,
                    $articleId,
                    $isPublished,
                );
                $cover = $coverImages[0] ?? null;
            }
        }

        $gallery = [];
        if ($full) {
            $coverId = (int)$article->cover_image_id;
            $imageIds = array_map(
                'intval',
                $article->getImages()->select('image_id')->column()
            );
            if ($coverId > 0) {
                $imageIds = array_values(array_filter(
                    $imageIds,
                    static fn (int $imageId): bool => $imageId !== $coverId
                ));
            }
            if ($cover !== null) {
                $gallery[] = $cover;
            }
            if (!empty($imageIds)) {
                foreach (GalleryPhotoService::imagesByIds(
                    $imageIds,
                    true,
                    MediaUsage::TARGET_ARTICLE,
                    $articleId,
                    $isPublished,
                ) as $image) {
                    $gallery[] = $image;
                }
            }
        }

        $publishedAt = trim((string)$article->published_at);
        $dateLabel = '';
        $dateIso = '';
        if ($publishedAt !== '') {
            $timestamp = strtotime($publishedAt);
            if ($timestamp !== false) {
                $dateLabel = (string)Yii::$app->formatter->asDate($timestamp, 'long');
                $dateIso = date('Y-m-d', $timestamp);
            }
        }

        $data = [
            'id' => (int)$article->id,
            'title' => (string)$article->title,
            'slug' => (string)$article->slug,
            'url' => Url::to(['/vitrine/article/view', 'slug' => $article->slug]),
            'category_key' => (string)($article->category ?? ''),
            'category_label' => $article->getCategoryLabel(),
            'excerpt' => $article->getExcerptText(240),
            'published_at' => $publishedAt,
            'date_label' => $dateLabel,
            'date_iso' => $dateIso,
            'cover' => $cover,
            'presentation' => Article::normalizePresentation($article->presentation ?? Article::DEFAULT_PRESENTATION),
            'presentation_options' => GalleryPresentation::decodePresentationOptions($article->presentation_options ?? null),
            'text_side' => GalleryPresentation::normalizeTextSide($article->text_side ?? null),
            'text_width' => GalleryPresentation::normalizeTextWidth($article->text_width ?? null),
            'featured_image_width' => Article::normalizeFeaturedImageWidth($article->featured_image_width),
            'show_excerpt' => !empty($article->show_excerpt) ? 1 : 0,
        ];

        if ($full) {
            $listingExcerpt = (string)$data['excerpt'];
            $fullExcerpt = trim((string)$article->excerpt);
            if ($fullExcerpt !== '') {
                $data['excerpt'] = $fullExcerpt;
            }
            $data['detail_excerpt'] = !empty($article->show_excerpt)
                ? ($fullExcerpt !== '' ? $fullExcerpt : $listingExcerpt)
                : '';
            $data['body'] = (string)$article->body;
            $data['gallery'] = $gallery;
        }

        return $data;
    }

    /**
     * Resolve the current request (category filter + pagination) and build the
     * data of a Journal container. Articles are always read live so publishing
     * a new article does not require republishing the page.
     */
    public static function resolveContainer(array $content): array
    {
        $request = Yii::$app->request;
        $activeCategory = strtolower(trim((string)$request->get('categorie', '')));
        if ($activeCategory !== '' && !array_key_exists($activeCategory, Article::CATEGORIES)) {
            $activeCategory = '';
        }

        $perPage = max(1, min(24, (int)($content['limit'] ?? 9)));
        $page = max(1, (int)$request->get('page', 1));

        $baseQuery = Article::find()
            ->where(['status' => Article::STATUS_PUBLISHED]);
        if ($activeCategory !== '') {
            $baseQuery->andWhere(['category' => $activeCategory]);
        }

        $total = (int)(clone $baseQuery)->count();
        $pages = max(1, (int)ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }

        $rows = (clone $baseQuery)
            ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC])
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->all();

        $coverIds = array_values(array_unique(array_filter(array_map(
            static fn(Article $article): int => (int)$article->cover_image_id,
            $rows
        ))));
        $coverMap = [];
        if (!empty($coverIds)) {
            foreach (GalleryPhotoService::imagesByIds(
                $coverIds,
                true,
                MediaUsage::TARGET_ARTICLE,
                null,
                true,
            ) as $image) {
                $coverMap[(int)($image['id'] ?? 0)] = $image;
            }
        }

        $articles = [];
        foreach ($rows as $row) {
            $coverId = (int)$row->cover_image_id;
            $articles[] = self::presentArticle($row, false, $coverMap[$coverId] ?? null, true);
        }

        $featured = null;
        if ($page === 1 && !empty($articles)) {
            $featured = array_shift($articles);
        }

        // Category counters over all published articles.
        $countRows = Article::find()
            ->select(['category', 'cnt' => new Expression('COUNT(*)')])
            ->where(['status' => Article::STATUS_PUBLISHED])
            ->groupBy('category')
            ->asArray()
            ->all();
        $counts = [];
        $allCount = 0;
        foreach ($countRows as $row) {
            $count = (int)($row['cnt'] ?? 0);
            $key = (string)($row['category'] ?? '');
            $allCount += $count;
            if ($key !== '' && array_key_exists($key, Article::CATEGORIES)) {
                $counts[$key] = $count;
            }
        }

        $categories = [
            [
                'key' => '',
                'label' => 'Tous',
                'count' => $allCount,
                'active' => $activeCategory === '',
            ],
        ];
        foreach (Article::CATEGORIES as $key => $label) {
            $count = $counts[$key] ?? 0;
            if ($count <= 0 && $key !== $activeCategory) {
                continue;
            }
            $categories[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'active' => $activeCategory === $key,
            ];
        }

        return [
            'featured' => $featured,
            'articles' => $articles,
            'categories' => $categories,
            'active_category' => $activeCategory,
            'active_category_label' => $activeCategory !== '' ? (Article::CATEGORIES[$activeCategory] ?? '') : '',
            'all_count' => $allCount,
            'pagination' => [
                'page' => $page,
                'pages' => $pages,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * Previous (older) and next (newer) published articles.
     *
     * @return array{previous: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function adjacentArticles(Article $article): array
    {
        $id = (int)$article->id;
        $publishedAt = (string)$article->published_at;

        $previousQuery = Article::find()
            ->where(['status' => Article::STATUS_PUBLISHED])
            ->andWhere(['<>', 'id', $id]);
        $nextQuery = Article::find()
            ->where(['status' => Article::STATUS_PUBLISHED])
            ->andWhere(['<>', 'id', $id]);

        if ($publishedAt !== '') {
            $previousQuery->andWhere([
                'or',
                ['<', 'published_at', $publishedAt],
                ['and', ['published_at' => $publishedAt], ['<', 'id', $id]],
            ])->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC]);
            $nextQuery->andWhere([
                'or',
                ['>', 'published_at', $publishedAt],
                ['and', ['published_at' => $publishedAt], ['>', 'id', $id]],
            ])->orderBy(['published_at' => SORT_ASC, 'id' => SORT_ASC]);
        } else {
            $previousQuery->andWhere(['<', 'id', $id])->orderBy(['id' => SORT_DESC]);
            $nextQuery->andWhere(['>', 'id', $id])->orderBy(['id' => SORT_ASC]);
        }

        $previous = $previousQuery->limit(1)->one();
        $next = $nextQuery->limit(1)->one();

        return [
            'previous' => $previous !== null ? self::presentArticle($previous, false) : null,
            'next' => $next !== null ? self::presentArticle($next, false) : null,
        ];
    }

    /**
     * Related published articles: same category first, then recent others.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function relatedArticles(Article $article, int $limit = 3): array
    {
        $limit = max(0, min(6, $limit));
        if ($limit === 0) {
            return [];
        }

        $results = [];
        $ids = [(int)$article->id];
        $category = (string)($article->category ?? '');

        if ($category !== '') {
            $same = Article::find()
                ->where(['status' => Article::STATUS_PUBLISHED, 'category' => $category])
                ->andWhere(['not in', 'id', $ids])
                ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC])
                ->limit($limit)
                ->all();
            foreach ($same as $row) {
                $results[] = self::presentArticle($row, false);
                $ids[] = (int)$row->id;
            }
        }

        if (count($results) < $limit) {
            $others = Article::find()
                ->where(['status' => Article::STATUS_PUBLISHED])
                ->andWhere(['not in', 'id', $ids])
                ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC])
                ->limit($limit - count($results))
                ->all();
            foreach ($others as $row) {
                $results[] = self::presentArticle($row, false);
                $ids[] = (int)$row->id;
            }
        }

        return $results;
    }

    /**
     * The page hosting the Journal container (for navigation and back links).
     */
    public static function blogPage(): ?Page
    {
        if (self::$blogPageResolved) {
            return self::$blogPageCache;
        }
        self::$blogPageResolved = true;

        $pages = Page::find()
            ->where(['>', 'published_version_id', 0])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        foreach ($pages as $page) {
            foreach ($page->getContainers()->all() as $container) {
                if ($container->type === Container::TYPE_BLOG) {
                    self::$blogPageCache = $page;

                    return $page;
                }
            }
        }

        foreach (Page::find()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all() as $page) {
            foreach ($page->getContainers()->all() as $container) {
                if ($container->type === Container::TYPE_BLOG) {
                    self::$blogPageCache = $page;

                    return $page;
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     * @return string[] Validation errors
     */
    public static function saveArticle(Article $article, array $data): array
    {
        $status = (string)($data['status'] ?? Article::STATUS_DRAFT);
        if (!array_key_exists($status, Article::statusOptions())) {
            $status = Article::STATUS_DRAFT;
        }

        $category = trim((string)($data['category'] ?? ''));
        if ($category !== '' && !array_key_exists($category, Article::CATEGORIES)) {
            $category = '';
        }

        $coverId = (int)($data['cover_image_id'] ?? 0);
        if ($coverId > 0 && GalleryImage::findOne($coverId) === null) {
            $coverId = 0;
        }

        $imageIds = GalleryPhotoService::sanitizeIds($data['image_ids'] ?? []);
        if (!empty($imageIds)) {
            $existingIds = array_flip(array_map('intval', GalleryImage::find()
                ->select('id')
                ->where(['id' => $imageIds, 'is_vitrine' => 1])
                ->column()));
            $imageIds = array_values(array_filter(
                $imageIds,
                static fn (int $imageId): bool => isset($existingIds[$imageId])
            ));
        }
        if ($coverId > 0 && !in_array($coverId, $imageIds, true)) {
            $coverId = 0;
        }

        $articleId = (int)$article->id;
        $fileIds = MediaUsageService::imageFileIds($imageIds);
        $availabilityErrors = MediaUsageService::validateAvailability(
            $fileIds,
            MediaUsage::TARGET_ARTICLE,
            $articleId,
        );
        if (!empty($availabilityErrors)) {
            return $availabilityErrors;
        }

        $publishedDate = trim((string)($data['published_date'] ?? ''));
        $publishedAt = null;
        if ($publishedDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedDate)) {
            $publishedAt = $publishedDate . ' 12:00:00';
        }

        $article->title = trim((string)($data['title'] ?? ''));
        $article->slug = strtolower(trim((string)($data['slug'] ?? '')));
        $article->category = $category === '' ? null : $category;
        $article->excerpt = trim((string)($data['excerpt'] ?? ''));
        $article->body = trim((string)($data['body'] ?? ''));
        $article->cover_image_id = $coverId > 0 ? $coverId : null;
        $article->presentation = Article::normalizePresentation($data['presentation'] ?? Article::DEFAULT_PRESENTATION);
        $article->presentation_options = GalleryPresentation::encodePresentationOptions($data['presentation_options'] ?? []);
        $article->text_side = GalleryPresentation::normalizeTextSide($data['text_side'] ?? null);
        $article->text_width = GalleryPresentation::normalizeTextWidth($data['text_width'] ?? null);
        $article->featured_image_width = Article::normalizeFeaturedImageWidth(
            $data['featured_image_width'] ?? Article::DEFAULT_FEATURED_IMAGE_WIDTH
        );
        $article->show_excerpt = !empty($data['show_excerpt']) ? 1 : 0;
        $article->status = $status;
        $article->published_at = $publishedAt;

        if (!$article->validate()) {
            return array_values($article->getFirstErrors());
        }

        $wasPublished = !$article->isNewRecord
            && (string)$article->getOldAttribute('status') === Article::STATUS_PUBLISHED;

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $article->save(false);
            $articleId = (int)$article->id;

            ArticleImage::deleteAll(['article_id' => $articleId]);
            foreach ($imageIds as $index => $imageId) {
                $link = new ArticleImage([
                    'article_id' => $articleId,
                    'image_id' => (int)$imageId,
                    'sort_order' => (int)$index,
                ]);
                $link->save(false);
            }

            $fileIds = MediaUsageService::imageFileIds($imageIds);
            $origins = [];
            foreach ($fileIds as $fileId) {
                $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
            $userId = (int)Yii::$app->user->id;
            $usageErrors = [];

            if ($status === Article::STATUS_PUBLISHED) {
                MediaUsageService::publishTarget(
                    MediaUsage::TARGET_ARTICLE,
                    $articleId,
                    $fileIds,
                    $origins,
                    MediaUsageService::targetLabel(MediaUsage::TARGET_ARTICLE, $articleId),
                    $userId,
                    $usageErrors,
                );
            } else {
                if ($wasPublished) {
                    MediaUsageService::withdrawTarget(MediaUsage::TARGET_ARTICLE, $articleId, $userId);
                }
                $reserveErrors = [];
                MediaUsageService::reserveTarget(
                    MediaUsage::TARGET_ARTICLE,
                    $articleId,
                    $fileIds,
                    $origins,
                    null,
                    MediaUsageService::targetLabel(MediaUsage::TARGET_ARTICLE, $articleId),
                    $userId,
                    $reserveErrors,
                );
                // A photo already consumed on this article stays historical
                // and is not reservable again; the draft may still keep the
                // reference until the editor replaces it before publishing.
                if (!$wasPublished && !empty($reserveErrors)) {
                    $usageErrors = $reserveErrors;
                }
            }

            if (!empty($usageErrors)) {
                $transaction->rollBack();
                return $usageErrors;
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }

        return [];
    }

    public static function deleteArticle(Article $article): void
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $articleId = (int)$article->id;
            MediaUsageService::withdrawTarget(MediaUsage::TARGET_ARTICLE, $articleId);
            ArticleImage::deleteAll(['article_id' => $articleId]);
            $article->delete();
            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return int[]
     */
    public static function galleryImageIds(int $articleId): array
    {
        if ($articleId <= 0) {
            return [];
        }

        return array_map('intval', ArticleImage::find()
            ->select('image_id')
            ->where(['article_id' => $articleId])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->column());
    }
}
