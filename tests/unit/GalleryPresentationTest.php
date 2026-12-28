<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\vitrine\components\GalleryPresentation;
use PHPUnit\Framework\TestCase;

class GalleryPresentationTest extends TestCase
{
    public function testCatalogueContainsFifteenModes(): void
    {
        $keys = GalleryPresentation::keys();

        $this->assertCount(15, $keys);
        $this->assertSame([
            'row',
            'carousel',
            'masonry',
            'grid',
            'vellum',
            'vellum_grid',
            'film',
            'polaroid',
            'fan',
            'text_image',
            'editorial',
            'story',
            'viewer',
            'stack',
            'book',
        ], $keys);

        foreach (GalleryPresentation::defaultOptions() as $key => $option) {
            $this->assertNotSame('', trim($option['label']), "Label manquant pour {$key}");
            $this->assertNotSame('', trim($option['description']), "Description manquante pour {$key}");
        }
    }

    public function testMosaicAliasIsNormalizedToMasonry(): void
    {
        $this->assertContains('mosaic', GalleryPresentation::allowedKeys());
        $this->assertSame('masonry', GalleryPresentation::normalize('mosaic'));
        $this->assertTrue(GalleryPresentation::usesColumns('mosaic'));
        $this->assertTrue(GalleryPresentation::usesColumns('masonry'));
        $this->assertFalse(GalleryPresentation::usesColumns('grid'));
    }

    public function testUnknownModeFallsBackOnRequestedOrDefaultMode(): void
    {
        $this->assertSame('grid', GalleryPresentation::normalize('unknown-mode', 'grid'));
        $this->assertSame(GalleryPresentation::DEFAULT_MODE, GalleryPresentation::normalize('unknown-mode'));
        $this->assertSame(GalleryPresentation::DEFAULT_MODE, GalleryPresentation::normalize('unknown-mode', 'nope'));
        $this->assertSame('row', GalleryPresentation::normalize(' row '));
    }

    public function testHorizontalModes(): void
    {
        foreach (['row', 'carousel', 'film', 'polaroid', 'fan'] as $mode) {
            $this->assertTrue(GalleryPresentation::isHorizontal($mode), "{$mode} doit être horizontal");
        }

        foreach (['masonry', 'grid', 'story', 'viewer', 'book'] as $mode) {
            $this->assertFalse(GalleryPresentation::isHorizontal($mode), "{$mode} ne doit pas être horizontal");
        }
    }

    public function testTextSideOptionsAndFallback(): void
    {
        $this->assertSame([
            'left' => 'À gauche',
            'right' => 'À droite',
        ], GalleryPresentation::textSideOptions());
        $this->assertSame('left', GalleryPresentation::normalizeTextSide(null));
        $this->assertSame('left', GalleryPresentation::normalizeTextSide('center'));
        $this->assertSame('right', GalleryPresentation::normalizeTextSide(' right '));
    }

    public function testTextWidthNormalizationKeepsBounds(): void
    {
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_WIDTH, GalleryPresentation::normalizeTextWidth(0));
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_WIDTH, GalleryPresentation::normalizeTextWidth(-10));
        $this->assertSame(GalleryPresentation::MIN_TEXT_WIDTH, GalleryPresentation::normalizeTextWidth(5));
        $this->assertSame(GalleryPresentation::MAX_TEXT_WIDTH, GalleryPresentation::normalizeTextWidth(150));
        $this->assertSame(45, GalleryPresentation::normalizeTextWidth('45'));
        $this->assertSame(65, GalleryPresentation::normalizeTextWidth(65.9));
    }

    public function testPresentationOptionsDefaultsAndNormalization(): void
    {
        $defaults = GalleryPresentation::defaultPresentationOptions();
        $this->assertSame([
            'story_format' => 'wide',
            'show_captions' => 1,
            'viewer_delay' => 0,
        ], $defaults);

        $this->assertSame($defaults, GalleryPresentation::normalizePresentationOptions(null));
        $this->assertSame($defaults, GalleryPresentation::normalizePresentationOptions('not-json'));
        $this->assertSame($defaults, GalleryPresentation::normalizePresentationOptions([]));

        $normalized = GalleryPresentation::normalizePresentationOptions([
            'story_format' => 'fullheight',
            'show_captions' => '0',
            'viewer_delay' => 5,
        ]);
        $this->assertSame([
            'story_format' => 'fullheight',
            'show_captions' => 0,
            'viewer_delay' => 5,
        ], $normalized);

        $invalid = GalleryPresentation::normalizePresentationOptions([
            'story_format' => 'unknown',
            'show_captions' => false,
            'viewer_delay' => 4,
        ]);
        $this->assertSame('wide', $invalid['story_format']);
        $this->assertSame(0, $invalid['show_captions']);
        $this->assertSame(0, $invalid['viewer_delay']);
    }

    public function testPresentationOptionsEncodeDecodeRoundTrip(): void
    {
        $input = [
            'story_format' => 'fullheight',
            'show_captions' => 1,
            'viewer_delay' => 8,
        ];
        $encoded = GalleryPresentation::encodePresentationOptions($input);

        $this->assertSame($input, json_decode($encoded, true));
        $this->assertSame($input, GalleryPresentation::decodePresentationOptions($encoded));
        $this->assertSame($input, GalleryPresentation::decodePresentationOptions($input));
    }

    public function testStackRotationIsDeterministicAndBounded(): void
    {
        $this->assertSame(GalleryPresentation::stackRotation(0), GalleryPresentation::stackRotation(0));
        $this->assertSame(GalleryPresentation::stackRotation(7), GalleryPresentation::stackRotation(-7));

        for ($seed = 0; $seed <= 20; $seed++) {
            $rotation = GalleryPresentation::stackRotation($seed);
            $this->assertGreaterThanOrEqual(-4.0, $rotation);
            $this->assertLessThanOrEqual(4.0, $rotation);
        }
    }
}
