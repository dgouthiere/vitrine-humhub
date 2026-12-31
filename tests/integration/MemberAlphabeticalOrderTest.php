<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\BuilderService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\Page;
use Yii;
use yii\helpers\Json;

class MemberAlphabeticalOrderTest extends VitrineIntegrationTestCase
{
    public function testPublicMembersAreAlphabeticalWhileHubKeepsManualOrder(): void
    {
        $userIdBase = (int)Yii::$app->db->createCommand('SELECT COALESCE(MAX(id), 0) + 10000 FROM user')->queryScalar();
        $suffix = bin2hex(random_bytes(4));

        // Hub order: Bert (5), Alice (10), Zoé (500). Alpha order: Alice, Zoé, Bert.
        $zoe = $this->createPublishedMember($userIdBase + 1, 'Zoé', 'Aaats', 500, 'alpha-zoe-' . $suffix);
        $alice = $this->createPublishedMember($userIdBase + 2, 'Alice', 'Aaats', 10, 'alpha-alice-' . $suffix);
        $bert = $this->createPublishedMember($userIdBase + 3, 'Bert', 'Zzarts', 5, 'alpha-bert-' . $suffix);
        $createdIds = [$zoe['id'], $alice['id'], $bert['id']];
        $createdSlugs = [$zoe['slug'], $alice['slug'], $bert['slug']];

        $hubItems = array_values(array_filter(
            MemberService::publishedProfilePresentations(),
            static fn (array $item): bool => in_array((int)$item['profile']->id, $createdIds, true),
        ));
        $this->assertSame(
            ['Bert Zzarts', 'Alice Aaats', 'Zoé Aaats'],
            array_map(static fn (array $item): string => trim($item['profile']->first_name . ' ' . $item['profile']->last_name), $hubItems),
            'L’ordre du hub (sort_order) doit rester disponible pour l’administration.',
        );

        $publicItems = array_values(array_filter(
            MemberService::publishedProfilePresentations(true),
            static fn (array $item): bool => in_array((int)$item['profile']->id, $createdIds, true),
        ));
        $this->assertSame(
            ['Alice Aaats', 'Zoé Aaats', 'Bert Zzarts'],
            array_map(static fn (array $item): string => trim($item['profile']->first_name . ' ' . $item['profile']->last_name), $publicItems),
            'L’ordre public doit trier par nom puis prénom.',
        );

        $directory = array_values(array_filter(
            MemberService::publishedMemberDirectory(),
            static fn (array $member): bool => in_array($member['profile_id'], $createdIds, true),
        ));
        $this->assertSame(['Alice Aaats', 'Zoé Aaats', 'Bert Zzarts'], array_column($directory, 'name'));

        $cards = array_values(array_filter(
            MemberService::publishedMemberCards(false),
            static fn (array $card): bool => in_array((int)$card['profile_id'], $createdIds, true),
        ));
        $this->assertSame(['Alice Aaats', 'Zoé Aaats', 'Bert Zzarts'], array_column($cards, 'display_name'));

        $names = array_values(array_filter(
            MemberService::publishedMemberNames(),
            static fn (array $item): bool => in_array($item['slug'], $createdSlugs, true),
        ));
        $this->assertSame(['Alice Aaats', 'Zoé Aaats', 'Bert Zzarts'], array_column($names, 'name'));

        $page = Page::find()->where(['slug' => 'nos-membres'])->one();
        if ($page === null) {
            $this->markTestSkipped('Page « nos-membres » absente de la base de test.');
            return;
        }

        $builderMembers = array_values(array_filter(
            BuilderService::publishedMemberIndex($page),
            static fn (array $member): bool => in_array((int)$member['profile_id'], $createdIds, true),
        ));
        $this->assertSame(['Alice Aaats', 'Zoé Aaats', 'Bert Zzarts'], array_column($builderMembers, 'name'));

        foreach ($builderMembers as $member) {
            $url = (string)($member['url'] ?? '');
            $this->assertStringContainsString('/vitrine/admin/member', $url);
            $this->assertStringContainsString('id=' . (int)$member['profile_id'], $url);
            $this->assertStringContainsString('from=nos-membres', $url);
            $this->assertStringContainsString('returnPage=' . (int)$page->id, $url);
        }
    }

    /**
     * @return array{id: int, slug: string}
     */
    private function createPublishedMember(int $userId, string $firstName, string $lastName, int $sortOrder, string $slug): array
    {
        $now = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->insert('vitrine_member_profile', [
            'user_id' => $userId,
            'slug' => $slug,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'bio' => 'Profil de test',
            'status' => MemberProfile::STATUS_APPROVED,
            'sort_order' => $sortOrder,
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();
        $profileId = (int)Yii::$app->db->getLastInsertID();
        $profile = MemberProfile::findOne($profileId);
        $this->assertNotNull($profile);

        Yii::$app->db->createCommand()->insert('vitrine_member_presentation', [
            'profile_id' => $profileId,
            'snapshot_json' => Json::encode(MemberService::buildSnapshot($profile), JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
        ])->execute();

        return ['id' => $profileId, 'slug' => $slug];
    }
}
