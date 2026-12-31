<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\vitrine\components\AdminHubService;
use PHPUnit\Framework\TestCase;

class AdminHubServiceTest extends TestCase
{
    public function testTabsExposeTheSevenHubSectionsInOrder(): void
    {
        $this->assertSame([
            'pages',
            'texts',
            'members',
            'media',
            'galleries',
            'settings',
            'humhub',
        ], array_keys(AdminHubService::tabs()));

        $this->assertSame([
            'Constructeur',
            'Bibliothèque éditoriale',
            'Membres',
            'Historique',
            'Mots-clés, Projets',
            'Réglage',
            'Paramètres généraux Humhub',
        ], array_values(AdminHubService::tabs()));
    }

    public function testActiveTabFollowsControllerAndAction(): void
    {
        $cases = [
            ['config', 'index', 'settings'],
            ['text', 'index', 'texts'],
            ['text', 'edit', 'texts'],
            ['admin', 'index', 'pages'],
            ['admin', 'edit', 'pages'],
            ['admin', 'container', 'pages'],
            ['admin', 'members', 'members'],
            ['admin', 'member', 'members'],
            ['admin', 'member-series', 'members'],
            ['admin', 'approve-member', 'members'],
            ['admin', 'media-usage', 'media'],
            ['admin', 'reset-media-usage', 'media'],
            ['admin', 'galleries', 'galleries'],
            ['admin', 'humhub', 'humhub'],
            ['member', 'index', 'pages'],
        ];

        foreach ($cases as [$controllerId, $actionId, $expected]) {
            $this->assertSame(
                $expected,
                AdminHubService::activeTab($controllerId, $actionId),
                $controllerId . '/' . $actionId,
            );
        }
    }
}
