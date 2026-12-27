<?php

use humhub\components\Migration;
use yii\db\Query;
use yii\helpers\Json;

class m261221_120000_vitrine_initial extends Migration
{
    public function up()
    {
        $this->createTable('vitrine_page', [
            'id' => $this->primaryKey(),
            'slug' => $this->string(120)->notNull(),
            'title' => $this->string(255)->notNull(),
            'meta_description' => $this->string(500)->null(),
            'is_home' => $this->tinyInteger(1)->notNull()->defaultValue(0),
            'show_in_menu' => $this->tinyInteger(1)->notNull()->defaultValue(1),
            'menu_label' => $this->string(120)->null(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'published_version_id' => $this->integer()->null(),
            'published_at' => $this->dateTime()->null(),
            'published_by' => $this->integer()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
        ]);
        $this->createIndex('idx_vitrine_page_slug', 'vitrine_page', 'slug', true);
        $this->createIndex('idx_vitrine_page_home_order', 'vitrine_page', ['is_home', 'sort_order']);

        $this->createTable('vitrine_container', [
            'id' => $this->primaryKey(),
            'page_id' => $this->integer()->notNull(),
            'type' => $this->string(32)->notNull(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'settings_json' => $this->text()->null(),
            'content_json' => $this->text()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx_vitrine_container_page_order', 'vitrine_container', ['page_id', 'sort_order']);

        $this->createTable('vitrine_page_version', [
            'id' => $this->primaryKey(),
            'page_id' => $this->integer()->notNull(),
            'version_number' => $this->integer()->notNull(),
            'snapshot_json' => $this->text()->notNull(),
            'created_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
        ]);
        $this->createIndex('idx_vitrine_version_page_number', 'vitrine_page_version', ['page_id', 'version_number'], true);

        $this->seedDemoPages();
    }

    public function down()
    {
        $this->dropTable('vitrine_page_version');
        $this->dropTable('vitrine_container');
        $this->dropTable('vitrine_page');
    }

    private function seedDemoPages(): void
    {
        $now = date('Y-m-d H:i:s');
        $adminId = (int)(new Query())
            ->select('id')
            ->from('user')
            ->orderBy(['id' => SORT_ASC])
            ->limit(1)
            ->scalar($this->db);

        $imageIds = [];
        if ($this->db->getTableSchema('gallery_plus_image', true) !== null) {
            $imageIds = array_map('intval', (new Query())
                ->select('id')
                ->from('gallery_plus_image')
                ->orderBy(['id' => SORT_DESC])
                ->limit(18)
                ->column($this->db));
        }

        $accueilImages = array_slice($imageIds, 0, 12);
        $realisationsImages = array_slice($imageIds, 0, 18);

        $this->seedPage([
            'slug' => 'accueil',
            'title' => 'Accueil',
            'meta_description' => 'Cercle Royal Photographique de Charleroi : regards, échanges et convivialité.',
            'is_home' => 1,
            'show_in_menu' => 1,
            'menu_label' => 'Accueil',
            'sort_order' => 10,
        ], [
            [
                'type' => 'text',
                'settings' => ['width' => 'wide', 'align' => 'left'],
                'content' => [
                    'eyebrow' => 'Cercle Royal Photographique de Charleroi',
                    'title' => 'Regards, échanges et convivialité',
                    'body' => "Un club de photographes passionnés qui partagent leurs regards, leurs sorties et leurs tirages.\n\nDécouvrez nos réalisations, nos activités et les portfolios de nos membres.",
                    'button_label' => '',
                    'button_url' => '',
                ],
            ],
            [
                'type' => 'gallery',
                'settings' => ['width' => 'wide', 'display' => 'masonry', 'columns' => 3],
                'content' => [
                    'title' => 'Photographies du club',
                    'subtitle' => 'Une sélection de regards de nos membres.',
                    'source' => 'selection',
                    'image_ids' => $accueilImages,
                    'limit' => 12,
                ],
            ],
        ], $adminId, $now);

        $this->seedPage([
            'slug' => 'realisations',
            'title' => 'Réalisations',
            'meta_description' => 'Les séries photographiques des membres du Cercle Royal Photographique de Charleroi.',
            'is_home' => 0,
            'show_in_menu' => 1,
            'menu_label' => 'Réalisations',
            'sort_order' => 20,
        ], [
            [
                'type' => 'text',
                'settings' => ['width' => 'wide', 'align' => 'left'],
                'content' => [
                    'eyebrow' => '',
                    'title' => 'Réalisations',
                    'body' => 'Les séries photographiques présentées par les membres du club, au fil des sorties et des projets.',
                    'button_label' => '',
                    'button_url' => '',
                ],
            ],
            [
                'type' => 'gallery',
                'settings' => ['width' => 'wide', 'display' => 'row', 'columns' => 3],
                'content' => [
                    'title' => 'Séries photographiques',
                    'subtitle' => '',
                    'source' => 'selection',
                    'image_ids' => $realisationsImages,
                    'limit' => 18,
                ],
            ],
        ], $adminId, $now);

        $this->seedPage([
            'slug' => 'activites',
            'title' => 'Activités',
            'meta_description' => 'Les prochains rendez-vous du club.',
            'is_home' => 0,
            'show_in_menu' => 1,
            'menu_label' => 'Activités',
            'sort_order' => 30,
        ], [
            [
                'type' => 'text',
                'settings' => ['width' => 'normal', 'align' => 'left'],
                'content' => [
                    'eyebrow' => 'Vie du club',
                    'title' => 'Activités',
                    'body' => 'Retrouvez ici les prochains rendez-vous du club. Les événements proviennent du module Calendrier de HumHub ; republiez la page pour les actualiser.',
                    'button_label' => '',
                    'button_url' => '',
                ],
            ],
            [
                'type' => 'events',
                'settings' => ['width' => 'wide'],
                'content' => [
                    'title' => 'Prochains rendez-vous',
                    'subtitle' => '',
                    'limit' => 3,
                    'days' => 365,
                    'events' => [],
                ],
            ],
        ], $adminId, $now);

        $this->seedPage([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'meta_description' => 'Découvrir le Cercle Royal Photographique de Charleroi.',
            'is_home' => 0,
            'show_in_menu' => 1,
            'menu_label' => 'À propos',
            'sort_order' => 40,
        ], [
            [
                'type' => 'text',
                'settings' => ['width' => 'narrow', 'align' => 'left'],
                'content' => [
                    'eyebrow' => 'Notre histoire',
                    'title' => 'À propos',
                    'body' => "Le Cercle Royal Photographique de Charleroi réunit des passionnés de photographie autour de sorties, d’ateliers et de présentations de travaux personnels.\n\nLa vitrine est gérée depuis HumHub : textes, photos et événements sont choisis dans le constructeur puis publiés sur le site public.",
                    'button_label' => '',
                    'button_url' => '',
                ],
            ],
        ], $adminId, $now);
    }

    private function seedPage(array $pageData, array $containers, int $adminId, string $now): void
    {
        $this->insert('vitrine_page', array_merge($pageData, [
            'created_at' => $now,
            'updated_at' => $now,
            'created_by' => $adminId ?: null,
            'updated_by' => $adminId ?: null,
        ]));

        $pageId = (int)(new Query())
            ->select('id')
            ->from('vitrine_page')
            ->where(['slug' => $pageData['slug']])
            ->scalar($this->db);

        $snapshotContainers = [];
        $position = 0;

        foreach ($containers as $container) {
            $settings = $container['settings'];
            $content = $container['content'];
            $content['image_ids'] = $content['image_ids'] ?? [];

            $this->insert('vitrine_container', [
                'page_id' => $pageId,
                'type' => $container['type'],
                'sort_order' => $position,
                'settings_json' => Json::encode($settings, JSON_UNESCAPED_UNICODE),
                'content_json' => Json::encode($content, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $snapshotContainers[] = [
                'type' => $container['type'],
                'settings' => $settings,
                'content' => $content,
            ];
            $position++;
        }

        $snapshot = [
            'slug' => $pageData['slug'],
            'title' => $pageData['title'],
            'meta_description' => $pageData['meta_description'] ?? '',
            'is_home' => (bool)$pageData['is_home'],
            'show_in_menu' => (bool)$pageData['show_in_menu'],
            'menu_label' => $pageData['menu_label'] ?? '',
            'containers' => $snapshotContainers,
        ];

        $this->insert('vitrine_page_version', [
            'page_id' => $pageId,
            'version_number' => 1,
            'snapshot_json' => Json::encode($snapshot, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'created_by' => $adminId ?: null,
        ]);

        $versionId = (int)(new Query())
            ->select('id')
            ->from('vitrine_page_version')
            ->where(['page_id' => $pageId, 'version_number' => 1])
            ->scalar($this->db);

        $this->update('vitrine_page', [
            'published_version_id' => $versionId,
            'published_at' => $now,
            'published_by' => $adminId ?: null,
        ], ['id' => $pageId]);
    }
}
