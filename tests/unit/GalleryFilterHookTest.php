<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\gallery_plus\components\GalleryFilterEvent;
use humhub\modules\vitrine\Events;
use PHPUnit\Framework\TestCase;

class GalleryFilterHookTest extends TestCase
{
    public function testVitrineFilterUsesCameraIconInBothScopes(): void
    {
        foreach (['gallery', 'image'] as $scope) {
            $event = new GalleryFilterEvent(['scope' => $scope]);
            Events::onGalleryFiltersCollect($event);

            $this->assertCount(1, $event->definitions);
            $definition = $event->definitions[0];
            $this->assertSame('vitrine', $definition['id']);
            $this->assertSame($scope, $definition['scope']);
            $this->assertSame('fa-camera', $definition['icon']);
        }
    }
}
