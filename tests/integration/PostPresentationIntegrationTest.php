<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\PostPresentation;

class PostPresentationIntegrationTest extends VitrineIntegrationTestCase
{
    public function testPresentationOptionsAccessors(): void
    {
        $presentation = new PostPresentation(['presentation_options' => null]);

        $this->assertSame(GalleryPresentation::defaultPresentationOptions(), $presentation->getPresentationOptionsArray());

        $presentation->setPresentationOptionsArray([
            'story_format' => 'fullheight',
            'show_captions' => 0,
            'viewer_delay' => 3,
        ]);

        $this->assertSame([
            'story_format' => 'fullheight',
            'show_captions' => 0,
            'viewer_delay' => 3,
            'frame_ratio' => 'landscape',
            'frame_scale' => 100,
        ], $presentation->getPresentationOptionsArray());
        $this->assertSame(
            $presentation->getPresentationOptionsArray(),
            json_decode((string)$presentation->presentation_options, true)
        );
    }

    public function testImageFileIdsAccessors(): void
    {
        $presentation = new PostPresentation();
        $this->assertNull($presentation->getImageFileIds());

        $presentation->setImageFileIds([5, 3, 5, 0, -2, '8']);
        $this->assertSame([5, 3, -2, 8], $presentation->getImageFileIds());

        $presentation->setImageFileIds([]);
        $this->assertSame([], $presentation->getImageFileIds());

        $presentation->setImageFileIds(null);
        $this->assertNull($presentation->getImageFileIds());
    }

    public function testDefaultsForPostUsesTitleAsSlug(): void
    {
        $post = $this->createPost(['title' => 'Un titre pour le journal']);
        $defaults = PostPresentation::defaultsFor($post);

        $this->assertSame(PostPresentation::DEFAULT_PRESENTATION, $defaults->presentation);
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_SIDE, $defaults->text_side);
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_WIDTH, (int)$defaults->text_width);
        $this->assertSame(PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH, (int)$defaults->featured_image_width);
        $this->assertSame(1, (int)$defaults->show_other_images);
        $this->assertSame('un-titre-pour-le-journal', $defaults->slug);
    }

    public function testBeforeValidateNormalizesPresentationFields(): void
    {
        $post = $this->createPost(['title' => 'Normalisation']);
        $presentation = new PostPresentation(['post_id' => (int)$post->id, 'slug' => 'normalisation']);
        $presentation->presentation = 'mosaic';
        $presentation->text_side = 'invalid';
        $presentation->text_width = 999;
        $presentation->featured_image_width = 5;
        $presentation->category = 'inconnue';
        $presentation->show_other_images = 7;
        $presentation->presentation_options = '{"story_format":"fullheight","show_captions":0,"viewer_delay":5}';

        $this->assertFalse($presentation->validate());
        $this->assertSame('masonry', $presentation->presentation);
        $this->assertSame('left', $presentation->text_side);
        $this->assertSame(GalleryPresentation::MAX_TEXT_WIDTH, $presentation->text_width);
        $this->assertSame(PostPresentation::MIN_FEATURED_IMAGE_WIDTH, $presentation->featured_image_width);
        $this->assertSame(0, $presentation->show_other_images);
        $this->assertSame([
            'story_format' => 'fullheight',
            'show_captions' => 0,
            'viewer_delay' => 5,
            'frame_ratio' => 'landscape',
            'frame_scale' => 100,
        ], $presentation->getPresentationOptionsArray());
    }

    public function testFeaturedPresentationIsIndependentFromDetailPresentation(): void
    {
        $post = $this->createPost(['title' => 'Article en Une']);
        $presentation = PostPresentation::defaultsFor($post);

        $this->assertSame('classic', $presentation->featured_presentation);
        $this->assertSame('left', $presentation->featured_text_side);
        $this->assertSame(40, (int)$presentation->featured_text_width);
        $this->assertSame(GalleryPresentation::defaultPresentationOptions(), $presentation->getFeaturedPresentationOptionsArray());

        $presentation->presentation = 'classic';
        $presentation->featured_presentation = 'text_image_frame';
        $presentation->featured_text_side = 'right';
        $presentation->featured_text_width = 999;
        $presentation->setFeaturedPresentationOptionsArray(['frame_ratio' => 'auto', 'frame_scale' => 84]);

        $this->assertTrue($presentation->validate());
        $this->assertTrue($presentation->save(false));

        $reloaded = PostPresentation::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($reloaded);
        $this->assertSame('classic', $reloaded->presentation);
        $this->assertSame('text_image_frame', $reloaded->featured_presentation);
        $this->assertSame('right', $reloaded->featured_text_side);
        $this->assertSame(GalleryPresentation::MAX_TEXT_WIDTH, (int)$reloaded->featured_text_width);
        $featuredOptions = $reloaded->getFeaturedPresentationOptionsArray();
        $this->assertSame('auto', $featuredOptions['frame_ratio']);
        $this->assertSame(85, $featuredOptions['frame_scale']);
        $this->assertSame(GalleryPresentation::defaultPresentationOptions(), $reloaded->getPresentationOptionsArray());
    }
}
