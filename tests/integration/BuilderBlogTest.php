<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\BuilderService;
use humhub\modules\vitrine\models\Container;

class BuilderBlogTest extends VitrineIntegrationTestCase
{
    public function testBlogContainerExposesArticleSettingsForSourceEditor(): void
    {
        $container = Container::find()
            ->where(['type' => Container::TYPE_BLOG])
            ->orderBy(['id' => SORT_ASC])
            ->one();
        if ($container === null || $container->page === null) {
            $this->markTestSkipped('Aucun conteneur Journal dans la base de test.');
            return;
        }

        $data = BuilderService::containerData($container, $container->page);
        $this->assertArrayHasKey('articles', $data['extras']);
        $this->assertArrayHasKey('postPresentationOptions', $data['extras']);
        $this->assertArrayHasKey('postCategories', $data['extras']);
        $this->assertArrayHasKey('featuredImageWidths', $data['extras']);
        $this->assertArrayHasKey('textSideOptions', $data['extras']);
        $this->assertArrayHasKey('classic', $data['extras']['postPresentationOptions']);
        $this->assertGreaterThanOrEqual(16, count($data['extras']['postPresentationOptions']));

        foreach ($data['extras']['articles'] as $article) {
            $this->assertArrayHasKey('id', $article);
            $this->assertArrayHasKey('title', $article);
            $this->assertArrayHasKey('eligible', $article);
            $this->assertArrayHasKey('feed_url', $article);
            $this->assertIsArray($article['images'] ?? null);
            $meta = $article['meta'] ?? null;
            $this->assertIsArray($meta);
            foreach ([
                'presentation',
                'text_side',
                'text_width',
                'presentation_options',
                'cover_file_id',
                'show_other_images',
                'category',
                'featured_image_width',
                'slug',
            ] as $key) {
                $this->assertArrayHasKey($key, $meta);
            }
            $this->assertArrayHasKey('story_format', $meta['presentation_options']);
            $this->assertArrayHasKey('show_captions', $meta['presentation_options']);
            $this->assertArrayHasKey('viewer_delay', $meta['presentation_options']);
        }
    }
}
