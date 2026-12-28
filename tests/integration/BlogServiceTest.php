<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\BlogService;

class BlogServiceTest extends VitrineIntegrationTestCase
{
    public function testMessageWithoutInlineImagesRemovesMarkdownImages(): void
    {
        $message = "Première ligne\n![photo](file-guid:abc) suite ![autre](http://x/y.jpg)";
        $this->assertSame("Première ligne\n suite", BlogService::messageWithoutInlineImages($message));
        $this->assertSame('', BlogService::messageWithoutInlineImages('![seule](file-guid:abc)'));
    }

    public function testArticleTitleFallsBackToFirstLineThenId(): void
    {
        $titled = $this->createPost(['title' => 'Mon titre', 'message' => 'Mon contenu']);
        $this->assertSame('Mon titre', BlogService::articleTitle($titled));

        $firstLinePost = $this->createPost([
            'title' => '',
            'message' => "  Ligne de titre\nDeuxième ligne",
        ]);
        $this->assertSame('Ligne de titre', BlogService::articleTitle($firstLinePost));

        $longLine = str_repeat('a', 100);
        $longPost = $this->createPost(['title' => '', 'message' => $longLine]);
        $title = BlogService::articleTitle($longPost);
        $this->assertSame(88, mb_strlen($title));
        $this->assertStringEndsWith('…', $title);

        $emptyPost = $this->createPost(['title' => '', 'message' => '']);
        $this->assertSame('Article #' . (int)$emptyPost->id, BlogService::articleTitle($emptyPost));
    }

    public function testPresentArticleBuildsListingAndFullData(): void
    {
        $post = $this->createPost([
            'title' => 'Expo test',
            'message' => 'Un paragraphe de présentation.',
            'created_at' => '2026-12-20 10:00:00',
            'created_by' => $this->firstUserId(),
        ]);

        $listing = BlogService::presentArticle($post, false);
        $this->assertSame((int)$post->id, $listing['id']);
        $this->assertSame('Expo test', $listing['title']);
        $this->assertArrayHasKey('excerpt', $listing);
        $this->assertArrayHasKey('cover', $listing);
        $this->assertArrayHasKey('url', $listing);
        $this->assertNotEmpty($listing['excerpt']);

        $full = BlogService::presentArticle($post, true);
        $this->assertArrayHasKey('body_html', $full);
        $this->assertArrayHasKey('gallery', $full);
        $this->assertArrayHasKey('presentation', $full);
    }

    public function testEffectiveGalleryFilesRequiresIllustration(): void
    {
        $post = $this->createPost(['title' => 'Avec images']);
        $presentation = new \humhub\modules\vitrine\models\PostPresentation([
            'post_id' => (int)$post->id,
            'cover_file_id' => null,
            'show_other_images' => 1,
        ]);

        // No attached image and no cover -> no image.
        $this->assertSame([], BlogService::effectiveGalleryFiles($post, $presentation));
    }
}
