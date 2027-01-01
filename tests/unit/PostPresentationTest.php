<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\PostPresentation;
use PHPUnit\Framework\TestCase;

class PostPresentationTest extends TestCase
{
    public function testPresentationOptionsIncludeClassicAndSharedModes(): void
    {
        $options = PostPresentation::presentationOptions();

        $this->assertSame('classic', array_key_first($options));
        $this->assertCount(17, $options);
        foreach (GalleryPresentation::options() as $key => $option) {
            $this->assertArrayHasKey($key, $options);
            $this->assertSame($option['label'], $options[$key]['label']);
        }
    }

    public function testNormalizePresentation(): void
    {
        $this->assertSame('classic', PostPresentation::normalizePresentation(null));
        $this->assertSame('classic', PostPresentation::normalizePresentation(''));
        $this->assertSame('classic', PostPresentation::normalizePresentation('unknown'));
        $this->assertSame('classic', PostPresentation::normalizePresentation('classic'));
        $this->assertSame('grid', PostPresentation::normalizePresentation('grid'));
        $this->assertSame('masonry', PostPresentation::normalizePresentation('mosaic'));
        $this->assertSame('text_image', PostPresentation::normalizePresentation('text_image'));
    }

    public function testFeaturedPresentationOptionsIncludeClassicCardAndSharedModes(): void
    {
        $options = PostPresentation::featuredPresentationOptions();

        $this->assertSame('classic', array_key_first($options));
        $this->assertCount(17, $options);
        $this->assertSame('Classique (encart vedette)', $options['classic']['label']);
        foreach (GalleryPresentation::options() as $key => $option) {
            $this->assertArrayHasKey($key, $options);
            $this->assertSame($option['label'], $options[$key]['label']);
        }

        $this->assertSame('classic', PostPresentation::normalizeFeaturedPresentation(null));
        $this->assertSame('classic', PostPresentation::normalizeFeaturedPresentation(''));
        $this->assertSame('classic', PostPresentation::normalizeFeaturedPresentation('unknown'));
        $this->assertSame('classic', PostPresentation::normalizeFeaturedPresentation('classic'));
        $this->assertSame('text_image_frame', PostPresentation::normalizeFeaturedPresentation('text_image_frame'));
        $this->assertSame('masonry', PostPresentation::normalizeFeaturedPresentation('mosaic'));
    }

    public function testCardPresentationOptionsUseContextualClassicLabel(): void
    {
        $options = PostPresentation::cardPresentationOptions();

        $this->assertSame('classic', array_key_first($options));
        $this->assertCount(17, $options);
        $this->assertSame('Classique (carte du Journal)', $options['classic']['label']);
        foreach (GalleryPresentation::options() as $key => $option) {
            $this->assertArrayHasKey($key, $options);
            $this->assertSame($option['label'], $options[$key]['label']);
        }
    }

    public function testFeaturedImageWidthNormalization(): void
    {
        $this->assertSame(30, PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH);
        $this->assertSame(30, PostPresentation::normalizeFeaturedImageWidth(0));
        $this->assertSame(15, PostPresentation::normalizeFeaturedImageWidth(5));
        $this->assertSame(60, PostPresentation::normalizeFeaturedImageWidth(100));
        $this->assertSame(45, PostPresentation::normalizeFeaturedImageWidth(45));

        $this->assertSame([
            15 => '15 %',
            20 => '20 %',
            25 => '25 %',
            30 => '30 %',
            35 => '35 %',
            40 => '40 %',
            45 => '45 %',
            50 => '50 %',
            55 => '55 %',
            60 => '60 %',
        ], PostPresentation::featuredImageWidthOptions());
    }

    public function testCategoryOptionsAndLabel(): void
    {
        $this->assertSame([
            'expositions' => 'Expositions',
            'projets' => 'Projets',
            'sorties' => 'Sorties',
            'ateliers' => 'Ateliers',
            'vie-du-club' => 'Vie du club',
        ], PostPresentation::categoryOptions());
        $this->assertSame('Sorties', PostPresentation::getCategoryLabelFor('sorties'));
        $this->assertSame('', PostPresentation::getCategoryLabelFor('inconnue'));
        $this->assertSame('', PostPresentation::getCategoryLabelFor(null));
    }
}
