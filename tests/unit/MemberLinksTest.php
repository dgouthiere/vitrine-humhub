<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\vitrine\components\MemberService;
use PHPUnit\Framework\TestCase;

class MemberLinksTest extends TestCase
{
    public function testStandardDefinitionsCoverHumHubProfileFields(): void
    {
        $definitions = MemberService::standardLinkDefinitions();

        $this->assertSame([
            'website',
            'facebook',
            'linkedin',
            'instagram',
            'xing',
            'youtube',
            'vimeo',
            'tiktok',
            'twitter',
            'mastodon',
        ], array_keys($definitions));

        foreach ($definitions as $key => $definition) {
            $this->assertStringStartsWith('url', (string)$definition['field'], $key);
            $this->assertNotSame('', (string)$definition['label'], $key);
        }
    }

    public function testMergeLinksDeduplicatesByUrlAndPreservesOrder(): void
    {
        $links = MemberService::mergeLinks([
            ['key' => 'facebook', 'label' => 'Facebook', 'url' => 'https://www.facebook.com/moncompte/'],
            ['key' => 'site', 'label' => 'Site', 'url' => 'https://mon-site.be'],
            ['key' => 'doublon', 'label' => 'Doublon', 'url' => 'http://facebook.com/moncompte'],
            ['key' => 'vide', 'label' => 'Vide', 'url' => 'javascript:alert(1)'],
        ]);

        $this->assertCount(2, $links);
        $this->assertSame('Facebook', $links[0]['label']);
        $this->assertSame('Site', $links[1]['label']);
    }

    public function testNormalizeExtraLinksValidatesAndRejectsReservedDuplicates(): void
    {
        [$links, $errors] = MemberService::normalizeExtraLinks([
            ['label' => 'Portfolio', 'url' => 'mon-portfolio.be'],
            ['label' => '', 'url' => 'https://example.com'],
            ['label' => 'Invalide', 'url' => 'javascript:alert(1)'],
            ['label' => 'Doublon', 'url' => 'https://mon-portfolio.be/'],
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/moncompte'],
            ['label' => '', 'url' => ''],
        ], ['https://facebook.com/moncompte']);

        $this->assertCount(1, $links);
        $this->assertSame('Portfolio', $links[0]['label']);
        $this->assertSame('https://mon-portfolio.be', $links[0]['url']);
        $this->assertNotEmpty($errors);
        $this->assertTrue((bool)array_filter($errors, static fn (string $error): bool => str_contains($error, 'intitulé')));
        $this->assertTrue((bool)array_filter($errors, static fn (string $error): bool => str_contains($error, 'invalide')));
        $this->assertTrue((bool)array_filter($errors, static fn (string $error): bool => str_contains($error, 'déjà présent')));
        $this->assertTrue((bool)array_filter($errors, static fn (string $error): bool => str_contains($error, 'profil HumHub')));
    }

    public function testProfileLinksSupportsLegacyArrayAndNewLinksList(): void
    {
        $legacy = MemberService::profileLinks([
            'website' => 'https://mon-site.be',
            'facebook' => 'https://www.facebook.com/moncompte',
            'contact_email' => 'old@example.com',
        ]);
        $this->assertCount(2, $legacy);
        $this->assertSame('Site web', $legacy[0]['label']);
        $this->assertSame('Facebook', $legacy[1]['label']);

        $new = MemberService::profileLinks([
            'links' => [
                ['key' => 'website', 'label' => 'Site web', 'url' => 'https://mon-site.be'],
                ['key' => 'link-1', 'label' => 'Flickr', 'url' => 'https://flickr.com/photos/me'],
            ],
        ]);
        $this->assertCount(2, $new);
        $this->assertSame('Flickr', $new[1]['label']);
    }
}
