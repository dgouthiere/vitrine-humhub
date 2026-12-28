<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\user\models\User;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\components\PageChangeService;
use humhub\modules\vitrine\models\MemberLink;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use Yii;
use yii\helpers\Json;

class MemberRepublishTest extends VitrineIntegrationTestCase
{
    public function testRecreatedExtraLinksDoNotFlagProfileAsModified(): void
    {
        $now = date('Y-m-d H:i:s');
        $userId = (int)Yii::$app->db->createCommand('SELECT COALESCE(MAX(id), 0) + 10000 FROM user')->queryScalar();
        Yii::$app->db->createCommand()->insert('vitrine_member_profile', [
            'user_id' => $userId,
            'slug' => 'republish-test-' . bin2hex(random_bytes(4)),
            'first_name' => 'Test',
            'last_name' => 'Republier',
            'bio' => 'Profil de test',
            'status' => MemberProfile::STATUS_APPROVED,
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();
        $profileId = (int)Yii::$app->db->getLastInsertID();

        $link = new MemberLink([
            'profile_id' => $profileId,
            'label' => 'Flickr',
            'url' => 'https://www.flickr.com/photos/test',
            'sort_order' => 10,
        ]);
        $this->assertTrue($link->save(false));

        $profile = MemberProfile::findOne($profileId);
        $this->assertNotNull($profile);
        $snapshot = MemberService::buildSnapshot($profile);

        Yii::$app->db->createCommand()->insert('vitrine_member_presentation', [
            'profile_id' => $profileId,
            'snapshot_json' => Json::encode($snapshot, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
        ])->execute();

        // Saving the profile form deletes and recreates extra links (new IDs/keys).
        $this->assertSame(1, MemberLink::deleteAll(['profile_id' => $profileId]));
        $recreated = new MemberLink([
            'profile_id' => $profileId,
            'label' => 'Flickr',
            'url' => 'https://www.flickr.com/photos/test',
            'sort_order' => 10,
        ]);
        $this->assertTrue($recreated->save(false));

        PageChangeService::clearCache();
        $summary = PageChangeService::memberChangeSummary($profile);
        $this->assertFalse($summary['has_changes'], 'Recréer un lien à l’identique ne doit pas marquer le profil modifié.');

        $recreated->url = 'https://www.flickr.com/photos/other';
        $this->assertTrue($recreated->save(false));
        PageChangeService::clearCache();
        $summary = PageChangeService::memberChangeSummary($profile);
        $this->assertTrue($summary['has_changes'], 'Une modification réelle d’un lien doit être détectée.');
    }

    public function testRepublishingPublishedMemberIncludesCurrentHumHubLinks(): void
    {
        $profile = $this->findApprovablePublishedProfile();
        $user = User::findOne((int)$profile->user_id);
        $this->assertNotNull($user);
        $this->assertNotNull($user->profile);

        $testUrl = 'https://www.facebook.com/republish-test-' . bin2hex(random_bytes(3));
        $user->profile->url_facebook = $testUrl;
        $this->assertTrue($user->profile->save(false));

        $presentationBefore = MemberPresentation::find()
            ->where(['profile_id' => (int)$profile->id])
            ->count();
        $latestBefore = (int)MemberPresentation::find()
            ->where(['profile_id' => (int)$profile->id])
            ->max('id');

        $presentation = MemberService::approve($profile, 1);
        $this->assertGreaterThan($latestBefore, (int)$presentation->id);
        $this->assertSame((int)$presentationBefore + 1, (int)MemberPresentation::find()
            ->where(['profile_id' => (int)$profile->id])
            ->count());

        $snapshot = $presentation->getDecodedSnapshot();
        $facebookUrls = array_column(
            array_filter((array)($snapshot['links'] ?? []), static fn (array $link): bool => ($link['key'] ?? '') === 'facebook'),
            'url',
        );
        $this->assertContains($testUrl, $facebookUrls);

        PageChangeService::clearCache();
        $summary = PageChangeService::memberChangeSummary($profile);
        $this->assertFalse($summary['has_changes']);
    }

    private function findApprovablePublishedProfile(): MemberProfile
    {
        $profiles = MemberProfile::find()
            ->where(['status' => MemberProfile::STATUS_APPROVED])
            ->andWhere(['is not', 'portrait_file_id', null])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        foreach ($profiles as $profile) {
            if (empty(MemberService::validateProfileForSubmission($profile))) {
                return $profile;
            }
        }

        $this->fail('Aucun membre publié approuvable disponible dans la base de test.');
    }
}
