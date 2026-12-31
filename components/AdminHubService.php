<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\gallery_plus\models\Gallery;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\space\models\Space;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\Url;

/**
 * Navigation and data for the unified "Vitrine & Galeries" administration hub.
 */
class AdminHubService
{
    public const TAB_PAGES = 'pages';
    public const TAB_TEXTS = 'texts';
    public const TAB_MEMBERS = 'members';
    public const TAB_MEDIA = 'media';
    public const TAB_GALLERIES = 'galleries';
    public const TAB_SETTINGS = 'settings';
    public const TAB_HUMHUB = 'humhub';

    /**
     * @return array<string, string>
     */
    public static function tabs(): array
    {
        return [
            self::TAB_PAGES => 'Constructeur',
            self::TAB_TEXTS => 'Bibliothèque éditoriale',
            self::TAB_MEMBERS => 'Membres',
            self::TAB_MEDIA => 'Historique',
            self::TAB_GALLERIES => 'Mots-clés, Projets',
            self::TAB_SETTINGS => 'Réglage',
            self::TAB_HUMHUB => 'Paramètres généraux Humhub',
        ];
    }

    public static function tabUrl(string $tab): string
    {
        switch ($tab) {
            case self::TAB_TEXTS:
                return Url::to(['/vitrine/text/index']);
            case self::TAB_MEMBERS:
                return Url::to(['/vitrine/admin/members']);
            case self::TAB_MEDIA:
                return Url::to(['/vitrine/admin/media-usage']);
            case self::TAB_GALLERIES:
                return Url::to(['/vitrine/admin/galleries']);
            case self::TAB_SETTINGS:
                return Url::to(['/vitrine/config']);
            case self::TAB_HUMHUB:
                return Url::to(['/vitrine/admin/humhub']);
            case self::TAB_PAGES:
            default:
                return Url::to(['/vitrine/admin/index']);
        }
    }

    public static function activeTab(string $controllerId, string $actionId): string
    {
        if ($controllerId === 'config') {
            return self::TAB_SETTINGS;
        }

        if ($controllerId === 'text') {
            return self::TAB_TEXTS;
        }

        if ($controllerId !== 'admin') {
            return self::TAB_PAGES;
        }

        if (in_array($actionId, [
            'members',
            'create-member',
            'member',
            'member-save-profile',
            'member-appearance',
            'member-series',
            'member-delete-series',
            'approve-member',
            'reject-member',
            'reorder-members',
        ], true)) {
            return self::TAB_MEMBERS;
        }

        if (in_array($actionId, ['media-usage', 'reset-media-usage'], true)) {
            return self::TAB_MEDIA;
        }

        if ($actionId === 'galleries') {
            return self::TAB_GALLERIES;
        }

        if ($actionId === 'humhub') {
            return self::TAB_HUMHUB;
        }

        return self::TAB_PAGES;
    }

    /**
     * Spaces with their GalleryPlus state and direct links to native space admin screens.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function spaceGalleryRows(): array
    {
        $spaces = Space::find()
            ->where(['status' => Space::STATUS_ENABLED])
            ->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        if (empty($spaces)) {
            return [];
        }

        $containerIds = [];
        foreach ($spaces as $space) {
            $containerIds[] = (int)$space->contentcontainer_id;
        }

        $galleryCounts = self::contentCounts(Gallery::class, $containerIds);
        $photoCounts = self::contentCounts(GalleryImage::class, $containerIds);
        $moduleAvailable = Yii::$app->getModule('gallery_plus') !== null;
        $rows = [];

        foreach ($spaces as $space) {
            $containerId = (int)$space->contentcontainer_id;
            $enabled = $space->moduleManager->isEnabled('gallery_plus');

            $rows[] = [
                'space' => $space,
                'gallery_enabled' => $enabled,
                'gallery_count' => $galleryCounts[$containerId] ?? 0,
                'photo_count' => $photoCounts[$containerId] ?? 0,
                'settings_url' => $moduleAvailable ? $space->createUrl('/gallery_plus/space-config') : null,
                'tags_url' => $moduleAvailable ? $space->createUrl('/gallery_plus/tag') : null,
                'projects_url' => $moduleAvailable ? $space->createUrl('/gallery_plus/project') : null,
                'manage_url' => $space->createUrl('/space/manage'),
                'modules_url' => $space->createUrl('/space/manage/module'),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{label: string, description: string, url: string}>
     */
    public static function humhubLinks(): array
    {
        return [
            [
                'label' => 'Utilisateurs et comptes',
                'description' => 'Créer, modifier, activer ou désactiver les comptes membres. L’e-mail du compte sert de destinataire privé au formulaire de contact Vitrine.',
                'url' => Url::to(['/admin/user']),
            ],
            [
                'label' => 'Champs du profil',
                'description' => 'Gérer les champs de profil HumHub, dont les réseaux sociaux (site web, Facebook, LinkedIn, etc.) lus automatiquement par la Vitrine.',
                'url' => Url::to(['/admin/user-profile']),
            ],
            [
                'label' => 'Espaces',
                'description' => 'Créer et gérer les espaces HumHub, leurs membres et leur visibilité.',
                'url' => Url::to(['/admin/space']),
            ],
            [
                'label' => 'Modules',
                'description' => 'Activer ou désactiver Vitrine et GalleryPlus au niveau du réseau, et accéder à leurs réglages globaux.',
                'url' => Url::to(['/admin/module/list']),
            ],
            [
                'label' => 'Paramètres HumHub',
                'description' => 'Réglages généraux du réseau : apparence, e-mail, fichiers, connexion, etc.',
                'url' => Url::to(['/admin/setting']),
            ],
        ];
    }

    /**
     * @param string $modelClass
     * @param int[] $containerIds
     * @return array<int, int>
     */
    private static function contentCounts(string $modelClass, array $containerIds): array
    {
        if (!class_exists($modelClass) || empty($containerIds)) {
            return [];
        }

        $rows = (new Query())
            ->select(['contentcontainer_id', 'item_count' => new Expression('COUNT(*)')])
            ->from('content')
            ->where([
                'object_model' => $modelClass,
                'contentcontainer_id' => $containerIds,
            ])
            ->groupBy('contentcontainer_id')
            ->all();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int)$row['contentcontainer_id']] = (int)$row['item_count'];
        }

        return $counts;
    }
}
