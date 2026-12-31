<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\gallery_plus\models\Gallery;
use humhub\modules\gallery_plus\models\GalleryContributor;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\user\models\User;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberLink;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use humhub\modules\vitrine\models\MemberSeriesPhoto;
use humhub\modules\vitrine\Module;
use Yii;
use yii\helpers\Json;
use yii\web\UploadedFile;

/**
 * Business logic for the member showcase page and its validation workflow.
 */
class MemberService
{
    public const DEFAULT_VELLUM_DURATION_MS = 1100;
    public const MIN_VELLUM_DURATION_MS = 300;
    public const MAX_VELLUM_DURATION_MS = 3000;

    /**
     * Galleries the member owns or contributes to. A member may present photos
     * from these galleries even when another user is credited as the author.
     *
     * @return int[]
     */
    public static function accessibleGalleryIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $query = Gallery::find()
            ->alias('g')
            ->select('g.id')
            ->leftJoin(
                ['gc' => GalleryContributor::tableName()],
                'gc.gallery_id = g.id AND gc.user_id = ' . (int)$userId,
            )
            ->where(['or', ['g.created_by' => $userId], ['gc.user_id' => $userId]]);

        return array_map('intval', $query->column());
    }

    /**
     * @return GalleryImage[]
     */
    public static function taggedImageModels(int $userId, ?int $profileId = null): array
    {
        if ($userId <= 0) {
            return [];
        }

        $profileId = $profileId ?? (int)MemberProfile::find()
            ->select('id')
            ->where(['user_id' => $userId])
            ->scalar();

        $galleryIds = self::accessibleGalleryIds($userId);
        $ownerCondition = ['or', ['gi.created_by' => $userId]];
        if (!empty($galleryIds)) {
            $ownerCondition[] = ['gi.gallery_id' => $galleryIds];
        }

        $query = GalleryImage::find()
            ->alias('gi')
            ->with(['file', 'gallery', 'creator'])
            ->leftJoin(['mu' => MediaUsage::tableName()], 'mu.file_id = gi.file_id')
            ->where(['gi.is_vitrine' => 1])
            ->andWhere(['not', ['gi.file_id' => null]])
            ->andWhere($ownerCondition);

        if ($profileId > 0) {
            $query->andWhere([
                'or',
                ['mu.file_id' => null],
                [
                    'and',
                    ['mu.target_type' => MediaUsage::TARGET_MEMBER_PAGE],
                    ['mu.target_id' => $profileId],
                    ['mu.state' => [MediaUsage::STATE_RESERVED, MediaUsage::STATE_PUBLISHED]],
                ],
            ]);
        } else {
            $query->andWhere(['mu.file_id' => null]);
        }

        return $query
            ->orderBy(['gi.created_at' => SORT_DESC, 'gi.id' => SORT_DESC])
            ->all();
    }

    /**
     * All tagged photos belonging to a member's galleries, including those
     * already consumed and thus not selectable again.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function composerImagesForProfile(MemberProfile $profile, int $currentSeriesId = 0): array
    {
        $userId = (int)$profile->user_id;
        if ($userId <= 0) {
            return [];
        }

        $galleryIds = self::accessibleGalleryIds($userId);
        $ownerCondition = ['or', ['gi.created_by' => $userId]];
        if (!empty($galleryIds)) {
            $ownerCondition[] = ['gi.gallery_id' => $galleryIds];
        }

        $images = GalleryImage::find()
            ->alias('gi')
            ->with(['file', 'gallery', 'creator'])
            ->where(['gi.is_vitrine' => 1])
            ->andWhere(['not', ['gi.file_id' => null]])
            ->andWhere($ownerCondition)
            ->orderBy(['gi.created_at' => SORT_DESC, 'gi.id' => SORT_DESC])
            ->all();

        $entries = GalleryPhotoService::composerEntries(
            $images,
            MediaUsage::TARGET_MEMBER_PAGE,
            (int)$profile->id,
        );

        // Tell the editor when a selectable photo is already used by another
        // series of this member page (usage is shared at profile level).
        $seriesQuery = MemberSeriesPhoto::find()
            ->alias('msp')
            ->select(['msp.image_id', 'ms.title'])
            ->innerJoin(['ms' => MemberSeries::tableName()], 'ms.id = msp.series_id')
            ->where(['ms.profile_id' => (int)$profile->id])
            ->orderBy(['ms.sort_order' => SORT_ASC, 'ms.id' => SORT_ASC]);
        if ($currentSeriesId > 0) {
            $seriesQuery->andWhere(['<>', 'msp.series_id', $currentSeriesId]);
        }

        $seriesByImage = [];
        foreach ($seriesQuery->asArray()->all() as $row) {
            $imageId = (int)($row['image_id'] ?? 0);
            $seriesTitle = trim((string)($row['title'] ?? ''));
            if ($imageId <= 0 || $seriesTitle === '') {
                continue;
            }
            $seriesByImage[$imageId][$seriesTitle] = $seriesTitle;
        }

        foreach ($entries as &$entry) {
            $imageId = (int)($entry['id'] ?? 0);
            if (!empty($seriesByImage[$imageId])) {
                $entry['series_note'] = 'Déjà dans la série : ' . implode(' · ', array_values($seriesByImage[$imageId]));
            }
        }
        unset($entry);

        return $entries;
    }

    /**
     * @return int[]
     */
    public static function taggedImageIds(int $userId, ?int $profileId = null): array
    {
        return array_map(static function (GalleryImage $image): int {
            return (int)$image->id;
        }, self::taggedImageModels($userId, $profileId));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function taggedImages(int $userId, ?int $profileId = null): array
    {
        $result = [];

        foreach (self::taggedImageModels($userId, $profileId) as $image) {
            $data = GalleryPhotoService::toDisplayArray($image, true);
            $data['gallery'] = $data['gallery_title'];
            $data['author_id'] = (int)$image->created_by;
            $data['format'] = (string)($image->format ?? '');
            $data['color_mode'] = (int)$image->is_black_white === 1 ? 'bw' : 'color';
            $result[] = $data;
        }

        return $result;
    }

    public static function maxSeries(): int
    {
        $module = Yii::$app->getModule('vitrine');

        return $module instanceof Module
            ? $module->getMaxSeriesPerMember()
            : Module::DEFAULT_MAX_SERIES_PER_MEMBER;
    }

    public static function maxPhotosPerSeries(): int
    {
        $module = Yii::$app->getModule('vitrine');

        return $module instanceof Module
            ? $module->getMaxPhotosPerSeries()
            : Module::DEFAULT_MAX_PHOTOS_PER_SERIES;
    }

    /**
     * Curated background colours with automatically contrasted text.
     *
     * @return array<string, string>
     */
    public static function backgroundPalette(): array
    {
        return [
            '#f7f1e3' => 'Crème',
            '#e8f0e8' => 'Sauge',
            '#e6eef5' => 'Brume',
            '#f5e6df' => 'Rose poudré',
            '#efe7d6' => 'Sable',
            '#ede8f5' => 'Lavande',
            '#2f3e46' => 'Ardoise',
            '#3d2c2e' => 'Bordeaux',
            '#1f4e5f' => 'Bleu profond',
            '#5a4a3a' => 'Terre',
        ];
    }

    public static function normalizeColor($value): ?string
    {
        $color = strtolower(trim((string)$value));

        return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : null;
    }

    public static function contrastTextColor(?string $background): string
    {
        $color = self::normalizeColor($background);

        if ($color === null) {
            return '#111111';
        }

        $r = hexdec(substr($color, 1, 2));
        $g = hexdec(substr($color, 3, 2));
        $b = hexdec(substr($color, 5, 2));
        $brightness = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return $brightness > 145 ? '#111111' : '#ffffff';
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function seriesDisplayOptions(): array
    {
        return \humhub\modules\vitrine\components\GalleryPresentation::options();
    }

    public static function normalizeSeriesDisplay(?string $mode): string
    {
        return \humhub\modules\vitrine\components\GalleryPresentation::normalize((string)$mode, 'row');
    }

    public static function normalizeVellumDuration($value): int
    {
        $duration = (int)$value;

        if ($duration <= 0) {
            return self::DEFAULT_VELLUM_DURATION_MS;
        }

        return max(self::MIN_VELLUM_DURATION_MS, min(self::MAX_VELLUM_DURATION_MS, $duration));
    }

    public static function seriesDisplayLabel(?string $mode): string
    {
        $options = self::seriesDisplayOptions();
        $mode = \humhub\modules\vitrine\components\GalleryPresentation::normalize($mode, 'row');

        return $options[$mode]['label'] ?? 'Ligne classique';
    }

    public static function excerpt(string $text, int $limit = 190): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));

        if ($text === '') {
            return '';
        }

        if (mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $limit, 'UTF-8')) . '…';
    }

    /**
     * Links and social badges of a member block, shared by the full block
     * and the dedicated member page.
     *
     * @param array<string, mixed> $member
     * @return array<int, array<string, string>>
     */
    /**
     * Standard link fields available in HumHub's user profile.
     *
     * @return array<string, array<string, string>>
     */
    public static function standardLinkDefinitions(): array
    {
        return [
            'website' => [
                'field' => 'url',
                'label' => 'Site web',
                'icon' => '<svg class="vt-member-link__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.2 2.3 3.4 5.2 3.4 8.5s-1.2 6.2-3.4 8.5c-2.2-2.3-3.4-5.2-3.4-8.5S9.8 5.8 12 3.5z"/></svg>',
            ],
            'facebook' => ['field' => 'url_facebook', 'label' => 'Facebook', 'mark' => 'f'],
            'linkedin' => ['field' => 'url_linkedin', 'label' => 'LinkedIn', 'mark' => 'in'],
            'instagram' => ['field' => 'url_instagram', 'label' => 'Instagram', 'mark' => 'IG'],
            'xing' => ['field' => 'url_xing', 'label' => 'Xing', 'mark' => 'X'],
            'youtube' => ['field' => 'url_youtube', 'label' => 'YouTube', 'mark' => 'YT'],
            'vimeo' => ['field' => 'url_vimeo', 'label' => 'Vimeo', 'mark' => 'V'],
            'tiktok' => ['field' => 'url_tiktok', 'label' => 'TikTok', 'mark' => 'TT'],
            'twitter' => ['field' => 'url_twitter', 'label' => 'Twitter', 'mark' => 'X'],
            'mastodon' => ['field' => 'url_mastodon', 'label' => 'Mastodon', 'mark' => 'M'],
        ];
    }

    /**
     * Standard links read from the linked HumHub user profile.
     *
     * @return array<int, array<string, string>>
     */
    public static function standardLinksForUser(?User $user): array
    {
        $profile = $user !== null ? $user->profile : null;
        if ($profile === null) {
            return [];
        }

        $links = [];
        foreach (self::standardLinkDefinitions() as $key => $definition) {
            $field = (string)$definition['field'];
            $raw = trim((string)($profile->$field ?? ''));
            if ($raw === '') {
                continue;
            }
            $url = self::normalizeStandardLinkUrl($key, $raw);
            if ($url === null) {
                continue;
            }
            $link = [
                'key' => $key,
                'label' => (string)$definition['label'],
                'url' => $url,
            ];
            if (isset($definition['mark'])) {
                $link['mark'] = (string)$definition['mark'];
            } elseif (isset($definition['icon'])) {
                $link['icon'] = (string)$definition['icon'];
            }
            $links[] = $link;
        }

        return $links;
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function extraLinksForProfile(MemberProfile $profile): array
    {
        $profileId = (int)$profile->id;
        if ($profileId <= 0) {
            return [];
        }

        $rows = MemberLink::find()
            ->where(['profile_id' => $profileId])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $links = [];
        foreach ($rows as $row) {
            $label = trim((string)$row->label);
            $url = trim((string)$row->url);
            if ($label === '' || $url === '' || !preg_match('~^https?://~i', $url)) {
                continue;
            }
            $links[] = [
                'key' => 'link-' . (int)$row->id,
                'label' => $label,
                'url' => $url,
                'mark' => mb_strtoupper(mb_substr($label, 0, 2, 'UTF-8'), 'UTF-8'),
            ];
        }

        return $links;
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function memberLinks(MemberProfile $profile): array
    {
        return self::mergeLinks(array_merge(
            self::standardLinksForUser($profile->user),
            self::extraLinksForProfile($profile),
        ));
    }

    /**
     * Deduplicate links by URL while preserving display order.
     *
     * @param array<int, array<string, mixed>> $links
     * @return array<int, array<string, string>>
     */
    public static function mergeLinks(array $links): array
    {
        $merged = [];
        $seen = [];

        foreach ($links as $link) {
            if (!is_array($link)) {
                continue;
            }
            $url = trim((string)($link['url'] ?? ''));
            if ($url === '' || !preg_match('~^https?://~i', $url)) {
                continue;
            }
            $key = self::linkDedupeKey($url);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $link;
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<int, array<string, string>>
     */
    public static function linksFromSnapshot(array $snapshot): array
    {
        if (isset($snapshot['links']) && is_array($snapshot['links'])) {
            return self::mergeLinks($snapshot['links']);
        }

        return self::legacyLinksFromArray($snapshot);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function profileLinks(array $member): array
    {
        if (isset($member['links']) && is_array($member['links'])) {
            return self::mergeLinks($member['links']);
        }

        return self::legacyLinksFromArray($member);
    }

    /**
     * Compatibility with snapshots created before links were stored as a list.
     *
     * @param array<string, mixed> $data
     * @return array<int, array<string, string>>
     */
    private static function legacyLinksFromArray(array $data): array
    {
        $links = [];
        $website = trim((string)($data['website'] ?? ''));
        if ($website !== '' && preg_match('~^https?://~i', $website)) {
            $definition = self::standardLinkDefinitions()['website'];
            $links[] = [
                'key' => 'website',
                'label' => 'Site web',
                'url' => $website,
                'icon' => $definition['icon'],
            ];
        }

        foreach (['facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'behance' => 'Behance', 'flickr' => 'Flickr'] as $key => $label) {
            $url = trim((string)($data[$key] ?? ''));
            if ($url === '' || !preg_match('~^https?://~i', $url)) {
                continue;
            }
            $links[] = [
                'key' => $key,
                'label' => $label,
                'url' => $url,
                'mark' => $key === 'behance' ? 'Be' : ($key === 'flickr' ? 'fl' : mb_substr($key, 0, 2)),
            ];
        }

        return self::mergeLinks($links);
    }

    /**
     * @param mixed $rawLinks
     * @param string[] $reservedUrls
     * @return array{0: array<int, array{label: string, url: string}>, 1: string[]}
     */
    public static function normalizeExtraLinks($rawLinks, array $reservedUrls = []): array
    {
        $links = [];
        $errors = [];
        $seen = [];

        foreach ((array)$rawLinks as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $label = trim((string)($raw['label'] ?? ''));
            $urlRaw = trim((string)($raw['url'] ?? ''));
            if ($label === '' && $urlRaw === '') {
                continue;
            }
            if ($label === '') {
                $errors[] = 'Indiquez un intitulé pour chaque lien supplémentaire.';
                continue;
            }
            if (mb_strlen($label, 'UTF-8') > MemberLink::MAX_LABEL_LENGTH) {
                $errors[] = 'L’intitulé du lien « ' . mb_substr($label, 0, 40, 'UTF-8') . '… » est trop long.';
                continue;
            }
            $url = self::normalizeExtraLinkUrl($urlRaw);
            if ($url === null || mb_strlen($url, 'UTF-8') > MemberLink::MAX_URL_LENGTH) {
                $errors[] = 'L’adresse du lien « ' . $label . ' » est invalide (http ou https attendu).';
                continue;
            }
            $key = self::linkDedupeKey($url);
            if (isset($seen[$key])) {
                $errors[] = 'Le lien « ' . $label . ' » est déjà présent.';
                continue;
            }
            $seen[$key] = $label;
            $links[] = ['label' => $label, 'url' => $url];
        }

        $reserved = [];
        foreach ($reservedUrls as $reservedUrl) {
            $reservedUrl = trim((string)$reservedUrl);
            if ($reservedUrl !== '') {
                $reserved[self::linkDedupeKey($reservedUrl)] = true;
            }
        }
        $filteredLinks = [];
        foreach ($links as $link) {
            if (isset($reserved[self::linkDedupeKey($link['url'])])) {
                $errors[] = 'Le lien « ' . $link['label'] . ' » est déjà renseigné dans votre profil HumHub.';
                continue;
            }
            $filteredLinks[] = $link;
        }

        return [$filteredLinks, array_values(array_unique($errors))];
    }

    private static function normalizeExtraLinkUrl(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }
        if (!preg_match('~^https?://~i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $value : null;
    }

    private static function normalizeStandardLinkUrl(string $key, string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $value)) {
            return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : null;
        }

        if ($key === 'website' || strpos($value, '.') !== false) {
            $url = 'https://' . ltrim($value, '/');
            return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
        }

        $handle = ltrim($value, '@');
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $handle)) {
            return null;
        }

        $bases = [
            'facebook' => 'https://www.facebook.com/',
            'linkedin' => 'https://www.linkedin.com/in/',
            'instagram' => 'https://www.instagram.com/',
            'xing' => 'https://www.xing.com/profile/',
            'youtube' => 'https://www.youtube.com/@',
            'vimeo' => 'https://vimeo.com/',
            'tiktok' => 'https://www.tiktok.com/@',
            'twitter' => 'https://twitter.com/',
        ];

        return isset($bases[$key]) ? $bases[$key] . rawurlencode($handle) : null;
    }

    private static function linkDedupeKey(string $url): string
    {
        $key = strtolower(trim($url));
        $key = preg_replace('~^https?://(www\.)?~i', '', $key) ?? $key;

        return rtrim($key, '/');
    }

    public static function ensureProfileSlug(MemberProfile $profile): string
    {
        $existing = trim((string)$profile->slug);
        if ($existing !== '') {
            return $existing;
        }

        $base = self::slugifyProfileName(trim((string)$profile->first_name . ' ' . (string)$profile->last_name));
        if ($base === '') {
            $base = 'membre-' . (int)$profile->id;
        }
        if (strlen($base) > 140) {
            $base = rtrim(substr($base, 0, 140), '-');
        }

        $slug = $base;
        $suffix = 2;
        while (MemberProfile::find()
            ->where(['slug' => $slug])
            ->andWhere(['<>', 'id', (int)$profile->id])
            ->exists()) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        $profile->slug = $slug;

        return $slug;
    }

    private static function slugifyProfileName(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $value = strtr($value, [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'Æ' => 'AE', 'æ' => 'ae',
            'Ç' => 'C', 'ç' => 'c',
            'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'Ñ' => 'N', 'ñ' => 'n',
            'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
            'Œ' => 'OE', 'œ' => 'oe',
            'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ý' => 'Y', 'Ÿ' => 'Y', 'ý' => 'y', 'ÿ' => 'y',
            'ß' => 'ss',
        ]);
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value);

        return trim((string)$value, '-');
    }

    /**
     * @return string[] Errors
     */
    public static function updateAppearance(MemberProfile $profile, array $data): array
    {
        $oldValues = [
            (string)$profile->background_color,
            (int)$profile->veil_enabled,
            (int)$profile->vellum_duration_ms,
        ];

        $rawColor = trim((string)($data['background_color'] ?? ''));
        $profile->background_color = $rawColor === '' ? null : strtolower($rawColor);
        $profile->veil_enabled = !empty($data['veil_enabled']) ? 1 : 0;
        $rawDuration = trim((string)($data['vellum_duration_ms'] ?? ''));
        $profile->vellum_duration_ms = $rawDuration === ''
            ? self::DEFAULT_VELLUM_DURATION_MS
            : (int)$rawDuration;

        if (!$profile->validate()) {
            return [self::firstModelError($profile) ?: 'Apparence invalide.'];
        }

        $newValues = [
            (string)$profile->background_color,
            (int)$profile->veil_enabled,
            (int)$profile->vellum_duration_ms,
        ];

        if ($oldValues !== $newValues) {
            $profile->markDraftAfterEdit();
        }

        $profile->save(false);

        return [];
    }

    /**
     * @return string[]
     */
    public static function validateProfileForSubmission(MemberProfile $profile): array
    {
        $errors = [];
        $maxSeries = self::maxSeries();
        $maxPhotos = self::maxPhotosPerSeries();

        if (trim((string)$profile->first_name) === '') {
            $errors[] = 'Le prénom est obligatoire.';
        }

        if (trim((string)$profile->last_name) === '') {
            $errors[] = 'Le nom est obligatoire.';
        }

        if (mb_strlen(trim((string)$profile->bio), 'UTF-8') > 4000) {
            $errors[] = 'La présentation est trop longue (4000 caractères maximum).';
        }

        $portraitFileId = (int)$profile->portrait_file_id;

        if ($portraitFileId <= 0) {
            $errors[] = 'Ajoutez une photo d’identité.';
        } elseif (File::findOne($portraitFileId) === null) {
            $errors[] = 'La photo d’identité est introuvable, ajoutez-la à nouveau.';
        }

        $allowedImages = array_flip(self::taggedImageIds((int)$profile->user_id));
        $seriesList = $profile->getSeries()->with('photos')->all();

        if (count($seriesList) < 1) {
            $errors[] = 'Ajoutez au moins une série photographique.';
        } elseif (count($seriesList) > $maxSeries) {
            $errors[] = 'Vous ne pouvez pas présenter plus de ' . $maxSeries . ' séries.';
        }

        foreach ($seriesList as $index => $series) {
            $number = $index + 1;
            $title = trim((string)$series->title);

            if ($title === '') {
                $errors[] = 'La série ' . $number . ' doit avoir un titre.';
            } elseif (mb_strlen($title, 'UTF-8') > 255) {
                $errors[] = 'Le titre de la série ' . $number . ' est trop long.';
            }

            $photos = $series->photos;
            $count = count($photos);

            if (mb_strlen(trim((string)$series->intro), 'UTF-8') > 1000) {
                $errors[] = 'L’introduction de la série « ' . $title . ' » est trop longue (1000 caractères maximum).';
            }

            if ($count < 1) {
                $errors[] = 'La série « ' . $title . ' » doit contenir au moins une photo.';
            } elseif ($count > $maxPhotos) {
                $errors[] = 'La série « ' . $title . ' » contient plus de ' . $maxPhotos . ' photos.';
            }

            foreach ($photos as $photo) {
                if (!isset($allowedImages[(int)$photo->image_id])) {
                    $errors[] = 'La série « ' . $title . ' » contient une photo qui n’est plus proposée pour la Vitrine ou qui ne vous appartient plus.';
                    break;
                }
            }
        }

        return $errors;
    }

    public static function buildSnapshot(MemberProfile $profile): array
    {
        $seriesData = [];

        foreach ($profile->getSeries()->with('photos')->all() as $series) {
            $imageIds = [];

            foreach ($series->photos as $photo) {
                $imageIds[] = (int)$photo->image_id;
            }

            $effectiveMode = self::normalizeSeriesDisplay((string)($series->display_mode ?? ''));
            $coverImageId = (int)$series->cover_image_id;
            if ($coverImageId <= 0 || !in_array($coverImageId, $imageIds, true)) {
                $coverImageId = 0;
            }

            $seriesData[] = [
                'series_id' => (int)$series->id,
                'title' => trim((string)$series->title),
                'intro' => trim((string)$series->intro),
                'display_mode' => $effectiveMode,
                'text_side' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($series->text_side ?? null),
                'text_width' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($series->text_width ?? null),
                'presentation_options' => \humhub\modules\vitrine\components\GalleryPresentation::decodePresentationOptions($series->presentation_options ?? null),
                'cover_image_id' => $coverImageId > 0 ? $coverImageId : null,
                'image_ids' => $imageIds,
            ];
        }

        return [
            'slug' => trim((string)$profile->slug),
            'first_name' => trim((string)$profile->first_name),
            'last_name' => trim((string)$profile->last_name),
            'bio' => trim((string)$profile->bio),
            'links' => self::memberLinks($profile),
            'background_color' => self::normalizeColor($profile->background_color),
            'veil_enabled' => (bool)$profile->veil_enabled,
            'vellum_duration_ms' => self::normalizeVellumDuration($profile->vellum_duration_ms),
            'portrait_file_id' => (int)$profile->portrait_file_id > 0 ? (int)$profile->portrait_file_id : null,
            'series' => $seriesData,
        ];
    }

    /**
     * Short human summary of a published snapshot, used in the version history.
     *
     * @return array{series: int, photos: int, has_bio: bool, has_portrait: bool, links: int}
     */
    public static function presentationSummary(MemberPresentation $presentation): array
    {
        $snapshot = $presentation->getDecodedSnapshot();
        $series = is_array($snapshot['series'] ?? null) ? $snapshot['series'] : [];
        $photos = 0;

        foreach ($series as $row) {
            if (is_array($row)) {
                $photos += count(GalleryPhotoService::sanitizeIds((array)($row['image_ids'] ?? [])));
            }
        }

        return [
            'series' => count($series),
            'photos' => $photos,
            'has_bio' => trim((string)($snapshot['bio'] ?? '')) !== '',
            'has_portrait' => (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0) > 0,
            'links' => count(self::linksFromSnapshot($snapshot)),
        ];
    }

    /**
     * Copy a published snapshot back into the draft (profile, appearance and
     * series). Published presentations are never modified; publishing again is
     * required to apply the restored draft on the public site.
     *
     * @return string[] Errors (the restorable parts are still applied)
     */
    public static function restorePresentation(MemberProfile $profile, MemberPresentation $presentation): array
    {
        if ((int)$presentation->profile_id !== (int)$profile->id) {
            return ['Cette version n’appartient pas à ce membre.'];
        }

        $snapshot = $presentation->getDecodedSnapshot();
        if (empty($snapshot)) {
            return ['Cette version est illisible.'];
        }

        $snapshotSeries = [];
        foreach ((array)($snapshot['series'] ?? []) as $row) {
            if (is_array($row)) {
                $snapshotSeries[] = $row;
            }
        }
        if (count($snapshotSeries) > self::maxSeries()) {
            return ['Cette version contient plus de séries que la limite actuelle.'];
        }

        $reservedUrls = array_map(
            static fn (array $link): string => (string)($link['url'] ?? ''),
            self::standardLinksForUser($profile->user),
        );
        [$extraLinks, $linkErrors] = self::normalizeExtraLinks(self::linksFromSnapshot($snapshot), $reservedUrls);
        if (!empty($linkErrors)) {
            return $linkErrors;
        }

        $before = self::draftFingerprint($profile);
        $errors = [];

        $keepIds = [];
        foreach ($snapshotSeries as $row) {
            $seriesId = (int)($row['series_id'] ?? 0);
            if ($seriesId > 0) {
                $keepIds[$seriesId] = true;
            }
        }
        foreach ($profile->getSeries()->with('photos')->all() as $current) {
            if (!isset($keepIds[(int)$current->id])) {
                if (!self::deleteSeries($profile, $current)) {
                    $errors[] = 'Impossible de retirer la série « ' . (string)$current->title . ' ».';
                }
            }
        }
        if (!empty($errors)) {
            return $errors;
        }

        foreach ($snapshotSeries as $index => $row) {
            $seriesId = (int)($row['series_id'] ?? 0);
            $target = null;
            if ($seriesId > 0) {
                foreach ($profile->getSeries()->all() as $candidate) {
                    if ((int)$candidate->id === $seriesId) {
                        $target = $candidate;
                        break;
                    }
                }
            }
            $rowErrors = self::saveSeries(
                $profile,
                $target,
                (string)($row['title'] ?? ''),
                GalleryPhotoService::sanitizeIds((array)($row['image_ids'] ?? [])),
                (string)($row['display_mode'] ?? 'row'),
                (string)($row['intro'] ?? ''),
                !empty($row['cover_image_id']) ? (int)$row['cover_image_id'] : null,
                (string)($row['text_side'] ?? 'left'),
                (int)($row['text_width'] ?? GalleryPresentation::DEFAULT_TEXT_WIDTH),
                (array)($row['presentation_options'] ?? []),
                $index,
            );
            if (!empty($rowErrors)) {
                $errors[] = 'Série « ' . (string)($row['title'] ?? '') . ' » : ' . implode(' ', $rowErrors);
            }
        }

        $profile->first_name = trim((string)($snapshot['first_name'] ?? ''));
        $profile->last_name = trim((string)($snapshot['last_name'] ?? ''));
        $profile->bio = trim((string)($snapshot['bio'] ?? ''));
        $portraitFileId = (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0);
        $profile->portrait_file_id = ($portraitFileId > 0 && File::find()->where(['id' => $portraitFileId])->exists())
            ? $portraitFileId
            : null;
        $profile->background_color = self::normalizeColor($snapshot['background_color'] ?? null);
        $profile->veil_enabled = !empty($snapshot['veil_enabled']) ? 1 : 0;
        $profile->vellum_duration_ms = self::normalizeVellumDuration($snapshot['vellum_duration_ms'] ?? null);

        if ($profile->validate()) {
            $profile->save(false);
        } else {
            $errors[] = self::firstModelError($profile) ?: 'Profil invalide.';
        }
        self::replaceExtraLinks($profile, $extraLinks);

        if ($before !== self::draftFingerprint($profile)) {
            $profile->markDraftAfterEdit();
            $profile->save(false);
        }

        return array_values(array_unique($errors));
    }

    /**
     * Stable representation of the editable draft, used to detect real changes.
     */
    private static function draftFingerprint(MemberProfile $profile): string
    {
        $series = [];
        foreach ($profile->getSeries()->with('photos')->all() as $row) {
            $ids = [];
            foreach ($row->photos as $photo) {
                $ids[] = (int)$photo->image_id;
            }
            $series[] = [
                'id' => (int)$row->id,
                'sort_order' => (int)$row->sort_order,
                'title' => (string)$row->title,
                'intro' => (string)$row->intro,
                'display_mode' => (string)$row->display_mode,
                'text_side' => (string)$row->text_side,
                'text_width' => (int)$row->text_width,
                'presentation_options' => (string)$row->presentation_options,
                'cover_image_id' => (int)$row->cover_image_id,
                'image_ids' => $ids,
            ];
        }
        usort($series, static fn (array $a, array $b): int => [$a['sort_order'], $a['id']] <=> [$b['sort_order'], $b['id']]);

        return Json::encode([
            'first_name' => trim((string)$profile->first_name),
            'last_name' => trim((string)$profile->last_name),
            'bio' => trim((string)$profile->bio),
            'portrait_file_id' => (int)$profile->portrait_file_id,
            'background_color' => (string)$profile->background_color,
            'veil_enabled' => (int)$profile->veil_enabled,
            'vellum_duration_ms' => (int)$profile->vellum_duration_ms,
            'links' => self::extraLinksSignature($profile),
            'series' => $series,
        ]);
    }

    public static function approve(MemberProfile $profile, int $adminId): MemberPresentation
    {
        if (trim((string)$profile->slug) === '') {
            self::ensureProfileSlug($profile);
        }

        $errors = self::validateProfileForSubmission($profile);

        if (!empty($errors)) {
            throw new \RuntimeException(implode(' ', $errors));
        }

        $snapshot = self::buildSnapshot($profile);
        $fileIds = [];
        foreach ((array)($snapshot['series'] ?? []) as $series) {
            foreach (MediaUsageService::imageFileIds((array)($series['image_ids'] ?? [])) as $fileId) {
                $fileIds[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
        }
        $fileIds = array_values(array_unique(array_map('intval', array_keys($fileIds))));
        $usageErrors = [];
        MediaUsageService::validateAvailability(
            $fileIds,
            MediaUsage::TARGET_MEMBER_PAGE,
            (int)$profile->id,
        );
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $presentation = new MemberPresentation();
            $presentation->profile_id = (int)$profile->id;
            $presentation->portrait_file_id = $snapshot['portrait_file_id'];
            $presentation->snapshot_json = Json::encode($snapshot, JSON_UNESCAPED_UNICODE);
            $presentation->created_by = $adminId ?: null;
            $presentation->save(false);

            $origins = [];
            foreach ($fileIds as $fileId) {
                $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
            MediaUsageService::publishTarget(
                MediaUsage::TARGET_MEMBER_PAGE,
                (int)$profile->id,
                $fileIds,
                $origins,
                MediaUsageService::targetLabel(MediaUsage::TARGET_MEMBER_PAGE, (int)$profile->id),
                $adminId,
                $usageErrors,
            );
            if (!empty($usageErrors)) {
                throw new \RuntimeException(implode(' ', $usageErrors));
            }

            $profile->status = MemberProfile::STATUS_APPROVED;
            $profile->rejection_reason = null;
            $profile->approved_at = date('Y-m-d H:i:s');
            $profile->approved_by = $adminId ?: null;
            $profile->save(false);

            $transaction->commit();

            return $presentation;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }
    }

    public static function reject(MemberProfile $profile, string $reason): void
    {
        $profile->status = MemberProfile::STATUS_REJECTED;
        $profile->rejection_reason = mb_substr(trim($reason), 0, 500, 'UTF-8');
        $profile->save(false);
    }

    /**
     * Latest presentation per profile (the one shown on the public site).
     *
     * @return MemberPresentation[]
     */
    public static function currentPresentations(): array
    {
        $maxIds = MemberPresentation::find()
            ->select('MAX(id)')
            ->groupBy('profile_id')
            ->column();

        if (empty($maxIds)) {
            return [];
        }

        return MemberPresentation::find()
            ->where(['id' => array_map('intval', $maxIds)])
            ->with('profile')
            ->all();
    }

    /**
     * @return array<int, array{profile: MemberProfile, presentation: MemberPresentation}>
     */
    public static function publishedProfilePresentations(bool $alphabetical = false): array
    {
        $items = [];

        foreach (self::currentPresentations() as $presentation) {
            $profile = $presentation->profile;

            if ($profile === null) {
                continue;
            }

            $items[] = [
                'profile' => $profile,
                'presentation' => $presentation,
            ];
        }

        usort($items, [self::class, $alphabetical ? 'comparePublishedIdentity' : 'comparePublishedItems']);

        return $items;
    }

    /**
     * Public identity of a published presentation, based on its snapshot
     * (and the profile as a fallback for old snapshots).
     *
     * @param array{profile: MemberProfile, presentation: MemberPresentation} $item
     * @return array{profile_id: int, slug: string, first_name: string, last_name: string, name: string}
     */
    private static function publishedIdentity(array $item): array
    {
        $profile = $item['profile'];
        $presentation = $item['presentation'];
        $snapshot = $presentation instanceof MemberPresentation ? $presentation->getDecodedSnapshot() : [];
        $firstName = trim((string)($snapshot['first_name'] ?? ''));
        $lastName = trim((string)($snapshot['last_name'] ?? ''));

        if ($firstName === '' && $lastName === '') {
            $firstName = trim((string)$profile->first_name);
            $lastName = trim((string)$profile->last_name);
        }

        $name = trim($firstName . ' ' . $lastName);
        $slug = trim((string)$profile->slug);

        if ($name === '') {
            $name = $slug !== '' ? $slug : 'Membre #' . (int)$profile->id;
        }

        return [
            'profile_id' => (int)$profile->id,
            'slug' => $slug,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => $name,
        ];
    }

    private static function comparePublishedIdentity(array $a, array $b): int
    {
        $identityA = self::publishedIdentity($a);
        $identityB = self::publishedIdentity($b);

        return self::compareMemberNames(
            $identityA['last_name'],
            $identityA['first_name'],
            $identityA['name'],
            $identityA['profile_id'],
            $identityB['last_name'],
            $identityB['first_name'],
            $identityB['name'],
            $identityB['profile_id'],
        );
    }

    /**
     * Alphabetical order used by the public member list: last name, then first
     * name, then display name and profile id. Empty last names go last.
     */
    private static function compareMemberNames(
        string $lastA,
        string $firstA,
        string $nameA,
        int $idA,
        string $lastB,
        string $firstB,
        string $nameB,
        int $idB,
    ): int {
        $lastA = trim($lastA);
        $lastB = trim($lastB);

        if ($lastA === '' || $lastB === '') {
            if ($lastA !== $lastB) {
                return $lastA === '' ? 1 : -1;
            }
        } else {
            $cmp = self::compareText($lastA, $lastB);
            if ($cmp !== 0) {
                return $cmp;
            }
        }

        $cmp = self::compareText(trim($firstA), trim($firstB));
        if ($cmp !== 0) {
            return $cmp;
        }

        $cmp = self::compareText(trim($nameA), trim($nameB));
        if ($cmp !== 0) {
            return $cmp;
        }

        return $idA <=> $idB;
    }

    private static function comparePublishedItems(array $a, array $b): int
    {
        $profileA = $a['profile'];
        $profileB = $b['profile'];
        $sortA = $profileA->sort_order;
        $sortB = $profileB->sort_order;
        $nullA = $sortA === null;
        $nullB = $sortB === null;

        if ($nullA !== $nullB) {
            return $nullA ? 1 : -1;
        }

        if (!$nullA && (int)$sortA !== (int)$sortB) {
            return (int)$sortA <=> (int)$sortB;
        }

        $cmp = self::compareText((string)$profileA->last_name, (string)$profileB->last_name);

        if ($cmp !== 0) {
            return $cmp;
        }

        $cmp = self::compareText((string)$profileA->first_name, (string)$profileB->first_name);

        if ($cmp !== 0) {
            return $cmp;
        }

        return (int)$profileA->id <=> (int)$profileB->id;
    }

    private static function compareText(string $a, string $b): int
    {
        if (class_exists(\Collator::class)) {
            $collator = new \Collator(Yii::$app->language);

            return $collator->compare($a, $b);
        }

        return strcasecmp($a, $b);
    }

    /**
     * Resolve the email address of a published member from the published
     * presentation, for server-side contact delivery only.
     *
     * @return array{slug: string, name: string, email: string}|null
     */
    public static function contactEmailForProfile(MemberProfile $profile): ?string
    {
        $email = trim((string)($profile->user->email ?? ''));

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }

    public static function publishedContactRecipient(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            return null;
        }

        foreach (self::publishedProfilePresentations() as $item) {
            $profile = $item['profile'];
            if (strtolower(trim((string)$profile->slug)) !== $slug) {
                continue;
            }

            $snapshot = $item['presentation']->getDecodedSnapshot();
            $email = self::contactEmailForProfile($profile);
            if ($email === null) {
                return null;
            }

            $firstName = trim((string)($snapshot['first_name'] ?? ''));
            $lastName = trim((string)($snapshot['last_name'] ?? ''));
            $name = trim($firstName . ' ' . $lastName);
            if ($name === '') {
                $name = trim((string)$profile->first_name . ' ' . (string)$profile->last_name);
            }

            return [
                'slug' => $slug,
                'name' => $name,
                'email' => $email,
            ];
        }

        return null;
    }

    /**
     * Lightweight alphabetical directory of published members (last name, then
     * first name) used by the public ribbon and the builder index.
     *
     * @return array<int, array{profile_id: int, slug: string, first_name: string, last_name: string, name: string}>
     */
    public static function publishedMemberDirectory(): array
    {
        $items = [];

        foreach (self::publishedProfilePresentations(true) as $item) {
            $items[] = self::publishedIdentity($item);
        }

        return $items;
    }

    /**
     * Lightweight alphabetical list of published member names for the ribbon.
     *
     * @return array<int, array{slug: string, name: string}>
     */
    public static function publishedMemberNames(): array
    {
        $items = [];

        foreach (self::publishedMemberDirectory() as $member) {
            if ($member['slug'] === '') {
                continue;
            }

            $items[] = [
                'slug' => $member['slug'],
                'name' => $member['name'],
            ];
        }

        return $items;
    }

    /**
     * Lightweight cards for the "Nos membres" index. Only cover images are
     * fetched; the remaining photos are loaded on the dedicated member page.
     * Cards are ordered alphabetically (last name, then first name), matching
     * the public "Nos membres" page and the builder's member index.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publishedMemberCards(bool $publicMedia = true): array
    {
        $cards = [];
        $coverIds = [];

        foreach (self::publishedProfilePresentations(true) as $item) {
            $profile = $item['profile'];
            $presentation = $item['presentation'];
            $snapshot = $presentation->getDecodedSnapshot();
            $firstName = trim((string)($snapshot['first_name'] ?? ''));
            $lastName = trim((string)($snapshot['last_name'] ?? ''));
            $bio = trim((string)($snapshot['bio'] ?? ''));
            $backgroundColor = self::normalizeColor($snapshot['background_color'] ?? null);
            $portraitFileId = (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0);
            $seriesCards = [];

            foreach ((array)($snapshot['series'] ?? []) as $index => $series) {
                $imageIds = GalleryPhotoService::sanitizeIds((array)($series['image_ids'] ?? []));
                $seriesId = (int)($series['series_id'] ?? 0);
                $key = $seriesId > 0 ? (string)$seriesId : 's' . ((int)$index + 1);
                $coverId = (int)($series['cover_image_id'] ?? 0);
                if ($coverId <= 0 || !in_array($coverId, $imageIds, true)) {
                    $coverId = $imageIds[0] ?? 0;
                }
                if ($coverId > 0) {
                    $coverIds[$coverId] = true;
                }

                $intro = trim((string)($series['intro'] ?? ''));
                $seriesCards[] = [
                    'key' => $key,
                    'series_id' => $seriesId,
                    'title' => trim((string)($series['title'] ?? '')),
                    'intro' => $intro,
                    'intro_excerpt' => self::excerpt($intro, 130),
                    'display_mode' => \humhub\modules\vitrine\components\GalleryPresentation::normalize($series['display_mode'] ?? 'row', 'row'),
                    'text_side' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($series['text_side'] ?? null),
                    'text_width' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($series['text_width'] ?? null),
                    'presentation_options' => \humhub\modules\vitrine\components\GalleryPresentation::decodePresentationOptions($series['presentation_options'] ?? null),
                    'photo_count' => count($imageIds),
                    'cover_image_id' => $coverId > 0 ? $coverId : null,
                    'cover' => null,
                ];
            }

            $cards[] = [
                'profile_id' => (int)$profile->id,
                'slug' => trim((string)$profile->slug),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'display_name' => trim($firstName . ' ' . $lastName),
                'bio_excerpt' => self::excerpt($bio, 190),
                'portrait_url' => GalleryPhotoService::portraitUrl($portraitFileId ?: null, 240),
                'background_color' => $backgroundColor,
                'text_color' => self::contrastTextColor($backgroundColor),
                'series' => $seriesCards,
            ];
        }

        if (!empty($coverIds)) {
            $coverImages = [];
            foreach (GalleryPhotoService::coverImagesByIds(
                array_keys($coverIds),
                $publicMedia,
                ImageVariant::WIDTH_GRID,
                MediaUsage::TARGET_MEMBER_PAGE,
                null,
                true,
            ) as $image) {
                $coverImages[(int)$image['id']] = $image;
            }

            // A cover is shown only for the member profile that currently owns
            // its published usage (legacy duplicate leaks are hidden).
            $coverFileMap = MediaUsageService::imageFileMap(array_keys($coverImages));
            $coverUsages = MediaUsageService::usageMapForFiles(array_values($coverFileMap));

            foreach ($cards as &$card) {
                $profileId = (int)($card['profile_id'] ?? 0);
                foreach ($card['series'] as &$seriesCard) {
                    $coverId = (int)($seriesCard['cover_image_id'] ?? 0);
                    if ($coverId <= 0 || !isset($coverImages[$coverId])) {
                        continue;
                    }
                    $fileId = (int)($coverFileMap[$coverId] ?? 0);
                    $usage = $coverUsages[$fileId] ?? null;
                    if ($usage !== null
                        && $usage['state'] === MediaUsage::STATE_PUBLISHED
                        && $usage['target_type'] === MediaUsage::TARGET_MEMBER_PAGE
                        && (int)$usage['target_id'] === $profileId) {
                        $seriesCard['cover'] = $coverImages[$coverId];
                    }
                }
                unset($seriesCard);
            }
            unset($card);
        }

        return $cards;
    }

    /**
     * @return array<string, mixed>
     */
    public static function presentationToBlock(MemberPresentation $presentation, bool $publicMedia = true): array
    {
        $snapshot = $presentation->getDecodedSnapshot();
        $firstName = trim((string)($snapshot['first_name'] ?? ''));
        $lastName = trim((string)($snapshot['last_name'] ?? ''));
        $slug = trim((string)($snapshot['slug'] ?? ''));
        if ($slug === '' && $presentation->profile !== null) {
            $slug = trim((string)$presentation->profile->slug);
        }
        $seriesBlocks = [];

        $profileId = (int)$presentation->profile_id;
        foreach ((array)($snapshot['series'] ?? []) as $index => $series) {
            $imageIds = GalleryPhotoService::sanitizeIds((array)($series['image_ids'] ?? []));
            $seriesId = (int)($series['series_id'] ?? 0);
            $key = $seriesId > 0 ? (string)$seriesId : 's' . ((int)$index + 1);
            $coverImageId = (int)($series['cover_image_id'] ?? 0);
            if ($coverImageId <= 0 || !in_array($coverImageId, $imageIds, true)) {
                $coverImageId = $imageIds[0] ?? 0;
            }

            $seriesBlocks[] = [
                'key' => $key,
                'series_id' => $seriesId,
                'title' => trim((string)($series['title'] ?? '')),
                'intro' => trim((string)($series['intro'] ?? '')),
                'display_mode' => \humhub\modules\vitrine\components\GalleryPresentation::normalize($series['display_mode'] ?? 'row', 'row'),
                'text_side' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($series['text_side'] ?? null),
                'text_width' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($series['text_width'] ?? null),
                'presentation_options' => \humhub\modules\vitrine\components\GalleryPresentation::decodePresentationOptions($series['presentation_options'] ?? null),
                'cover_image_id' => $coverImageId > 0 ? $coverImageId : null,
                'images' => GalleryPhotoService::imagesByIds(
                    $imageIds,
                    $publicMedia,
                    MediaUsage::TARGET_MEMBER_PAGE,
                    $profileId,
                    true,
                ),
            ];
        }

        $portraitFileId = (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0);
        $backgroundColor = self::normalizeColor($snapshot['background_color'] ?? null);
        $profile = $presentation->profile;

        return [
            'profile_id' => (int)$presentation->profile_id,
            'slug' => $slug,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => trim($firstName . ' ' . $lastName),
            'bio' => trim((string)($snapshot['bio'] ?? '')),
            'links' => self::linksFromSnapshot($snapshot),
            'contact_enabled' => $profile !== null && self::contactEmailForProfile($profile) !== null,
            'portrait_url' => GalleryPhotoService::portraitUrl($portraitFileId ?: null, 240),
            'background_color' => $backgroundColor,
            'text_color' => self::contrastTextColor($backgroundColor),
            'veil_enabled' => (bool)($snapshot['veil_enabled'] ?? false),
            'vellum_duration_ms' => self::normalizeVellumDuration($snapshot['vellum_duration_ms'] ?? null),
            'series' => $seriesBlocks,
        ];
    }

    /**
     * Live draft preview for the member area and admin validation screen.
     *
     * @return array<string, mixed>
     */
    public static function liveMemberBlock(MemberProfile $profile, bool $publicMedia = true): array
    {
        $firstName = trim((string)$profile->first_name);
        $lastName = trim((string)$profile->last_name);
        $seriesBlocks = [];

        foreach ($profile->getSeries()->with('photos')->all() as $series) {
            $imageIds = [];

            foreach ($series->photos as $photo) {
                $imageIds[] = (int)$photo->image_id;
            }

            $effectiveMode = self::normalizeSeriesDisplay((string)($series->display_mode ?? ''));
            $coverImageId = (int)$series->cover_image_id;
            if ($coverImageId <= 0 || !in_array($coverImageId, $imageIds, true)) {
                $coverImageId = $imageIds[0] ?? 0;
            }

            $seriesBlocks[] = [
                'key' => (string)(int)$series->id,
                'series_id' => (int)$series->id,
                'title' => trim((string)$series->title),
                'intro' => trim((string)$series->intro),
                'display_mode' => $effectiveMode,
                'text_side' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($series->text_side ?? null),
                'text_width' => \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($series->text_width ?? null),
                'presentation_options' => \humhub\modules\vitrine\components\GalleryPresentation::decodePresentationOptions($series->presentation_options ?? null),
                'cover_image_id' => $coverImageId > 0 ? $coverImageId : null,
                'images' => GalleryPhotoService::imagesByIds(
                    $imageIds,
                    $publicMedia,
                    MediaUsage::TARGET_MEMBER_PAGE,
                    (int)$profile->id,
                    false,
                ),
            ];
        }

        $portraitFileId = (int)$profile->portrait_file_id;
        $backgroundColor = self::normalizeColor($profile->background_color);

        return [
            'profile_id' => (int)$profile->id,
            'slug' => trim((string)$profile->slug),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => trim($firstName . ' ' . $lastName),
            'bio' => trim((string)$profile->bio),
            'links' => self::memberLinks($profile),
            'contact_enabled' => self::contactEmailForProfile($profile) !== null,
            'portrait_url' => GalleryPhotoService::portraitUrl($portraitFileId ?: null, 240),
            'background_color' => $backgroundColor,
            'text_color' => self::contrastTextColor($backgroundColor),
            'veil_enabled' => (bool)$profile->veil_enabled,
            'vellum_duration_ms' => self::normalizeVellumDuration($profile->vellum_duration_ms),
            'series' => $seriesBlocks,
        ];
    }

    /**
     * Image IDs already shown in previous presentations of this member.
     *
     * @return array<int, array{date: string, series: string}>
     */
    public static function historyUsageMap(MemberProfile $profile): array
    {
        $map = [];

        foreach ($profile->getPresentations()->all() as $presentation) {
            $snapshot = $presentation->getDecodedSnapshot();

            foreach ((array)($snapshot['series'] ?? []) as $series) {
                foreach ((array)($series['image_ids'] ?? []) as $imageId) {
                    $imageId = (int)$imageId;

                    if ($imageId <= 0 || isset($map[$imageId])) {
                        continue;
                    }

                    $map[$imageId] = [
                        'date' => (string)$presentation->created_at,
                        'series' => (string)($series['title'] ?? ''),
                    ];
                }
            }
        }

        return $map;
    }

    public static function isImagePublished(int $imageId): bool
    {
        if ($imageId <= 0) {
            return false;
        }

        $fileId = MediaUsageService::imageFileId($imageId);
        if ($fileId <= 0) {
            return false;
        }

        $tagged = (int)GalleryImage::find()
            ->select('is_vitrine')
            ->where(['id' => $imageId])
            ->scalar() === 1;
        if (!$tagged) {
            return false;
        }

        return MediaUsage::find()
            ->where([
                'file_id' => $fileId,
                'state' => MediaUsage::STATE_PUBLISHED,
                'target_type' => MediaUsage::TARGET_MEMBER_PAGE,
            ])
            ->exists();
    }

    public static function isPortraitPublished(int $fileId): bool
    {
        if ($fileId <= 0) {
            return false;
        }

        foreach (self::currentPresentations() as $presentation) {
            if ((int)$presentation->portrait_file_id === $fileId) {
                return true;
            }

            $snapshot = $presentation->getDecodedSnapshot();

            if ((int)($snapshot['portrait_file_id'] ?? 0) === $fileId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param int[] $postedIds
     * @return int[] Final profile order
     */
    public static function reorder(array $postedIds): array
    {
        $currentItems = self::publishedProfilePresentations();
        $currentOrder = array_map(static function (array $item): int {
            return (int)$item['profile']->id;
        }, $currentItems);

        $validOrder = array_values(array_intersect(array_map('intval', $postedIds), $currentOrder));
        $order = array_merge($validOrder, array_values(array_diff($currentOrder, $validOrder)));

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($order as $position => $profileId) {
                MemberProfile::updateAll(['sort_order' => $position], ['id' => $profileId]);
            }
            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }

        return $order;
    }

    /**
     * Update the profile fields, extra links and optional portrait. Shared by
     * the member area and the admin prefill screen.
     *
     * @param array{first_name?: string, last_name?: string, bio?: string, extra_links?: array<int, array{label?: string, url?: string}>, portrait?: UploadedFile|null, remove_portrait?: bool} $data
     * @return string[] Errors
     */
    public static function updateProfile(MemberProfile $profile, array $data): array
    {
        $oldValues = [
            trim((string)$profile->first_name),
            trim((string)$profile->last_name),
            trim((string)$profile->bio),
            (int)$profile->portrait_file_id,
        ];

        $profile->first_name = trim((string)($data['first_name'] ?? ''));
        $profile->last_name = trim((string)($data['last_name'] ?? ''));
        $profile->bio = trim((string)($data['bio'] ?? ''));
        self::ensureProfileSlug($profile);

        $extraLinksProvided = array_key_exists('extra_links', $data);
        $normalizedExtraLinks = [];
        if ($extraLinksProvided) {
            $reservedUrls = array_map(
                static fn (array $link): string => (string)($link['url'] ?? ''),
                self::standardLinksForUser($profile->user),
            );
            [$normalizedExtraLinks, $linkErrors] = self::normalizeExtraLinks(
                (array)$data['extra_links'],
                $reservedUrls,
            );
            if (!empty($linkErrors)) {
                return $linkErrors;
            }
        }

        $upload = $data['portrait'] ?? null;
        $removePortrait = !empty($data['remove_portrait']);
        $uploadError = null;
        $newPortraitFile = null;

        if ($upload instanceof UploadedFile) {
            $uploadError = self::validatePortraitUpload($upload);

            if ($uploadError === null) {
                $newPortraitFile = self::storePortraitUpload($upload, $profile, $uploadError);
            }
        }

        $oldPortraitId = (int)$profile->portrait_file_id;

        if ($removePortrait && $newPortraitFile === null) {
            $profile->portrait_file_id = null;
        } elseif ($newPortraitFile !== null) {
            $profile->portrait_file_id = (int)$newPortraitFile->id;
        }

        if (!$profile->validate()) {
            if ($newPortraitFile !== null) {
                $newPortraitFile->delete();
            }

            return [self::firstModelError($profile) ?: 'Profil invalide.'];
        }

        $newValues = [
            trim((string)$profile->first_name),
            trim((string)$profile->last_name),
            trim((string)$profile->bio),
            (int)$profile->portrait_file_id,
        ];

        $linksChanged = $extraLinksProvided
            && self::extraLinksSignature($profile) !== self::linksSignature($normalizedExtraLinks);

        if ($oldValues !== $newValues || $linksChanged) {
            $profile->markDraftAfterEdit();
        }

        $profile->save(false);

        if ($extraLinksProvided) {
            self::replaceExtraLinks($profile, $normalizedExtraLinks);
        }

        if ($oldPortraitId > 0 && $oldPortraitId !== (int)$profile->portrait_file_id) {
            self::cleanupPortraitFile($oldPortraitId);
        }

        return $uploadError !== null ? [$uploadError] : [];
    }

    /**
     * @param array<int, array{label: string, url: string}> $links
     */
    private static function replaceExtraLinks(MemberProfile $profile, array $links): void
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            MemberLink::deleteAll(['profile_id' => (int)$profile->id]);
            foreach ($links as $index => $link) {
                $model = new MemberLink([
                    'profile_id' => (int)$profile->id,
                    'label' => $link['label'],
                    'url' => $link['url'],
                    'sort_order' => ($index + 1) * 10,
                ]);
                $model->save(false);
            }
            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }
    }

    private static function extraLinksSignature(MemberProfile $profile): string
    {
        $rows = MemberLink::find()
            ->select(['label', 'url'])
            ->where(['profile_id' => (int)$profile->id])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        return self::linksSignature($rows);
    }

    /**
     * @param array<int, array<string, mixed>> $links
     */
    private static function linksSignature(array $links): string
    {
        $normalized = [];
        foreach ($links as $link) {
            $normalized[] = [
                'label' => trim((string)($link['label'] ?? '')),
                'url' => trim((string)($link['url'] ?? '')),
            ];
        }

        return Json::encode($normalized, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Save a member series and its photos. Shared by member and admin screens.
     *
     * @param int[] $postedIds
     * @return string[] Errors
     */
    public static function saveSeries(
        MemberProfile $profile,
        ?MemberSeries $series,
        string $title,
        array $postedIds,
        string $displayMode = 'row',
        string $intro = '',
        ?int $coverImageId = null,
        string $textSide = 'left',
        int $textWidth = 40,
        array $presentationOptions = [],
        ?int $sortOrder = null,
    ): array {
        $errors = [];
        $title = trim($title);
        $intro = trim($intro);
        $postedIds = GalleryPhotoService::sanitizeIds($postedIds);
        $allowedIds = self::taggedImageIds((int)$profile->user_id, (int)$profile->id);
        $maxPhotos = self::maxPhotosPerSeries();
        $isNew = $series === null || $series->isNewRecord;
        $displayMode = \humhub\modules\vitrine\components\GalleryPresentation::normalize($displayMode, 'row');
        $textSide = \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($textSide);
        $textWidth = \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($textWidth);
        $presentationOptions = \humhub\modules\vitrine\components\GalleryPresentation::normalizePresentationOptions($presentationOptions);
        $coverImageId = $coverImageId !== null ? (int)$coverImageId : 0;
        if ($coverImageId <= 0) {
            $coverImageId = null;
        }

        if ($isNew) {
            $existingCount = MemberSeries::find()->where(['profile_id' => $profile->id])->count();

            if ($existingCount >= self::maxSeries()) {
                $errors[] = 'Le nombre maximum de séries est atteint.';
            }

            $series = new MemberSeries([
                'profile_id' => (int)$profile->id,
                'display_mode' => 'row',
            ]);
        }

        if ($title === '') {
            $errors[] = 'Le titre de la série est obligatoire.';
        } elseif (mb_strlen($title, 'UTF-8') > 255) {
            $errors[] = 'Le titre de la série est trop long.';
        }

        if (mb_strlen($intro, 'UTF-8') > 1000) {
            $errors[] = 'L’introduction de la série ne peut pas dépasser 1000 caractères.';
        }

        if ($coverImageId !== null && !in_array($coverImageId, $postedIds, true)) {
            $coverImageId = null;
        }

        if (count($postedIds) < 1) {
            $errors[] = 'Sélectionnez au moins une photo.';
        } elseif (count($postedIds) > $maxPhotos) {
            $errors[] = 'Sélectionnez au maximum ' . $maxPhotos . ' photos par série.';
        }

        foreach ($postedIds as $imageId) {
            if (!in_array($imageId, $allowedIds, true)) {
                $errors[] = 'Une des photos sélectionnées n’est plus proposée pour la Vitrine ou n’appartient pas à ce membre.';
                break;
            }
        }

        $selectedFileIds = MediaUsageService::imageFileIds($postedIds);
        foreach (MediaUsageService::validateAvailability(
            $selectedFileIds,
            MediaUsage::TARGET_MEMBER_PAGE,
            (int)$profile->id,
        ) as $availabilityError) {
            $errors[] = $availabilityError;
        }

        if (!empty($errors)) {
            return $errors;
        }

        $oldTitle = $isNew ? null : (string)$series->title;
        $oldIntro = $isNew ? null : trim((string)$series->intro);
        $oldDisplayMode = $isNew ? null : (string)$series->display_mode;
        $oldTextSide = $isNew ? null : \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextSide($series->text_side ?? null);
        $oldTextWidth = $isNew ? null : \humhub\modules\vitrine\components\GalleryPresentation::normalizeTextWidth($series->text_width ?? null);
        $oldPresentationOptions = $isNew
            ? null
            : \humhub\modules\vitrine\components\GalleryPresentation::decodePresentationOptions($series->presentation_options ?? null);
        $oldCoverImageId = $isNew ? null : ((int)$series->cover_image_id ?: null);
        $oldSortOrder = $isNew ? null : (int)$series->sort_order;
        $oldIds = $isNew
            ? []
            : array_map('intval', $series->getPhotos()->select('image_id')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->column());

        $series->title = $title;
        $series->intro = $intro === '' ? null : $intro;
        $series->display_mode = $displayMode;
        $series->text_side = $textSide;
        $series->text_width = $textWidth;
        $series->presentation_options = \humhub\modules\vitrine\components\GalleryPresentation::encodePresentationOptions($presentationOptions);
        $series->cover_image_id = $coverImageId;

        $transaction = Yii::$app->db->beginTransaction();

        try {
            if ($isNew) {
                if ($sortOrder !== null) {
                    $series->sort_order = max(0, $sortOrder);
                } else {
                    $maxSort = MemberSeries::find()->where(['profile_id' => $profile->id])->max('sort_order');
                    $series->sort_order = $maxSort === null ? 0 : (int)$maxSort + 1;
                }
            } elseif ($sortOrder !== null) {
                $series->sort_order = max(0, $sortOrder);
            }

            $series->save(false);
            MemberSeriesPhoto::deleteAll(['series_id' => $series->id]);

            foreach ($postedIds as $position => $imageId) {
                $photo = new MemberSeriesPhoto([
                    'series_id' => (int)$series->id,
                    'image_id' => (int)$imageId,
                    'sort_order' => (int)$position,
                ]);
                $photo->save(false);
            }

            $changed = $isNew
                || $oldTitle !== $title
                || $oldIntro !== $intro
                || $oldDisplayMode !== $displayMode
                || $oldTextSide !== $textSide
                || $oldTextWidth !== $textWidth
                || $oldPresentationOptions !== $presentationOptions
                || $oldCoverImageId !== $coverImageId
                || ($sortOrder !== null && $oldSortOrder !== max(0, $sortOrder))
                || $oldIds !== $postedIds;
            if ($changed) {
                $profile->markDraftAfterEdit();
                $profile->save(false);
            }

            // Reserve the union of all series photos for this member page.
            $allImageIds = array_map('intval', MemberSeriesPhoto::find()
                ->alias('msp')
                ->select('msp.image_id')
                ->innerJoin(['ms' => MemberSeries::tableName()], 'ms.id = msp.series_id')
                ->where(['ms.profile_id' => (int)$profile->id])
                ->column());
            $allFileIds = MediaUsageService::imageFileIds($allImageIds);
            $origins = [];
            foreach ($allFileIds as $fileId) {
                $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
            $reserveErrors = [];
            MediaUsageService::reserveTarget(
                MediaUsage::TARGET_MEMBER_PAGE,
                (int)$profile->id,
                $allFileIds,
                $origins,
                null,
                MediaUsageService::targetLabel(MediaUsage::TARGET_MEMBER_PAGE, (int)$profile->id),
                (int)Yii::$app->user->id,
                $reserveErrors,
            );
            if (!empty($reserveErrors)) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                return $reserveErrors;
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, 'vitrine');

            return ['Impossible d’enregistrer la série.'];
        }

        return [];
    }

    public static function deleteSeries(MemberProfile $profile, MemberSeries $series): bool
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $profileId = (int)$profile->id;
            MemberSeriesPhoto::deleteAll(['series_id' => $series->id]);
            $series->delete();
            $profile->markDraftAfterEdit();
            $profile->save(false);

            $remainingImageIds = array_map('intval', MemberSeriesPhoto::find()
                ->alias('msp')
                ->select('msp.image_id')
                ->innerJoin(['ms' => MemberSeries::tableName()], 'ms.id = msp.series_id')
                ->where(['ms.profile_id' => $profileId])
                ->column());
            $fileIds = MediaUsageService::imageFileIds($remainingImageIds);
            $origins = [];
            foreach ($fileIds as $fileId) {
                $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
            $reserveErrors = [];
            MediaUsageService::reserveTarget(
                MediaUsage::TARGET_MEMBER_PAGE,
                $profileId,
                $fileIds,
                $origins,
                null,
                MediaUsageService::targetLabel(MediaUsage::TARGET_MEMBER_PAGE, $profileId),
                (int)Yii::$app->user->id,
                $reserveErrors,
            );
            if (!empty($reserveErrors)) {
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                return false;
            }

            $transaction->commit();

            return true;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, 'vitrine');

            return false;
        }
    }

    public static function validatePortraitUpload(UploadedFile $upload): ?string
    {
        if ($upload->error !== UPLOAD_ERR_OK) {
            return 'Le téléversement de la photo d’identité a échoué.';
        }

        $extension = strtolower((string)$upload->getExtension());

        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'Formats acceptés pour la photo d’identité : JPG, PNG, WEBP ou GIF.';
        }

        if ((int)$upload->size > 5 * 1024 * 1024) {
            return 'La photo d’identité ne doit pas dépasser 5 Mo.';
        }

        $info = $upload->tempName !== '' && is_file($upload->tempName)
            ? @getimagesize($upload->tempName)
            : false;

        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return 'Le fichier de la photo d’identité est illisible ou corrompu.';
        }

        return ImageVariant::validateDimensions((int)$info[0], (int)$info[1]);
    }

    private static function storePortraitUpload(UploadedFile $upload, MemberProfile $profile, ?string &$error): ?FileUpload
    {
        $file = new FileUpload();
        $file->setUploadedFile($upload);
        $file->object_model = MemberProfile::class;
        $file->object_id = (int)$profile->id;

        try {
            if (!$file->save()) {
                $error = self::firstModelError($file) ?: 'Impossible d’enregistrer la photo d’identité.';

                return null;
            }

            if (!$file->getStore()->has()) {
                $file->setStoredFile($upload);
            }

            return $file;
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            $error = 'Impossible d’enregistrer la photo d’identité.';

            return null;
        }
    }

    private static function cleanupPortraitFile(int $fileId): void
    {
        if ($fileId <= 0) {
            return;
        }

        if (MemberPresentation::find()->where(['portrait_file_id' => $fileId])->exists()) {
            return;
        }

        $file = File::findOne($fileId);

        if ($file !== null) {
            try {
                $file->delete();
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
            }
        }
    }

    private static function firstModelError($model): string
    {
        foreach ($model->getFirstErrors() as $error) {
            return (string)$error;
        }

        return '';
    }
}
