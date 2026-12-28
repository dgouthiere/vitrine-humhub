<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\PostTagService;
use humhub\modules\vitrine\models\PostPresentation;
use humhub\modules\vitrine\models\PostTag;

class PostTagServiceTest extends VitrineIntegrationTestCase
{
    public function testTaggingEligiblePostCreatesDefaultPresentation(): void
    {
        $post = $this->createPost([
            'title' => 'Exposition de test unique',
            'message' => 'Un contenu publiable',
        ]);

        $errors = [];
        $this->assertTrue(PostTagService::setTagged($post, true, 1, $errors), implode(' ', $errors));
        $this->assertTrue(PostTagService::isTagged((int)$post->id));

        $tag = PostTag::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($tag);
        $this->assertSame(1, (int)$tag->is_vitrine);
        $this->assertSame(1, (int)$tag->tagged_by);
        $this->assertNotNull($tag->tagged_at);

        $presentation = PostPresentation::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($presentation);
        $this->assertSame(PostPresentation::DEFAULT_PRESENTATION, $presentation->presentation);
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_SIDE, $presentation->text_side);
        $this->assertSame(GalleryPresentation::DEFAULT_TEXT_WIDTH, (int)$presentation->text_width);
        $this->assertSame(PostPresentation::DEFAULT_FEATURED_IMAGE_WIDTH, (int)$presentation->featured_image_width);
        $this->assertSame(1, (int)$presentation->show_other_images);
        $this->assertSame('exposition-de-test-unique', $presentation->slug);
        $this->assertSame(GalleryPresentation::defaultPresentationOptions(), $presentation->getPresentationOptionsArray());
    }

    public function testUntagAndRetagPreservePresentation(): void
    {
        $post = $this->createPost(['title' => 'Article conservé']);
        $this->assertTrue(PostTagService::setTagged($post, true, 1));

        $presentation = PostPresentation::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($presentation);
        $presentation->presentation = 'grid';
        $presentation->category = 'sorties';
        $presentation->slug = 'slug-personnalise';
        $presentation->featured_image_width = 45;
        $presentation->text_side = 'right';
        $presentation->text_width = 65;
        $presentation->show_other_images = 0;
        $presentation->setPresentationOptionsArray(['viewer_delay' => 5]);
        $presentation->save(false);

        $this->assertTrue(PostTagService::setTagged($post, false, 1));
        $this->assertFalse(PostTagService::isTagged((int)$post->id));
        $tag = PostTag::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($tag);
        $this->assertSame(0, (int)$tag->is_vitrine);
        $this->assertNull($tag->tagged_at);
        $this->assertNull($tag->tagged_by);

        $this->assertTrue(PostTagService::setTagged($post, true, 1));
        $this->assertTrue(PostTagService::isTagged((int)$post->id));

        $reloaded = PostPresentation::findOne(['post_id' => (int)$post->id]);
        $this->assertNotNull($reloaded);
        $this->assertSame('grid', $reloaded->presentation);
        $this->assertSame('sorties', $reloaded->category);
        $this->assertSame('slug-personnalise', $reloaded->slug);
        $this->assertSame(45, (int)$reloaded->featured_image_width);
        $this->assertSame('right', $reloaded->text_side);
        $this->assertSame(65, (int)$reloaded->text_width);
        $this->assertSame(0, (int)$reloaded->show_other_images);
        $this->assertSame(5, $reloaded->getPresentationOptionsArray()['viewer_delay']);
    }

    public function testIneligiblePostsCannotBeTagged(): void
    {
        $draft = $this->createPost(['_state' => 10, '_visibility' => 1]);
        $errors = [];
        $this->assertFalse(PostTagService::setTagged($draft, true, 1, $errors));
        $this->assertStringContainsString('n’est pas publié', $errors[0] ?? '');
        $this->assertFalse(PostTagService::isTagged((int)$draft->id));

        $private = $this->createPost(['_state' => 1, '_visibility' => 0]);
        $errors = [];
        $this->assertFalse(PostTagService::setTagged($private, true, 1, $errors));
        $this->assertStringContainsString('visibilité publique', $errors[0] ?? '');
        $this->assertFalse(PostTagService::isTagged((int)$private->id));

        $empty = $this->createPost(['title' => '', 'message' => '']);
        $errors = [];
        $this->assertFalse(PostTagService::isEligible($empty));
        $this->assertFalse(PostTagService::setTagged($empty, true, 1, $errors));
        $this->assertStringContainsString('vide', strtolower($errors[0] ?? ''));
        $this->assertFalse(PostTagService::isTagged((int)$empty->id));
    }

    public function testEligibilityRequiresPublishedPublicAndContent(): void
    {
        $published = $this->createPost(['title' => '', 'message' => 'Texte seul']);
        $this->assertTrue(PostTagService::isEligible($published));

        $titleOnly = $this->createPost(['title' => 'Titre seul', 'message' => '']);
        $this->assertTrue(PostTagService::isEligible($titleOnly));

        $draft = $this->createPost(['_state' => 10]);
        $this->assertFalse(PostTagService::isEligible($draft));

        $scheduled = $this->createPost(['_state' => 20]);
        $this->assertFalse(PostTagService::isEligible($scheduled));

        $private = $this->createPost(['_visibility' => 0]);
        $this->assertFalse(PostTagService::isEligible($private));
    }

    public function testUniqueSlugsForSameTitle(): void
    {
        $first = $this->createPost(['title' => 'Doublon de titre']);
        $second = $this->createPost(['title' => 'Doublon de titre']);

        $this->assertTrue(PostTagService::setTagged($first, true, 1));
        $this->assertTrue(PostTagService::setTagged($second, true, 1));

        $slug1 = PostPresentation::findOne(['post_id' => (int)$first->id])->slug;
        $slug2 = PostPresentation::findOne(['post_id' => (int)$second->id])->slug;
        $this->assertSame('doublon-de-titre', $slug1);
        $this->assertSame('doublon-de-titre-2', $slug2);
    }

    public function testPublishedEntriesOnlyReturnEligibleTaggedPosts(): void
    {
        PostTag::updateAll(['is_vitrine' => 0]);

        $visible = $this->createPost(['title' => 'Visible au journal', 'message' => 'Texte']);
        $untagged = $this->createPost(['title' => 'Non tagué', 'message' => 'Texte']);
        $hidden = $this->createPost(['title' => 'Tag mais brouillon', 'message' => 'Texte', '_state' => 10]);

        $this->assertTrue(PostTagService::setTagged($visible, true, 1));
        (new PostTag([
            'post_id' => (int)$hidden->id,
            'is_vitrine' => 1,
            'tagged_at' => date('Y-m-d H:i:s'),
            'tagged_by' => 1,
        ]))->save(false);

        BlogService::flushEntriesCache();
        $entries = BlogService::publishedEntries();
        $ids = array_map(static fn (array $entry): int => (int)$entry['id'], $entries);

        $this->assertContains((int)$visible->id, $ids);
        $this->assertNotContains((int)$untagged->id, $ids);
        $this->assertNotContains((int)$hidden->id, $ids);
        $this->assertSame(count($entries), BlogService::publishedCount());

        // adminTaggedArticles still surfaces tagged but ineligible posts.
        $adminIds = array_map(static fn (array $row): int => (int)$row['id'], BlogService::adminTaggedArticles());
        $this->assertContains((int)$visible->id, $adminIds);
        $this->assertContains((int)$hidden->id, $adminIds);
        $this->assertNotContains((int)$untagged->id, $adminIds);
    }
}
