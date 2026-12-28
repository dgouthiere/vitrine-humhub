<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\PageChangeService;
use humhub\modules\vitrine\models\Page;
use Yii;
use yii\helpers\Json;

class PageChangeServiceTest extends VitrineIntegrationTestCase
{
    public function testUnpublishedPageAlwaysHasChanges(): void
    {
        $pageId = $this->insertPage(null);
        $page = Page::findOne($pageId);

        PageChangeService::clearCache();
        $this->assertTrue(PageChangeService::hasUnpublishedChanges($page));
        $this->assertSame([], PageChangeService::pageChanges($page)['items']);
    }

    public function testPublishedPageWithoutChangesHasNoFalsePositive(): void
    {
        [$pageId, $containerId] = $this->createPublishedPage();
        $page = Page::findOne($pageId);

        PageChangeService::clearCache();
        $summary = PageChangeService::pageChanges($page);
        $this->assertFalse($summary['has_changes']);
        $this->assertSame([], $summary['items']);
        $this->assertNull($summary['oldest_at']);
        $this->assertFalse(PageChangeService::hasUnpublishedChanges($page));
    }

    public function testPageFieldChangeIsDetectedWithOldestDate(): void
    {
        [$pageId] = $this->createPublishedPage();
        Yii::$app->db->createCommand()->update('vitrine_page', [
            'title' => 'Titre modifié',
            'updated_at' => '2026-12-24 09:30:00',
        ], ['id' => $pageId])->execute();

        $page = Page::findOne($pageId);
        PageChangeService::clearCache();
        $summary = PageChangeService::pageChanges($page);

        $this->assertTrue($summary['has_changes']);
        $this->assertSame('2026-12-24 09:30:00', $summary['oldest_at']);
        $pageItem = $this->firstItemOfType($summary['items'], 'page');
        $this->assertNotNull($pageItem);
        $this->assertStringContainsString('titre', $pageItem['label']);
    }

    public function testContainerChangeAndSummary(): void
    {
        [$pageId, $containerId] = $this->createPublishedPage();
        Yii::$app->db->createCommand()->update('vitrine_container', [
            'content_json' => Json::encode(['title' => 'Bloc modifié', 'body' => 'Texte modifié']),
            'updated_at' => '2026-12-23 08:15:00',
        ], ['id' => $containerId])->execute();

        $page = Page::findOne($pageId);
        PageChangeService::clearCache();
        $summary = PageChangeService::containerChangeSummary($page, $containerId);

        $this->assertTrue($summary['has_changes']);
        $this->assertSame(1, count($summary['items']));
        $this->assertSame('container', $summary['items'][0]['type']);
        $this->assertSame($containerId, (int)$summary['items'][0]['container_id']);
        $this->assertStringContainsString('modifié', $summary['items'][0]['label']);
        $this->assertSame('2026-12-23 08:15:00', $summary['oldest_at']);
        $this->assertSame(0, $summary['event_count']);
    }

    public function testAddedAndRemovedContainersAreDetected(): void
    {
        [$pageId, $containerId] = $this->createPublishedPage();

        Yii::$app->db->createCommand()->insert('vitrine_container', [
            'page_id' => $pageId,
            'type' => 'text',
            'sort_order' => 1,
            'settings_json' => '[]',
            'content_json' => Json::encode(['title' => 'Nouveau bloc', 'body' => 'Ajout']),
            'created_at' => '2026-12-22 12:00:00',
            'updated_at' => '2026-12-22 12:00:00',
        ])->execute();
        $newContainerId = (int)Yii::$app->db->getLastInsertID();

        $page = Page::findOne($pageId);
        PageChangeService::clearCache();
        $summary = PageChangeService::pageChanges($page);

        $this->assertTrue($summary['has_changes']);
        $this->assertTrue($this->hasItemForContainer($summary['items'], $newContainerId, 'ajouté'));

        Yii::$app->db->createCommand()->delete('vitrine_container', ['id' => $containerId])->execute();
        PageChangeService::clearCache();
        $summary = PageChangeService::pageChanges(Page::findOne($pageId));
        $this->assertTrue($this->hasContainerLabel($summary['items'], 'Bloc (Texte)', 'supprimé'));
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>|null
     */
    private function firstItemOfType(array $items, string $type): ?array
    {
        foreach ($items as $item) {
            if (($item['type'] ?? '') === $type) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function hasItemForContainer(array $items, int $containerId, string $needle): bool
    {
        foreach ($items as $item) {
            if (($item['type'] ?? '') === 'container'
                && (int)($item['container_id'] ?? 0) === $containerId
                && str_contains((string)($item['label'] ?? ''), $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function hasContainerLabel(array $items, string $title, string $needle): bool
    {
        foreach ($items as $item) {
            $label = (string)($item['label'] ?? '');
            if (($item['type'] ?? '') === 'container'
                && str_contains($label, $title)
                && str_contains($label, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function insertPage(?int $publishedVersionId): int
    {
        $now = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->insert('vitrine_page', [
            'slug' => 'test-page-changes-' . bin2hex(random_bytes(4)),
            'title' => 'Page de test',
            'meta_description' => '',
            'is_home' => 0,
            'show_in_menu' => 1,
            'menu_label' => '',
            'sort_order' => 999,
            'published_version_id' => $publishedVersionId,
            'published_at' => $publishedVersionId !== null ? '2026-12-20 10:00:00' : null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();

        return (int)Yii::$app->db->getLastInsertID();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function createPublishedPage(): array
    {
        $now = date('Y-m-d H:i:s');
        $pageId = $this->insertPage(null);
        $slug = (string)Yii::$app->db->createCommand('SELECT slug FROM vitrine_page WHERE id = :id', [':id' => $pageId])->queryScalar();
        $content = ['title' => 'Bloc', 'body' => 'Texte'];

        Yii::$app->db->createCommand()->insert('vitrine_container', [
            'page_id' => $pageId,
            'type' => 'text',
            'sort_order' => 0,
            'settings_json' => '[]',
            'content_json' => Json::encode($content),
            'created_at' => $now,
            'updated_at' => '2026-12-20 10:00:00',
        ])->execute();
        $containerId = (int)Yii::$app->db->getLastInsertID();

        $snapshot = [
            'title' => 'Page de test',
            'slug' => $slug,
            'meta_description' => '',
            'is_home' => false,
            'show_in_menu' => true,
            'menu_label' => '',
            'containers' => [[
                'id' => $containerId,
                'type' => 'text',
                'settings' => [],
                'content' => $content,
            ]],
        ];

        Yii::$app->db->createCommand()->insert('vitrine_page_version', [
            'page_id' => $pageId,
            'version_number' => 1,
            'snapshot_json' => Json::encode($snapshot),
            'created_at' => '2026-12-20 10:00:00',
        ])->execute();
        $versionId = (int)Yii::$app->db->getLastInsertID();

        Yii::$app->db->createCommand()->update('vitrine_page', [
            'published_version_id' => $versionId,
            'published_at' => '2026-12-20 10:00:00',
        ], ['id' => $pageId])->execute();

        return [$pageId, $containerId];
    }
}
