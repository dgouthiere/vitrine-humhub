<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\BuilderService;
use humhub\modules\vitrine\models\Container;

class BuilderEventTest extends VitrineIntegrationTestCase
{
    public function testAgendaContainerExposesRichEventEntriesForSourceEditor(): void
    {
        $container = Container::find()
            ->where(['type' => Container::TYPE_EVENTS])
            ->orderBy(['id' => SORT_ASC])
            ->one();
        if ($container === null || $container->page === null) {
            $this->markTestSkipped('Aucun conteneur Agenda dans la base de test.');
            return;
        }

        $data = BuilderService::containerData($container, $container->page);
        $this->assertArrayHasKey('events', $data['extras']);
        $this->assertArrayHasKey('eventPresentationOptions', $data['extras']);
        $this->assertArrayHasKey('eventPositionOptions', $data['extras']);
        $this->assertArrayHasKey('eventTextSideOptions', $data['extras']);
        $this->assertNotEmpty($data['extras']['events']);

        foreach ($data['extras']['events'] as $entry) {
            foreach ([
                'id',
                'event_id',
                'title',
                'date',
                'location',
                'url',
                'selected',
                'in_content',
                'candidate',
                'published',
                'pending_removal',
                'missing',
                'tagged',
                'cancelled',
                'is_past',
                'reserved',
                'changed_at',
                'images',
                'documents',
                'meta',
            ] as $key) {
                $this->assertArrayHasKey($key, $entry);
            }
            $this->assertIsArray($entry['images']);
            $this->assertIsArray($entry['documents']);
            $this->assertIsArray($entry['meta']);
            foreach ([
                'presentation',
                'text_side',
                'text_width',
                'presentation_options',
                'illustration_file_id',
                'position',
                'show_gallery',
                'show_files',
            ] as $key) {
                $this->assertArrayHasKey($key, $entry['meta']);
            }
            $this->assertArrayHasKey('story_format', $entry['meta']['presentation_options']);
            $this->assertArrayHasKey('show_captions', $entry['meta']['presentation_options']);
            $this->assertArrayHasKey('viewer_delay', $entry['meta']['presentation_options']);
        }
    }
}
