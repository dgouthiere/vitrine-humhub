<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\components\PageChangeService;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use Yii;

class MemberPresentationRestoreTest extends VitrineIntegrationTestCase
{
    public function testSummaryDescribesSnapshotContent(): void
    {
        $presentation = MemberPresentation::find()->orderBy(['id' => SORT_ASC])->one();
        $this->assertNotNull($presentation, 'La base de test doit contenir au moins une présentation publiée.');

        $snapshot = $presentation->getDecodedSnapshot();
        $summary = MemberService::presentationSummary($presentation);

        $this->assertSame(count((array)($snapshot['series'] ?? [])), $summary['series']);
        $this->assertSame(trim((string)($snapshot['bio'] ?? '')) !== '', $summary['has_bio']);
        $this->assertSame(
            (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0) > 0,
            $summary['has_portrait'],
        );

        $photos = 0;
        foreach ((array)($snapshot['series'] ?? []) as $series) {
            $photos += count((array)($series['image_ids'] ?? []));
        }
        $this->assertSame($photos, $summary['photos']);
    }

    public function testRestorePresentationCopiesSnapshotBackIntoDraft(): void
    {
        $presentation = MemberPresentation::find()->orderBy(['id' => SORT_ASC])->one();
        $this->assertNotNull($presentation, 'La base de test doit contenir au moins une présentation publiée.');

        $profile = MemberProfile::findOne((int)$presentation->profile_id);
        $this->assertNotNull($profile);

        $snapshot = $presentation->getDecodedSnapshot();
        $snapshotSeries = array_values(array_filter((array)($snapshot['series'] ?? []), 'is_array'));
        $this->assertNotEmpty($snapshotSeries, 'La version de test doit contenir au moins une série.');

        // Diverge the draft from the published version.
        $profile->first_name = 'Brouillon';
        $profile->bio = 'Texte modifié dans le brouillon';
        $profile->save(false);
        foreach ($profile->getSeries()->all() as $series) {
            $this->assertTrue(MemberService::deleteSeries($profile, $series));
        }
        $this->assertSame(0, (int)$profile->getSeries()->count());
        $publishedCountBefore = (int)MemberPresentation::find()->where(['profile_id' => (int)$profile->id])->count();

        $profile = MemberProfile::findOne((int)$profile->id);
        $errors = MemberService::restorePresentation($profile, $presentation);
        $this->assertSame([], $errors);

        $restored = MemberProfile::findOne((int)$profile->id);
        $this->assertNotNull($restored);
        $this->assertSame(trim((string)($snapshot['first_name'] ?? '')), trim((string)$restored->first_name));
        $this->assertSame(trim((string)($snapshot['last_name'] ?? '')), trim((string)$restored->last_name));
        $this->assertSame(trim((string)($snapshot['bio'] ?? '')), trim((string)$restored->bio));
        $this->assertSame(count($snapshotSeries), (int)$restored->getSeries()->count());

        foreach ($snapshotSeries as $index => $row) {
            $restoredSeries = MemberSeries::find()
                ->where(['profile_id' => (int)$restored->id, 'sort_order' => $index])
                ->one();
            $this->assertNotNull($restoredSeries, 'La série restaurée doit conserver l’ordre publié.');
            $this->assertSame(trim((string)($row['title'] ?? '')), trim((string)$restoredSeries->title));
            $restoredIds = array_map(
                'intval',
                $restoredSeries->getPhotos()->select('image_id')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->column(),
            );
            $expectedIds = array_map('intval', (array)($row['image_ids'] ?? []));
            $this->assertSame($expectedIds, $restoredIds);
        }

        // Published history is never modified.
        $this->assertSame(
            $publishedCountBefore,
            (int)MemberPresentation::find()->where(['profile_id' => (int)$restored->id])->count(),
        );

        // Restoring the same version twice leaves the profile unchanged.
        PageChangeService::clearCache();
        $statusAfterFirst = (int)$restored->status;
        $errorsAgain = MemberService::restorePresentation($restored, $presentation);
        $this->assertSame([], $errorsAgain);
        $restoredAgain = MemberProfile::findOne((int)$restored->id);
        $this->assertSame($statusAfterFirst, (int)$restoredAgain->status);
    }
}
