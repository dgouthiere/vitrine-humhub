<?php

namespace humhub\modules\vitrine;

use humhub\modules\file\models\File;
use humhub\modules\space\models\Space;
use humhub\modules\vitrine\components\BrandService;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\Module;
use yii\helpers\Json;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public const DEFAULT_MAX_SERIES_PER_MEMBER = 3;
    public const DEFAULT_MAX_PHOTOS_PER_SERIES = 9;
    public const DEFAULT_SITE_TITLE = 'Cercle Royal Photographique';
    public const DEFAULT_SITE_SUBTITLE = 'de Charleroi';

    public const MEMBER_HOME_DASHBOARD = 'dashboard';
    public const MEMBER_HOME_VITRINE = 'vitrine';
    public const MEMBER_HOME_SPACE = 'space';
    public const MEMBER_HOME_URL = 'url';

    public $defaultController = 'site';

    public function getConfigUrl()
    {
        return Url::to(['/vitrine/config']);
    }

    public function getMaxSeriesPerMember(): int
    {
        $value = (int)$this->settings->get('maxSeriesPerMember', self::DEFAULT_MAX_SERIES_PER_MEMBER);

        return $value > 0 ? $value : self::DEFAULT_MAX_SERIES_PER_MEMBER;
    }

    public function getMaxPhotosPerSeries(): int
    {
        $value = (int)$this->settings->get('maxPhotosPerSeries', self::DEFAULT_MAX_PHOTOS_PER_SERIES);

        return $value > 0 ? $value : self::DEFAULT_MAX_PHOTOS_PER_SERIES;
    }

    public function getSiteTitle(): string
    {
        $value = trim((string)$this->settings->get('siteTitle', self::DEFAULT_SITE_TITLE));

        return $value !== '' ? $value : self::DEFAULT_SITE_TITLE;
    }

    public function getSiteSubtitle(): string
    {
        $value = trim((string)$this->settings->get('siteSubtitle', self::DEFAULT_SITE_SUBTITLE));

        return $value;
    }

    public function getSiteName(): string
    {
        return trim($this->getSiteTitle() . ' ' . $this->getSiteSubtitle());
    }

    public function getBrandLogoFileId(): int
    {
        return max(0, (int)$this->settings->get('brandLogoFileId', 0));
    }

    public function getBrandLogoFile(): ?File
    {
        $fileId = $this->getBrandLogoFileId();
        if ($fileId <= 0) {
            return null;
        }

        $file = File::findOne($fileId);
        if ($file === null || !str_starts_with(strtolower((string)$file->mime_type), 'image/')) {
            return null;
        }

        return $file;
    }

    public function getBrandLogoUrl(): ?string
    {
        $file = $this->getBrandLogoFile();
        if ($file === null) {
            return null;
        }

        return Url::to(['/vitrine/media/brand-logo', 'v' => (int)$file->id]);
    }

    public function getBrandLogoPosition(): string
    {
        $position = trim((string)$this->settings->get('brandLogoPosition', BrandService::POSITION_NONE));

        return BrandService::isValidPosition($position) ? $position : BrandService::POSITION_NONE;
    }

    public function getBrandFont(): string
    {
        $font = trim((string)$this->settings->get('brandFont', BrandService::FONT_DEFAULT));

        return BrandService::isValidFont($font) ? $font : BrandService::FONT_DEFAULT;
    }

    public function getBrandFontStack(): string
    {
        return BrandService::fontStack($this->getBrandFont());
    }

    public static function memberHomeTargetOptions(): array
    {
        return [
            self::MEMBER_HOME_DASHBOARD => 'Vue d’ensemble HumHub',
            self::MEMBER_HOME_VITRINE => 'Accueil de la vitrine',
            self::MEMBER_HOME_SPACE => 'Page d’accueil d’un espace',
            self::MEMBER_HOME_URL => 'URL interne personnalisée',
        ];
    }

    public function getMemberHomeTarget(): string
    {
        $value = (string)$this->settings->get('memberHomeTarget', self::MEMBER_HOME_DASHBOARD);

        return array_key_exists($value, self::memberHomeTargetOptions())
            ? $value
            : self::MEMBER_HOME_DASHBOARD;
    }

    public function getMemberHomeSpaceGuid(): string
    {
        return trim((string)$this->settings->get('memberHomeSpaceGuid', ''));
    }

    public function getMemberHomeCustomUrl(): string
    {
        return trim((string)$this->settings->get('memberHomeCustomUrl', ''));
    }

    /**
     * @return string[]
     */
    public function getPresentationOrder(): array
    {
        $keys = GalleryPresentation::keys();
        $raw = $this->settings->get('presentationOrder', '');
        if (is_string($raw) && $raw !== '') {
            $decoded = Json::decode($raw);
            $raw = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($raw)) {
            $raw = [];
        }

        $order = [];
        foreach ($raw as $key) {
            $key = trim((string)$key);
            if (in_array($key, $keys, true) && !in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        foreach ($keys as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        return $order;
    }

    /**
     * @return array<string, string>
     */
    public function getPresentationDescriptions(): array
    {
        $keys = GalleryPresentation::keys();
        $raw = $this->settings->get('presentationDescriptions', '');
        if (is_string($raw) && $raw !== '') {
            $decoded = Json::decode($raw);
            $raw = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($raw)) {
            $raw = [];
        }

        $descriptions = [];
        foreach ($raw as $key => $description) {
            if (in_array((string)$key, $keys, true) && is_string($description) && trim($description) !== '') {
                $descriptions[(string)$key] = trim($description);
            }
        }

        return $descriptions;
    }

    /**
     * @param string[] $order
     * @param array<string, string> $descriptions
     */
    public function savePresentationCatalog(array $order, array $descriptions): void
    {
        $keys = GalleryPresentation::keys();
        $cleanOrder = [];
        foreach ($order as $key) {
            $key = trim((string)$key);
            if (in_array($key, $keys, true) && !in_array($key, $cleanOrder, true)) {
                $cleanOrder[] = $key;
            }
        }
        foreach ($keys as $key) {
            if (!in_array($key, $cleanOrder, true)) {
                $cleanOrder[] = $key;
            }
        }

        $cleanDescriptions = [];
        foreach ($descriptions as $key => $description) {
            $key = trim((string)$key);
            $description = trim((string)$description);
            if (in_array($key, $keys, true) && $description !== '') {
                $cleanDescriptions[$key] = $description;
            }
        }

        $this->settings->set('presentationOrder', Json::encode($cleanOrder, JSON_UNESCAPED_UNICODE));
        $this->settings->set('presentationDescriptions', Json::encode($cleanDescriptions, JSON_UNESCAPED_UNICODE));
    }

    public function resolveMemberHomeUrl(): ?string
    {
        switch ($this->getMemberHomeTarget()) {
            case self::MEMBER_HOME_DASHBOARD:
                return null;

            case self::MEMBER_HOME_VITRINE:
                return Url::to(['/vitrine']);

            case self::MEMBER_HOME_SPACE:
                $guid = $this->getMemberHomeSpaceGuid();
                if ($guid === '') {
                    return null;
                }
                $space = Space::findOne(['guid' => $guid, 'status' => Space::STATUS_ENABLED]);

                return $space !== null ? $space->getUrl() : null;

            case self::MEMBER_HOME_URL:
                $url = $this->getMemberHomeCustomUrl();

                return self::isValidInternalPath($url) ? $url : null;
        }

        return null;
    }

    public static function isValidInternalPath(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || !preg_match('~^/(?!/)~', $url)) {
            return false;
        }

        if (strpos($url, '\\') !== false) {
            return false;
        }

        return !preg_match('/\\s/', $url) && !preg_match('/[\\x00-\\x1F\\x7F]/', $url);
    }
}
