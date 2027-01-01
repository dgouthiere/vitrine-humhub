<?php

namespace humhub\modules\vitrine\components;

use humhub\helpers\Html;
use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\file\models\File;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\PostTag;
use Yii;
use yii\helpers\Url;

/**
 * Resolves the Vitrine Journal from tagged HumHub feed posts.
 *
 * Posts are the authoritative source: the Vitrine only stores Journal
 * presentation settings per post (category, cover, presentation mode, slug).
 */
class BlogService
{
    private static ?Page $blogPageCache = null;
    private static bool $blogPageResolved = false;

    /** @var array<string, array<int, array{post: Post, presentation: PostPresentation}>> */
    private static array $entriesCache = [];

    public static function flushEntriesCache(): void
    {
        self::$entriesCache = [];
    }

    /**
     * Tagged posts that are currently publicly visible (published + public).
     *
     * @return array<int, array{post: Post, presentation: PostPresentation}>
     */
    public static function publishedEntries(): array
    {
        $cacheKey = 'published';
        if (isset(self::$entriesCache[$cacheKey])) {
            return self::$entriesCache[$cacheKey];
        }

        $postIds = array_map('intval', PostTag::find()
            ->select('post_id')
            ->where(['is_vitrine' => 1])
            ->column());
        if (empty($postIds)) {
            return self::$entriesCache[$cacheKey] = [];
        }

        $posts = Post::find()
            ->where(['id' => $postIds])
            ->with(['content'])
            ->all();
        $presentations = PostPresentation::find()
            ->where(['post_id' => $postIds])
            ->indexBy('post_id')
            ->all();

        $entries = [];
        foreach ($posts as $post) {
            if (!PostTagService::isEligible($post)) {
                continue;
            }
            $entries[] = [
                'post' => $post,
                'presentation' => $presentations[(int)$post->id] ?? PostPresentation::defaultsFor($post),
                'created_at' => (string)($post->content !== null ? $post->content->created_at : $post->created_at),
                'id' => (int)$post->id,
            ];
        }

        usort($entries, static function (array $a, array $b): int {
            $cmp = strcmp((string)$b['created_at'], (string)$a['created_at']);

            return $cmp !== 0 ? $cmp : ((int)$b['id'] <=> (int)$a['id']);
        });

        return self::$entriesCache[$cacheKey] = $entries;
    }

    public static function publishedCount(): int
    {
        return count(self::publishedEntries());
    }

    /**
     * All tagged posts for the Journal admin list (including posts that are no
     * longer publicly eligible so the admin can spot them).
     *
     * @return array<int, array{post: Post, presentation: PostPresentation, data: array<string, mixed>, eligible: bool}>
     */
    public static function adminTaggedArticles(int $limit = 0): array
    {
        $postIds = array_map('intval', PostTag::find()
            ->select('post_id')
            ->where(['is_vitrine' => 1])
            ->column());
        if (empty($postIds)) {
            return [];
        }

        $posts = Post::find()
            ->where(['id' => $postIds])
            ->with(['content'])
            ->all();
        $presentations = PostPresentation::find()
            ->where(['post_id' => $postIds])
            ->indexBy('post_id')
            ->all();

        $rows = [];
        foreach ($posts as $post) {
            $presentation = $presentations[(int)$post->id] ?? PostPresentation::defaultsFor($post);
            $rows[] = [
                'post' => $post,
                'presentation' => $presentation,
                'data' => self::presentArticle($post, false, $presentation),
                'eligible' => PostTagService::isEligible($post),
                'created_at' => (string)($post->content !== null ? $post->content->created_at : $post->created_at),
                'id' => (int)$post->id,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $cmp = strcmp((string)$b['created_at'], (string)$a['created_at']);

            return $cmp !== 0 ? $cmp : ((int)$b['id'] <=> (int)$a['id']);
        });

        if ($limit > 0) {
            $rows = array_slice($rows, 0, $limit);
        }

        return $rows;
    }

    /**
     * Images attached to a post, in attachment order.
     *
     * @return File[]
     */
    public static function postImages(Post $post): array
    {
        if ((int)$post->id <= 0) {
            return [];
        }

        $files = File::find()
            ->where([
                'object_model' => Post::class,
                'object_id' => (string)$post->id,
            ])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        return array_values(array_filter(
            $files,
            static fn(File $file): bool => str_starts_with(strtolower((string)$file->mime_type), 'image/')
        ));
    }

    public static function postFileUrl(int $fileId, int $width = ImageVariant::WIDTH_WALL): string
    {
        return Url::to([
            '/vitrine/media/post-file',
            'id' => $fileId,
            'w' => ImageVariant::normalizeWidth($width),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function filePresentation(File $file): array
    {
        $fileId = (int)$file->id;
        $title = trim((string)$file->title);
        if ($title === '') {
            $title = trim((string)$file->file_name);
        }
        if ($title === '') {
            $title = 'Photo';
        }

        return [
            'id' => $fileId,
            'file_id' => $fileId,
            'title' => $title,
            'alt' => $title,
            'author' => '',
            'ratio' => 1.5,
            'url' => self::postFileUrl($fileId, ImageVariant::WIDTH_WALL),
            'thumb' => self::postFileUrl($fileId, ImageVariant::WIDTH_GRID),
            'full' => self::postFileUrl($fileId, ImageVariant::WIDTH_VIEWER),
        ];
    }

    /**
     * Images shown in the Journal article: the chosen illustration followed
     * by the other attached photos when "Afficher les autres photos jointes"
     * is enabled. Without illustration, no image is displayed (same rule as
     * events).
     *
     * @return File[]
     */
    public static function effectiveGalleryFiles(Post $post, PostPresentation $presentation): array
    {
        $files = self::postImages($post);
        $coverFileId = (int)$presentation->cover_file_id;
        $coverFile = null;
        $others = [];
        foreach ($files as $file) {
            if ((int)$file->id === $coverFileId) {
                $coverFile = $file;
            } else {
                $others[] = $file;
            }
        }
        if ($coverFile === null) {
            return [];
        }
        if ((int)$presentation->show_other_images !== 1) {
            return [$coverFile];
        }

        return array_merge([$coverFile], $others);
    }

    public static function isPostFilePubliclyAllowed(int $fileId): bool
    {
        if ($fileId <= 0) {
            return false;
        }
        $file = File::findOne($fileId);
        if ($file === null
            || (string)$file->object_model !== Post::class
            || !str_starts_with(strtolower((string)$file->mime_type), 'image/')) {
            return false;
        }
        $post = Post::findOne((int)$file->object_id);
        if ($post === null) {
            return false;
        }

        return PostTagService::isTagged((int)$post->id) && PostTagService::isEligible($post);
    }

    public static function messageWithoutInlineImages(string $message): string
    {
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', '', $message);

        return trim((string)$text);
    }

    public static function plainText(Post $post): string
    {
        $message = self::messageWithoutInlineImages((string)$post->message);
        try {
            $text = RichTextToPlainTextConverter::process($message);
        } catch (\Throwable $e) {
            $text = html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $text = str_replace(["\r\n", "\r"], "\n", (string)$text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = preg_replace('/\s*\n\s*/', "\n", (string)$text);
        $text = preg_replace('/\n{3,}/', "\n\n", (string)$text);

        return trim((string)$text);
    }

    public static function articleTitle(Post $post): string
    {
        $title = trim((string)$post->title);
        if ($title !== '') {
            return $title;
        }
        $plain = self::plainText($post);
        if ($plain !== '') {
            $firstLine = trim((string)strtok($plain, "\n"));
            if ($firstLine !== '') {
                return mb_strlen($firstLine) > 90 ? mb_substr($firstLine, 0, 87) . '…' : $firstLine;
            }
        }

        return 'Article #' . (int)$post->id;
    }

    public static function renderBodyHtml(Post $post): string
    {
        $message = self::messageWithoutInlineImages((string)$post->message);
        if ($message === '') {
            return '';
        }
        try {
            $html = RichTextToHtmlConverter::process($message, ['linkTarget' => '_blank']);
            if (trim((string)$html) !== '') {
                return (string)$html;
            }
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
        }

        return nl2br(Html::encode($message));
    }

    /**
     * Presentation array of a post for listings (full = false) or the article
     * page (full = true).
     *
     * @return array<string, mixed>
     */
    public static function presentArticle(Post $post, bool $full = false, ?PostPresentation $presentation = null): array
    {
        if ($presentation === null || (int)$presentation->post_id !== (int)$post->id) {
            $presentation = PostPresentation::findOne(['post_id' => (int)$post->id])
                ?? PostPresentation::defaultsFor($post);
        }

        $content = $post->content;
        $createdAt = (string)($content !== null && !empty($content->created_at)
            ? $content->created_at
            : ($post->created_at ?? ''));
        $timestamp = $createdAt !== '' ? strtotime($createdAt) : false;
        $dateLabel = $timestamp !== false ? (string)Yii::$app->formatter->asDate($timestamp, 'long') : '';
        $dateIso = $timestamp !== false ? date('Y-m-d', $timestamp) : '';

        $orderedFiles = self::effectiveGalleryFiles($post, $presentation);
        $orderedById = [];
        foreach ($orderedFiles as $file) {
            $orderedById[(int)$file->id] = $file;
        }
        $coverFileId = !empty($orderedFiles) ? (int)$orderedFiles[0]->id : 0;
        $cover = $coverFileId > 0 ? self::filePresentation($orderedById[$coverFileId]) : null;

        $plain = self::plainText($post);
        $excerpt = self::excerpt($plain, 240);
        $categoryKey = (string)($presentation->category ?? '');
        $categoryLabel = PostPresentation::getCategoryLabelFor($categoryKey);

        $data = [
            'id' => (int)$post->id,
            'title' => self::articleTitle($post),
            'slug' => (string)$presentation->slug,
            'url' => Url::to(['/vitrine/article/view', 'slug' => (string)$presentation->slug]),
            'category_key' => $categoryKey,
            'category_label' => $categoryLabel,
            'excerpt' => $excerpt,
            'published_at' => $createdAt,
            'date_label' => $dateLabel,
            'date_iso' => $dateIso,
            'cover' => $cover,
            'presentation' => PostPresentation::normalizePresentation($presentation->presentation ?? PostPresentation::DEFAULT_PRESENTATION),
            'presentation_options' => $presentation->getPresentationOptionsArray(),
            'text_side' => GalleryPresentation::normalizeTextSide($presentation->text_side ?? null),
            'text_width' => GalleryPresentation::normalizeTextWidth($presentation->text_width ?? null),
            'featured_presentation' => PostPresentation::normalizeFeaturedPresentation($presentation->featured_presentation ?? null),
            'featured_presentation_options' => $presentation->getFeaturedPresentationOptionsArray(),
            'featured_text_side' => GalleryPresentation::normalizeTextSide($presentation->featured_text_side ?? null),
            'featured_text_width' => GalleryPresentation::normalizeTextWidth($presentation->featured_text_width ?? null),
            'featured_image_width' => PostPresentation::normalizeFeaturedImageWidth($presentation->featured_image_width),
            'show_excerpt' => 0,
        ];

        if ($full) {
            $data['body'] = $plain;
            $data['body_html'] = self::renderBodyHtml($post);
            $data['detail_excerpt'] = '';

            $gallery = [];
            if ($coverFileId > 0 && isset($orderedById[$coverFileId])) {
                $gallery[] = self::filePresentation($orderedById[$coverFileId]);
            }
            foreach ($orderedFiles as $file) {
                if ((int)$file->id === $coverFileId) {
                    continue;
                }
                $gallery[] = self::filePresentation($file);
            }
            $data['gallery'] = $gallery;
        }

        return $data;
    }

    private static function excerpt(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)) . '…' : $text;
    }

    /**
     * Resolve the current request (category filter + pagination) and build the
     * data of a Journal container. Articles are always read live.
     */
    public static function resolveContainer(array $content): array
    {
        $request = Yii::$app->request;
        $isWebRequest = $request instanceof \yii\web\Request;
        $activeCategory = $isWebRequest ? strtolower(trim((string)$request->get('categorie', ''))) : '';
        if ($activeCategory !== '' && !array_key_exists($activeCategory, PostPresentation::CATEGORIES)) {
            $activeCategory = '';
        }

        $perPage = max(1, min(24, (int)($content['limit'] ?? 9)));
        $page = $isWebRequest ? max(1, (int)$request->get('page', 1)) : 1;

        $allEntries = self::publishedEntries();

        // Category counters over all published articles.
        $counts = [];
        $allCount = 0;
        foreach ($allEntries as $entry) {
            $category = (string)($entry['presentation']->category ?? '');
            $allCount++;
            if ($category !== '' && array_key_exists($category, PostPresentation::CATEGORIES)) {
                $counts[$category] = ($counts[$category] ?? 0) + 1;
            }
        }

        $entries = array_values(array_filter(
            $allEntries,
            static function (array $entry) use ($activeCategory): bool {
                if ($activeCategory === '') {
                    return true;
                }

                return (string)($entry['presentation']->category ?? '') === $activeCategory;
            }
        ));

        $total = count($entries);
        $pages = max(1, (int)ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = array_slice($entries, ($page - 1) * $perPage, $perPage);

        $articles = [];
        foreach ($rows as $entry) {
            $articles[] = self::presentListingArticle($entry['post'], $entry['presentation']);
        }

        $featured = null;
        if ($page === 1 && !empty($articles)) {
            $featured = array_shift($articles);
        }

        $categories = [
            [
                'key' => '',
                'label' => 'Tous',
                'count' => $allCount,
                'active' => $activeCategory === '',
            ],
        ];
        foreach (PostPresentation::CATEGORIES as $key => $label) {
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
            'active_category_label' => $activeCategory !== '' ? (PostPresentation::CATEGORIES[$activeCategory] ?? '') : '',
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
     * Article data for a listing slot (Journal featured block, grid card or
     * related article card). A custom principal presentation (i.e. not the
     * contextual classic block/card) renders the full article content, so its
     * body and gallery must be loaded as well.
     *
     * @return array<string, mixed>
     */
    private static function presentListingArticle(Post $post, PostPresentation $presentation): array
    {
        $data = self::presentArticle($post, false, $presentation);
        if (($data['featured_presentation'] ?? PostPresentation::FEATURED_PRESENTATION_CLASSIC) !== PostPresentation::FEATURED_PRESENTATION_CLASSIC) {
            $data = self::presentArticle($post, true, $presentation);
        }

        return $data;
    }

    /**
     * Previous (older) and next (newer) published articles.
     *
     * @return array{previous: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function adjacentArticles(Post $post): array
    {
        $entries = self::publishedEntries();
        $index = null;
        foreach ($entries as $position => $entry) {
            if ((int)$entry['post']->id === (int)$post->id) {
                $index = $position;
                break;
            }
        }
        if ($index === null) {
            return ['previous' => null, 'next' => null];
        }

        $previous = $entries[$index + 1] ?? null;
        $next = $entries[$index - 1] ?? null;

        return [
            'previous' => $previous !== null
                ? self::presentArticle($previous['post'], false, $previous['presentation'])
                : null,
            'next' => $next !== null
                ? self::presentArticle($next['post'], false, $next['presentation'])
                : null,
        ];
    }

    /**
     * Related published articles: same category first, then recent others.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function relatedArticles(Post $post, int $limit = 3): array
    {
        $limit = max(0, min(6, $limit));
        if ($limit === 0) {
            return [];
        }

        $entries = array_values(array_filter(
            self::publishedEntries(),
            static fn(array $entry): bool => (int)$entry['post']->id !== (int)$post->id
        ));
        $presentation = self::presentationForPost($post);
        $category = (string)($presentation->category ?? '');

        $results = [];
        if ($category !== '') {
            foreach ($entries as $entry) {
                if (count($results) >= $limit) {
                    break;
                }
                if ((string)($entry['presentation']->category ?? '') === $category) {
                    $results[] = self::presentListingArticle($entry['post'], $entry['presentation']);
                }
            }
        }
        foreach ($entries as $entry) {
            if (count($results) >= $limit) {
                break;
            }
            $already = false;
            foreach ($results as $result) {
                if ((int)$result['id'] === (int)$entry['post']->id) {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                $results[] = self::presentListingArticle($entry['post'], $entry['presentation']);
            }
        }

        return array_slice($results, 0, $limit);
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
     * The Journal container edited in the builder (for settings links).
     */
    public static function blogContainer(): ?Container
    {
        $page = self::blogPage();
        if ($page === null) {
            return null;
        }
        foreach ($page->getContainers()->all() as $container) {
            if ($container->type === Container::TYPE_BLOG) {
                return $container;
            }
        }

        return null;
    }

    public static function presentationForPost(Post $post): PostPresentation
    {
        return PostPresentation::findOne(['post_id' => (int)$post->id])
            ?? PostPresentation::defaultsFor($post);
    }

    /**
     * Save the Vitrine Journal settings of a post.
     *
     * @param array<string, mixed> $data
     * @return string[] Validation errors
     */
    public static function savePresentation(Post $post, array $data): array
    {
        $postId = (int)$post->id;
        $presentation = PostPresentation::findOne(['post_id' => $postId])
            ?? new PostPresentation(['post_id' => $postId]);

        $category = trim((string)($data['category'] ?? ''));
        if ($category !== '' && !array_key_exists($category, PostPresentation::CATEGORIES)) {
            return ['Catégorie inconnue.'];
        }

        $imageIds = array_values(array_unique(array_map('intval', array_map(
            static fn(File $file): int => (int)$file->id,
            self::postImages($post)
        ))));
        $coverId = (int)($data['cover_file_id'] ?? 0);
        if ($coverId > 0 && !in_array($coverId, $imageIds, true)) {
            $coverId = 0;
        }
        $showOtherImages = (int)($data['show_other_images'] ?? 0) === 1
            && $coverId > 0
            && count($imageIds) > 1
            ? 1
            : 0;

        $slug = strtolower(trim((string)($data['slug'] ?? '')));
        if ($slug === '') {
            $slug = PostPresentation::uniqueSlug(self::articleTitle($post), $postId);
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return ['L’identifiant ne peut contenir que des minuscules, des chiffres et des tirets.'];
        }

        $presentation->cover_file_id = $coverId > 0 ? $coverId : null;
        $presentation->show_other_images = $showOtherImages;
        $presentation->category = $category === '' ? null : $category;
        $presentation->presentation = PostPresentation::normalizePresentation($data['presentation'] ?? PostPresentation::DEFAULT_PRESENTATION);
        $presentation->text_side = GalleryPresentation::normalizeTextSide($data['text_side'] ?? null);
        $presentation->text_width = GalleryPresentation::normalizeTextWidth($data['text_width'] ?? null);
        $presentation->setPresentationOptionsArray((array)($data['presentation_options'] ?? []));
        $presentation->featured_presentation = PostPresentation::normalizeFeaturedPresentation(
            $data['featured_presentation'] ?? PostPresentation::DEFAULT_FEATURED_PRESENTATION
        );
        $presentation->featured_text_side = GalleryPresentation::normalizeTextSide($data['featured_text_side'] ?? null);
        $presentation->featured_text_width = GalleryPresentation::normalizeTextWidth($data['featured_text_width'] ?? null);
        $presentation->setFeaturedPresentationOptionsArray((array)($data['featured_presentation_options'] ?? []));
        $presentation->featured_image_width = PostPresentation::normalizeFeaturedImageWidth(
            $data['featured_image_width'] ?? PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH
        );
        $presentation->slug = $slug;

        if (!$presentation->validate()) {
            return array_values($presentation->getFirstErrors());
        }

        $presentation->save(false);
        self::flushEntriesCache();

        return [];
    }
}
