<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\EventPoster;
use humhub\modules\vitrine\models\EventPublication;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\VitrineText;
use Yii;
use yii\helpers\Url;

/**
 * Data and defaults for the unified page builder workspace.
 *
 * Keeps the business rules of the historical container editor (defaults,
 * normalization, presentation catalogue) in one place so both screens agree.
 */
class BuilderService
{
    /** @var array<string, string> */
    public const PRESENTATION_FAMILIES = [
        'row' => 'seriel',
        'carousel' => 'seriel',
        'film' => 'seriel',
        'story' => 'seriel',
        'viewer' => 'seriel',
        'masonry' => 'grille',
        'grid' => 'grille',
        'vellum_grid' => 'grille',
        'polaroid' => 'artistique',
        'fan' => 'artistique',
        'stack' => 'artistique',
        'vellum' => 'artistique',
        'book' => 'artistique',
        'text_image' => 'editorial',
        'editorial' => 'editorial',
    ];

    /**
     * Default settings/content for a new container (same contract as the
     * historical AdminController screen).
     *
     * @return array{settings: array<string, mixed>, content: array<string, mixed>}
     */
    public static function defaultsFor(string $type): array
    {
        switch ($type) {
            case Container::TYPE_GALLERY:
                return [
                    'settings' => [
                        'width' => 'wide',
                        'display' => 'masonry',
                        'columns' => 3,
                        'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                        'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                        'presentation_options' => GalleryPresentation::normalizePresentationOptions([]),
                    ],
                    'content' => [
                        'title' => 'Photographies',
                        'subtitle' => '',
                        'source' => 'selection',
                        'image_ids' => [],
                    ],
                ];

            case Container::TYPE_EVENTS:
                return [
                    'settings' => ['width' => 'normal'],
                    'content' => [
                        'title' => 'Agenda',
                        'subtitle' => '',
                        'event_ids' => [],
                        'limit' => 3,
                        'days' => 365,
                        'show_cancelled' => 0,
                        'show_link' => 0,
                    ],
                ];

            case Container::TYPE_MEMBERS:
                return [
                    'settings' => ['width' => 'wide'],
                    'content' => [
                        'title' => 'Nos membres',
                        'subtitle' => '',
                    ],
                ];

            case Container::TYPE_BLOG:
                return [
                    'settings' => ['width' => 'wide'],
                    'content' => [
                        'title' => 'Journal',
                        'subtitle' => '',
                        'limit' => 9,
                        'show_filter' => 1,
                    ],
                ];

            case Container::TYPE_EDITORIAL_TEXT:
                return [
                    'settings' => ['width' => 'normal', 'align' => 'left'],
                    'content' => [
                        'text_id' => 0,
                        'eyebrow' => '',
                        'title' => '',
                    ],
                ];

            default:
                return [
                    'settings' => ['width' => 'normal', 'align' => 'left'],
                    'content' => [
                        'eyebrow' => '',
                        'title' => 'Titre de la section',
                        'body' => '',
                        'button_label' => '',
                        'button_url' => '',
                    ],
                ];
        }
    }

    /**
     * Normalize posted fields for a container type into settings/content.
     *
     * @param array<string, mixed> $post
     * @return array{settings: array<string, mixed>, content: array<string, mixed>}
     */
    public static function normalizeContainerData(string $type, array $post): array
    {
        $pick = static function ($value, array $allowed, $default) {
            return in_array($value, $allowed, true) ? $value : $default;
        };

        switch ($type) {
            case Container::TYPE_GALLERY:
                $width = $pick($post['width'] ?? 'wide', ['narrow', 'normal', 'wide'], 'wide');
                $display = GalleryPresentation::normalize($post['display'] ?? 'masonry', 'masonry');
                $columns = (int)($post['columns'] ?? 3);
                $columns = in_array($columns, [2, 3, 4], true) ? $columns : 3;
                $textSide = GalleryPresentation::normalizeTextSide($post['text_side'] ?? GalleryPresentation::DEFAULT_TEXT_SIDE);
                $textWidth = GalleryPresentation::normalizeTextWidth($post['text_width'] ?? GalleryPresentation::DEFAULT_TEXT_WIDTH);
                $presentationOptions = GalleryPresentation::normalizePresentationOptions($post['presentation_options'] ?? []);

                return [
                    'settings' => [
                        'width' => $width,
                        'display' => $display,
                        'columns' => $columns,
                        'text_side' => $textSide,
                        'text_width' => $textWidth,
                        'presentation_options' => $presentationOptions,
                    ],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'source' => 'selection',
                        'image_ids' => GalleryPhotoService::sanitizeIds((array)($post['image_ids'] ?? [])),
                    ],
                ];

            case Container::TYPE_EVENTS:
                $width = $pick($post['width'] ?? 'normal', ['narrow', 'normal', 'wide'], 'normal');
                $limit = max(1, min(12, (int)($post['limit'] ?? 3)));
                $days = max(1, min(730, (int)($post['days'] ?? 365)));

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'event_ids' => array_values(array_unique(array_filter(array_map(
                            [EventTagService::class, 'resolveRootEventId'],
                            GalleryPhotoService::sanitizeIds((array)($post['event_ids'] ?? [])),
                        )))),
                        'limit' => $limit,
                        'days' => $days,
                        'show_cancelled' => (int)($post['show_cancelled'] ?? 0) === 1 ? 1 : 0,
                        'show_link' => (int)($post['show_link'] ?? 0) === 1 ? 1 : 0,
                    ],
                ];

            case Container::TYPE_MEMBERS:
                $width = $pick($post['width'] ?? 'wide', ['narrow', 'normal', 'wide'], 'wide');

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                    ],
                ];

            case Container::TYPE_BLOG:
                $width = $pick($post['width'] ?? 'wide', ['narrow', 'normal', 'wide'], 'wide');
                $limit = max(1, min(24, (int)($post['limit'] ?? 9)));

                return [
                    'settings' => ['width' => $width],
                    'content' => [
                        'title' => trim((string)($post['title'] ?? '')),
                        'subtitle' => trim((string)($post['subtitle'] ?? '')),
                        'limit' => $limit,
                        'show_filter' => (int)($post['show_filter'] ?? 0) === 1 ? 1 : 0,
                    ],
                ];

            case Container::TYPE_EDITORIAL_TEXT:
                $width = $pick($post['width'] ?? 'normal', ['normal', 'wide', 'narrow'], 'normal');
                $align = $pick($post['align'] ?? 'left', ['left', 'center'], 'left');

                return [
                    'settings' => ['width' => $width, 'align' => $align],
                    'content' => [
                        'text_id' => max(0, (int)($post['text_id'] ?? 0)),
                        'eyebrow' => trim((string)($post['eyebrow'] ?? '')),
                        'title' => trim((string)($post['title'] ?? '')),
                    ],
                ];

            default:
                $width = $pick($post['width'] ?? 'normal', ['normal', 'wide', 'narrow'], 'normal');
                $align = $pick($post['align'] ?? 'left', ['left', 'center'], 'left');

                return [
                    'settings' => ['width' => $width, 'align' => $align],
                    'content' => [
                        'eyebrow' => trim((string)($post['eyebrow'] ?? '')),
                        'title' => trim((string)($post['title'] ?? '')),
                        'body' => trim((string)($post['body'] ?? '')),
                        'button_label' => trim((string)($post['button_label'] ?? '')),
                        'button_url' => trim((string)($post['button_url'] ?? '')),
                    ],
                ];
        }
    }

    /**
     * Complete state for the workspace (initial rendering and every mutation).
     *
     * @return array<string, mixed>
     */
    public static function workspaceData(Page $page): array
    {
        PageChangeService::clearCache();
        $containers = [];
        $hasMembersBlock = false;
        foreach ($page->getContainers()->all() as $container) {
            $containers[] = self::containerData($container, $page);
            if ($container->type === Container::TYPE_MEMBERS) {
                $hasMembersBlock = true;
            }
        }
        $changes = PageChangeService::pageChanges($page);
        $status = $page->getStatus();
        $publishedMembers = $hasMembersBlock ? self::publishedMemberIndex($page) : [];

        return [
            'page' => [
                'id' => (int)$page->id,
                'title' => (string)$page->title,
                'slug' => (string)$page->slug,
                'meta_description' => (string)$page->meta_description,
                'menu_label' => (string)$page->menu_label,
                'is_home' => (bool)$page->is_home,
                'show_in_menu' => (bool)$page->show_in_menu,
                'status' => $status,
                'status_label' => $page->getStatusLabel(),
                'is_published' => $page->isPublished(),
                'published_label' => $page->published_at
                    ? Yii::$app->formatter->asDatetime($page->published_at, 'short')
                    : '',
                'change_count' => count((array)($changes['items'] ?? [])),
                'oldest_change_at' => (string)($changes['oldest_at'] ?? ''),
            ],
            'containers' => $containers,
            'publishedMembers' => $publishedMembers,
            'presentations' => self::presentationCatalog(),
            'presentationFamilies' => [
                ['id' => 'all', 'label' => 'Tous'],
                ['id' => 'seriel', 'label' => 'Sériel'],
                ['id' => 'grille', 'label' => 'Grille'],
                ['id' => 'artistique', 'label' => 'Artistique'],
                ['id' => 'editorial', 'label' => 'Éditorial'],
            ],
            'texts' => self::textOptions(),
            'galleryImages' => GalleryPhotoService::composerEntriesForTarget(
                MediaUsage::TARGET_PAGE,
                (int)$page->id,
            ),
            'urls' => [
                'save' => Url::to(['/vitrine/admin/builder-save']),
                'add' => Url::to(['/vitrine/admin/builder-add', 'id' => (int)$page->id]),
                'duplicate' => Url::to(['/vitrine/admin/builder-duplicate']),
                'delete' => Url::to(['/vitrine/admin/builder-delete']),
                'reorder' => Url::to(['/vitrine/admin/builder-reorder', 'id' => (int)$page->id]),
                'previewContainer' => Url::to(['/vitrine/admin/builder-preview']),
                'refresh' => Url::to(['/vitrine/admin/builder-refresh', 'id' => (int)$page->id]),
                'articleSource' => Url::to(['/vitrine/admin/article-source']),
                'saveText' => Url::to(['/vitrine/admin/builder-save-text']),
                'savePost' => Url::to(['/vitrine/admin/builder-save-post']),
                'removePost' => Url::to(['/vitrine/admin/builder-remove-post']),
                'postPreview' => Url::to(['/vitrine/admin/post-preview']),
                'eventPreview' => Url::to(['/vitrine/admin/event-preview']),
                'preview' => Url::to(['/vitrine/page', 'slug' => $page->slug, 'preview' => 1, 'builder' => 1]),
                'published' => $page->getPublicUrl(),
                'settings' => Url::to(['/vitrine/admin/edit', 'id' => (int)$page->id]),
                'publish' => Url::to(['/vitrine/admin/publish', 'id' => (int)$page->id]),
                'index' => Url::to(['/vitrine/admin/index']),
                'textIndex' => Url::to(['/vitrine/text/index']),
            ],
            'csrf' => [
                'name' => Yii::$app->request->csrfParam,
                'token' => Yii::$app->request->csrfToken,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function presentationCatalog(): array
    {
        $result = [];
        foreach (GalleryPresentation::options() as $key => $definition) {
            $result[] = [
                'id' => (string)$key,
                'label' => (string)($definition['label'] ?? $key),
                'description' => (string)($definition['description'] ?? ''),
                'family' => self::PRESENTATION_FAMILIES[$key] ?? 'editorial',
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function textOptions(): array
    {
        $result = [];
        foreach (TextService::availableTexts() as $text) {
            $usage = TextService::usagePages((int)$text->id);
            $result[] = [
                'id' => (int)$text->id,
                'title' => (string)$text->title,
                'subtitle' => (string)$text->subtitle,
                'body' => (string)$text->body,
                'body_html' => TextService::renderHtml((string)$text->body),
                'used_pages' => array_map(static fn(Page $p): array => [
                    'id' => (int)$p->id,
                    'title' => (string)$p->title,
                ], $usage),
            ];
        }

        return $result;
    }

    /**
     * Alphabetical directory of published member fiches shown under a
     * "Membres" block in the page builder plan. Links open the admin fiche in
     * a new tab and carry the current builder page as return context.
     *
     * @return array<int, array{profile_id: int, name: string, url: string}>
     */
    public static function publishedMemberIndex(Page $page): array
    {
        $members = [];

        foreach (MemberService::publishedMemberDirectory() as $member) {
            $members[] = [
                'profile_id' => (int)$member['profile_id'],
                'name' => (string)$member['name'],
                'url' => Url::to([
                    '/vitrine/admin/member',
                    'id' => (int)$member['profile_id'],
                    'from' => 'nos-membres',
                    'returnPage' => (int)$page->id,
                ]),
            ];
        }

        return $members;
    }

    /**
     * One container with everything the workspace inspector and source overlay
     * need for its type.
     *
     * @return array<string, mixed>
     */
    public static function containerData(Container $container, Page $page, ?array $settingsOverride = null): array
    {
        $settings = $settingsOverride ?? $container->getSettings();
        $content = $container->getContent();
        $type = (string)$container->type;

        $data = [
            'id' => (int)$container->id,
            'type' => $type,
            'label' => $container->getTypeLabel(),
            'glyph' => self::glyph($type),
            'title' => self::planTitle($container, $content),
            'meta' => '',
            'summary' => $container->getSummary(),
            'settings' => $settings,
            'content' => [],
            'extras' => [],
        ];

        switch ($type) {
            case Container::TYPE_TEXT:
                $data['content'] = [
                    'eyebrow' => (string)($content['eyebrow'] ?? ''),
                    'title' => (string)($content['title'] ?? ''),
                    'body' => (string)($content['body'] ?? ''),
                    'button_label' => (string)($content['button_label'] ?? ''),
                    'button_url' => (string)($content['button_url'] ?? ''),
                ];
                $data['meta'] = 'Texte libre · ' . self::widthLabel((string)($settings['width'] ?? 'normal')) . ' / ' . self::alignLabel((string)($settings['align'] ?? 'left'));
                $data['tag'] = 'Brouillon';
                $data['tag_tone'] = 'frozen';
                break;

            case Container::TYPE_GALLERY:
                $imageIds = GalleryPhotoService::sanitizeIds($content['image_ids'] ?? []);
                $data['content'] = [
                    'title' => (string)($content['title'] ?? ''),
                    'subtitle' => (string)($content['subtitle'] ?? ''),
                    'source' => 'selection',
                    'image_ids' => $imageIds,
                ];
                $data['extras']['images'] = GalleryPhotoService::composerEntriesForTarget(
                    MediaUsage::TARGET_PAGE,
                    (int)$page->id,
                );
                $mode = GalleryPresentation::normalize((string)($settings['display'] ?? 'masonry'));
                $data['settings']['display'] = $mode;
                $data['settings']['presentation_options'] = GalleryPresentation::normalizePresentationOptions(
                    $settings['presentation_options'] ?? []
                );
                $data['meta'] = GalleryPresentation::label($mode) . ' · ' . count($imageIds) . ' photo' . (count($imageIds) > 1 ? 's' : '');
                $data['tag'] = 'Figé à la publication';
                $data['tag_tone'] = 'frozen';
                break;

            case Container::TYPE_EVENTS:
                $eventIds = array_values(array_unique(array_filter(array_map(
                    [EventTagService::class, 'resolveRootEventId'],
                    GalleryPhotoService::sanitizeIds($content['event_ids'] ?? []),
                ))));
                $data['content'] = [
                    'title' => (string)($content['title'] ?? ''),
                    'subtitle' => (string)($content['subtitle'] ?? ''),
                    'event_ids' => $eventIds,
                    'limit' => (int)($content['limit'] ?? 3),
                    'days' => (int)($content['days'] ?? 365),
                    'show_cancelled' => (int)($content['show_cancelled'] ?? 0),
                    'show_link' => (int)($content['show_link'] ?? 0),
                ];
                $data['extras']['events'] = self::eventEntries($container, $data['content']);
                $data['extras']['eventPresentationOptions'] = EventPoster::presentationOptions();
                $data['extras']['eventPositionOptions'] = EventPoster::positionOptions();
                $data['extras']['eventTextSideOptions'] = GalleryPresentation::textSideOptions();
                $data['meta'] = count($eventIds) . ' événement' . (count($eventIds) > 1 ? 's' : '') . ' sélectionné' . (count($eventIds) > 1 ? 's' : '') . ' · max ' . (int)$data['content']['limit'];
                $data['tag'] = 'Figé à la publication';
                $data['tag_tone'] = 'frozen';
                break;

            case Container::TYPE_MEMBERS:
                $data['content'] = [
                    'title' => (string)($content['title'] ?? ''),
                    'subtitle' => (string)($content['subtitle'] ?? ''),
                ];
                $data['meta'] = 'Liste dynamique des membres validés';
                $data['tag'] = 'Résolu en direct';
                $data['tag_tone'] = 'direct';
                break;

            case Container::TYPE_BLOG:
                $articles = BlogService::adminTaggedArticles();
                $data['content'] = [
                    'title' => (string)($content['title'] ?? ''),
                    'subtitle' => (string)($content['subtitle'] ?? ''),
                    'limit' => (int)($content['limit'] ?? 9),
                    'show_filter' => array_key_exists('show_filter', $content) ? (int)(bool)$content['show_filter'] : 1,
                ];
                $data['extras']['articles'] = self::blogArticleEntries($articles);
                $data['extras']['postPresentationOptions'] = PostPresentation::presentationOptions();
                $data['extras']['postFeaturedPresentationOptions'] = PostPresentation::featuredPresentationOptions();
                $data['extras']['postCardPresentationOptions'] = PostPresentation::cardPresentationOptions();
                $data['extras']['postCategories'] = PostPresentation::categoryOptions();
                $data['extras']['featuredImageWidths'] = PostPresentation::featuredImageWidthOptions();
                $data['extras']['textSideOptions'] = GalleryPresentation::textSideOptions();
                $data['meta'] = 'Journal · ' . count($articles) . ' article' . (count($articles) !== 1 ? 's' : '') . ' tagué' . (count($articles) !== 1 ? 's' : '') . ' · max ' . (int)$data['content']['limit'];
                $data['tag'] = 'Résolu en direct';
                $data['tag_tone'] = 'direct';
                break;

            case Container::TYPE_EDITORIAL_TEXT:
                $textId = (int)($content['text_id'] ?? 0);
                $text = $textId > 0 ? VitrineText::findOne($textId) : null;
                $data['content'] = [
                    'text_id' => $textId,
                    'eyebrow' => (string)($content['eyebrow'] ?? ''),
                    'title' => (string)($content['title'] ?? ''),
                ];
                $data['extras']['text'] = $text !== null ? [
                    'id' => (int)$text->id,
                    'title' => (string)$text->title,
                    'subtitle' => (string)$text->subtitle,
                ] : null;
                $libraryTitle = $text !== null ? trim((string)$text->title) : 'Aucun texte sélectionné';
                $data['meta'] = 'Bloc éditorial · ' . $libraryTitle;
                $data['tag'] = 'Résolu en direct';
                $data['tag_tone'] = 'direct';
                break;
        }

        return $data;
    }

    /**
     * Everything the Journal source editor needs for each tagged article:
     * current layout settings, attached images and links.
     *
     * @param array<int, array<string, mixed>> $articles Rows from BlogService::adminTaggedArticles().
     * @return array<int, array<string, mixed>>
     */
    private static function blogArticleEntries(array $articles): array
    {
        $items = [];

        foreach ($articles as $row) {
            $post = $row['post'] ?? null;
            $presentation = $row['presentation'] ?? null;
            if ($post === null || $presentation === null) {
                continue;
            }

            $rowData = is_array($row['data'] ?? null) ? $row['data'] : [];
            $images = [];
            foreach (BlogService::postImages($post) as $file) {
                $imageTitle = trim((string)$file->title);
                if ($imageTitle === '') {
                    $imageTitle = (string)$file->file_name;
                }
                $images[] = [
                    'id' => (int)$file->id,
                    'title' => $imageTitle,
                    'thumb' => BlogService::postFileUrl((int)$file->id, ImageVariant::WIDTH_THUMB),
                ];
            }

            $imageIds = array_map('intval', array_column($images, 'id'));
            $coverId = (int)($presentation->cover_file_id ?? 0);
            if ($coverId > 0 && !in_array($coverId, $imageIds, true)) {
                $coverId = 0;
            }

            $items[] = [
                'id' => (int)($post->id ?? 0),
                'title' => (string)($rowData['title'] ?? ''),
                'date' => (string)($rowData['date_label'] ?? ''),
                'category_label' => (string)($rowData['category_label'] ?? ''),
                'eligible' => !empty($row['eligible']),
                'feed_url' => (string)$post->getUrl(),
                'edit_url' => (string)$post->content->container->createUrl('/post/post/edit', ['id' => (int)$post->id]),
                'public_url' => (string)($rowData['url'] ?? ''),
                'images' => $images,
                'meta' => [
                    'presentation' => PostPresentation::normalizePresentation($presentation->presentation ?? ''),
                    'text_side' => GalleryPresentation::normalizeTextSide($presentation->text_side ?? null),
                    'text_width' => GalleryPresentation::normalizeTextWidth($presentation->text_width ?? null),
                    'presentation_options' => $presentation->getPresentationOptionsArray(),
                    'featured_presentation' => PostPresentation::normalizeFeaturedPresentation($presentation->featured_presentation ?? null),
                    'featured_text_side' => GalleryPresentation::normalizeTextSide($presentation->featured_text_side ?? null),
                    'featured_text_width' => GalleryPresentation::normalizeTextWidth($presentation->featured_text_width ?? null),
                    'featured_presentation_options' => $presentation->getFeaturedPresentationOptionsArray(),
                    'cover_file_id' => $coverId,
                    'show_other_images' => (int)($presentation->show_other_images ?? 0) === 1 ? 1 : 0,
                    'category' => (string)($presentation->category ?? ''),
                    'featured_image_width' => PostPresentation::normalizeFeaturedImageWidth($presentation->featured_image_width ?? null),
                    'slug' => (string)($presentation->slug ?? ''),
                ],
            ];
        }

        return $items;
    }

    /**
     * Readable title used in the plan for any container type.
     *
     * @param array<string, mixed> $content
     */
    public static function planTitle(Container $container, array $content): string
    {
        $title = trim((string)($content['title'] ?? ''));
        if ($title !== '') {
            return $title;
        }
        if ($container->type === Container::TYPE_EDITORIAL_TEXT) {
            $textId = (int)($content['text_id'] ?? 0);
            $text = $textId > 0 ? VitrineText::findOne($textId) : null;
            if ($text !== null && trim((string)$text->title) !== '') {
                return trim((string)$text->title);
            }
        }

        return $container->getTypeLabel();
    }

    /**
     * Published history + upcoming candidates for the Agenda source editor and
     * the plan index, with current per-event layout settings and media.
     *
     * @param array<string, mixed> $content
     * @return array<int, array<string, mixed>>
     */
    private static function eventEntries(Container $container, array $content): array
    {
        $selected = array_values(array_unique(array_filter(array_map(
            [EventTagService::class, 'resolveRootEventId'],
            GalleryPhotoService::sanitizeIds($content['event_ids'] ?? []),
        ))));
        $posterMap = CalendarEventService::posterMap();
        $reservedIds = array_map('intval', EventPublication::find()
            ->select('event_id')
            ->where([
                'container_id' => (int)$container->id,
                'state' => EventPublication::STATE_RESERVED,
            ])
            ->column());
        $changeSummary = $container->page !== null
            ? PageChangeService::containerChangeSummary($container->page, (int)$container->id)
            : [];
        $eventChanges = is_array($changeSummary['event_changes'] ?? null) ? $changeSummary['event_changes'] : [];

        $buildEntry = static function (array $event, string $kind) use ($posterMap, $selected, $reservedIds, $eventChanges): array {
            $rootId = (int)($event['root_event_id'] ?? $event['event_id'] ?? 0);
            $eventId = (int)($event['event_id'] ?? $rootId);
            $poster = $posterMap[$eventId] ?? $posterMap[$rootId] ?? [];
            $images = is_array($event['candidate_images'] ?? null) ? $event['candidate_images'] : [];
            $documents = is_array($event['candidate_documents'] ?? null) ? $event['candidate_documents'] : [];
            $imageIds = array_map('intval', array_column($images, 'id'));

            $fileId = (int)($event['illustration_file_id'] ?? 0);
            if ($fileId <= 0) {
                $fileId = (int)($poster['file_id'] ?? 0);
            }
            if ($fileId > 0 && !in_array($fileId, $imageIds, true)) {
                $fileId = 0;
            }

            $options = is_array($poster['presentation_options'] ?? null)
                ? $poster['presentation_options']
                : GalleryPresentation::defaultPresentationOptions();
            $isHistory = $kind === 'history';
            $isOrphan = $kind === 'orphan';
            $missing = $isHistory ? !empty($event['missing']) : $isOrphan;
            $tagged = $isHistory ? !empty($event['tagged']) : !$isOrphan;
            $pendingRemoval = $isHistory ? (!empty($event['pending_removal']) || !$tagged || $missing) : false;
            $canSelect = !$missing && (!$isHistory || $tagged);
            $title = trim((string)($event['title'] ?? ''));
            if ($title === '') {
                $title = 'Événement #' . $rootId;
            }
            $dateLine = trim(implode(' · ', array_filter([
                (string)($event['date_label'] ?? ''),
                (string)($event['time_label'] ?? ''),
            ])));
            if ($dateLine === '' && $isHistory) {
                $dateLine = CalendarEventService::historyDateLine($event);
            }

            return [
                'id' => $rootId,
                'event_id' => $eventId,
                'title' => $title,
                'date' => $dateLine,
                'location' => (string)($event['location'] ?? ''),
                'url' => (string)($event['url'] ?? ''),
                'selected' => $canSelect && in_array($rootId, $selected, true),
                'in_content' => in_array($rootId, $selected, true),
                'candidate' => $kind === 'candidate',
                'published' => $isHistory,
                'pending_removal' => $pendingRemoval,
                'missing' => $missing,
                'tagged' => $tagged,
                'cancelled' => !empty($event['cancelled']),
                'is_past' => $isHistory ? !empty($event['is_past']) : false,
                'reserved' => $kind === 'candidate' && in_array($rootId, $reservedIds, true),
                'changed_at' => ($isHistory && !$pendingRemoval) ? ($eventChanges[$rootId] ?? null) : null,
                'images' => $images,
                'documents' => $documents,
                'meta' => [
                    'presentation' => EventPoster::normalizePresentation($poster['presentation'] ?? ''),
                    'text_side' => GalleryPresentation::normalizeTextSide($poster['text_side'] ?? null),
                    'text_width' => GalleryPresentation::normalizeTextWidth($poster['text_width'] ?? null),
                    'presentation_options' => GalleryPresentation::normalizePresentationOptions($options),
                    'illustration_file_id' => $fileId,
                    'position' => EventPoster::normalizePosition($poster['position'] ?? EventPoster::POSITION_LEFT),
                    'show_gallery' => !empty($poster['show_gallery']) && $fileId > 0 && count($images) > 1 ? 1 : 0,
                    'show_files' => !empty($poster['show_files']) && count($documents) > 0 ? 1 : 0,
                ],
            ];
        };

        $entries = [];
        $seen = [];

        $history = CalendarEventService::publishedHistory((int)$container->id, $selected);
        foreach ($history as $item) {
            $rootId = (int)($item['root_event_id'] ?? $item['event_id'] ?? 0);
            if ($rootId <= 0 || isset($seen[$rootId])) {
                continue;
            }
            $entries[] = $buildEntry($item, 'history');
            $seen[$rootId] = true;
        }

        $candidates = CalendarEventService::upcoming([
            'limit' => 200,
            'days' => max(1, min(730, (int)($content['days'] ?? 365))),
            'show_cancelled' => !empty($content['show_cancelled']) ? 1 : 0,
            'event_ids' => $selected,
        ], true);
        foreach ($candidates as $candidate) {
            $rootId = (int)($candidate['root_event_id'] ?? $candidate['event_id'] ?? 0);
            if ($rootId <= 0 || isset($seen[$rootId])) {
                continue;
            }
            $entries[] = $buildEntry($candidate, 'candidate');
            $seen[$rootId] = true;
        }

        foreach ($selected as $rootId) {
            if (isset($seen[$rootId])) {
                continue;
            }
            $entries[] = $buildEntry([
                'root_event_id' => $rootId,
                'event_id' => $rootId,
                'title' => 'Événement #' . $rootId,
            ], 'orphan');
        }

        return $entries;
    }

    public static function glyph(string $type): string
    {
        switch ($type) {
            case Container::TYPE_GALLERY:
                return '▧';
            case Container::TYPE_EVENTS:
                return '◷';
            case Container::TYPE_MEMBERS:
                return '◎';
            case Container::TYPE_BLOG:
                return '▤';
            case Container::TYPE_EDITORIAL_TEXT:
                return '✎';
            default:
                return 'T';
        }
    }

    private static function widthLabel(string $width): string
    {
        return ['narrow' => 'Étroit', 'normal' => 'Normal', 'wide' => 'Large'][$width] ?? 'Normal';
    }

    private static function alignLabel(string $align): string
    {
        return $align === 'center' ? 'Centré' : 'À gauche';
    }
}
