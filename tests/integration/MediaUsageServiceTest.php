<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\vitrine\components\MediaUsageService;
use humhub\modules\vitrine\models\MediaUsage;
use Yii;

class MediaUsageServiceTest extends VitrineIntegrationTestCase
{
    public function testUntaggedGalleryImageIsRejected(): void
    {
        $fileId = $this->uniqueId();
        $this->insertGalleryImage($fileId, 0);

        $errors = MediaUsageService::validateAvailability([$fileId], MediaUsage::TARGET_PAGE, 123);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('tague Vitrine', $errors[0]);
    }

    public function testReservationWithoutExpiryAndReleaseWhenDeselected(): void
    {
        $fileId = $this->uniqueId();
        $otherFileId = $this->uniqueId();
        $errors = [];

        MediaUsageService::reserveTarget(
            MediaUsage::TARGET_PAGE,
            900001,
            [$fileId],
            [],
            null,
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);

        $usage = MediaUsage::findOne($fileId);
        $this->assertNotNull($usage);
        $this->assertSame(MediaUsage::STATE_RESERVED, $usage->state);
        $this->assertSame('Page test', $usage->target_label);
        $this->assertSame(1, (int)$usage->reserved_by);
        $this->assertNotNull($usage->reserved_at);

        // A reservation blocks another target.
        $errors = MediaUsageService::validateAvailability([$fileId], MediaUsage::TARGET_PAGE, 900002);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('deja reserve', $errors[0]);

        // Re-selecting the same target keeps the reservation, adding another file.
        $errors = [];
        MediaUsageService::reserveTarget(
            MediaUsage::TARGET_PAGE,
            900001,
            [$fileId, $otherFileId],
            [],
            null,
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);
        $this->assertNotNull(MediaUsage::findOne($fileId));
        $this->assertNotNull(MediaUsage::findOne($otherFileId));

        // Deselecting releases unused reservations of this target.
        $errors = [];
        MediaUsageService::reserveTarget(
            MediaUsage::TARGET_PAGE,
            900001,
            [$fileId],
            [],
            null,
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);
        $this->assertNull(MediaUsage::findOne($otherFileId));
        $this->assertNotNull(MediaUsage::findOne($fileId));
    }

    public function testPublicationResetRefusalAndCorrectionWindow(): void
    {
        $recentFileId = $this->uniqueId();
        $oldFileId = $this->uniqueId();
        $errors = [];

        MediaUsageService::publishTarget(
            MediaUsage::TARGET_PAGE,
            900010,
            [$recentFileId],
            [],
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);
        $recent = MediaUsage::findOne($recentFileId);
        $this->assertNotNull($recent);
        $this->assertSame(MediaUsage::STATE_PUBLISHED, $recent->state);
        $this->assertNotNull($recent->first_published_at);
        $this->assertNotNull($recent->last_published_at);

        $resetErrors = MediaUsageService::resetUsage($recentFileId);
        $this->assertNotEmpty($resetErrors);
        $this->assertStringContainsString('encore publie', $resetErrors[0]);
        $this->assertNotNull(MediaUsage::findOne($recentFileId));

        // Published less than 24h: withdrawing releases the file.
        MediaUsageService::withdrawTarget(MediaUsage::TARGET_PAGE, 900010, 1);
        $this->assertNull(MediaUsage::findOne($recentFileId));

        // Published more than 24h: withdrawing keeps a consumed history row.
        $errors = [];
        MediaUsageService::publishTarget(
            MediaUsage::TARGET_PAGE,
            900011,
            [$oldFileId],
            [],
            'Page test',
            1,
            $errors
        );
        Yii::$app->db->createCommand()->update(
            'vitrine_media_usage',
            ['first_published_at' => date('Y-m-d H:i:s', time() - MediaUsageService::CORRECTION_WINDOW_SECONDS - 60)],
            ['file_id' => $oldFileId]
        )->execute();

        MediaUsageService::withdrawTarget(MediaUsage::TARGET_PAGE, 900011, 1);
        $withdrawn = MediaUsage::findOne($oldFileId);
        $this->assertNotNull($withdrawn);
        $this->assertSame(MediaUsage::STATE_WITHDRAWN, $withdrawn->state);
        $this->assertNotNull($withdrawn->withdrawn_at);

        $this->assertSame([], MediaUsageService::resetUsage($oldFileId));
        $this->assertNull(MediaUsage::findOne($oldFileId));
    }

    public function testPublishingSelectionWithdrawsRemovedFiles(): void
    {
        $keptFileId = $this->uniqueId();
        $removedFileId = $this->uniqueId();
        $errors = [];

        MediaUsageService::publishTarget(
            MediaUsage::TARGET_PAGE,
            900020,
            [$keptFileId, $removedFileId],
            [],
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);

        Yii::$app->db->createCommand()->update(
            'vitrine_media_usage',
            ['first_published_at' => date('Y-m-d H:i:s', time() - MediaUsageService::CORRECTION_WINDOW_SECONDS - 60)],
            ['file_id' => [$keptFileId, $removedFileId]]
        )->execute();

        MediaUsageService::publishTarget(
            MediaUsage::TARGET_PAGE,
            900020,
            [$keptFileId],
            [],
            'Page test',
            1,
            $errors
        );
        $this->assertSame([], $errors);

        $kept = MediaUsage::findOne($keptFileId);
        $removed = MediaUsage::findOne($removedFileId);
        $this->assertSame(MediaUsage::STATE_PUBLISHED, $kept->state);
        $this->assertSame(MediaUsage::STATE_WITHDRAWN, $removed->state);
    }

    public function testWithdrawnFileIsConsumedExceptForSameCalendarEvent(): void
    {
        $fileId = $this->uniqueId();
        $usage = new MediaUsage([
            'file_id' => $fileId,
            'media_origin' => MediaUsage::ORIGIN_CALENDAR_FILE,
            'state' => MediaUsage::STATE_WITHDRAWN,
            'target_type' => MediaUsage::TARGET_CALENDAR_EVENT,
            'target_id' => 42,
            'target_label' => 'Evenement #42',
            'withdrawn_at' => date('Y-m-d H:i:s'),
        ]);
        $this->assertTrue($usage->save(false));

        $otherEventErrors = MediaUsageService::validateAvailability([$fileId], MediaUsage::TARGET_CALENDAR_EVENT, 43);
        $this->assertNotEmpty($otherEventErrors);
        $this->assertStringContainsString('deja ete utilise', $otherEventErrors[0]);

        $pageErrors = MediaUsageService::validateAvailability([$fileId], MediaUsage::TARGET_PAGE, 9);
        $this->assertNotEmpty($pageErrors);

        $sameEventErrors = MediaUsageService::validateAvailability([$fileId], MediaUsage::TARGET_CALENDAR_EVENT, 42);
        $this->assertSame([], $sameEventErrors);
    }

    public function testWithdrawForTagRemovalIsAlwaysDefinitive(): void
    {
        $fileId = $this->uniqueId();
        $imageId = $this->insertGalleryImage($fileId, 1);
        $errors = [];

        MediaUsageService::publishTarget(
            MediaUsage::TARGET_PAGE,
            900030,
            [$fileId],
            [],
            'Page test',
            1,
            $errors
        );
        $this->assertSame(MediaUsage::STATE_PUBLISHED, MediaUsage::findOne($fileId)->state);

        MediaUsageService::withdrawForTagRemoval($imageId, 1);
        $usage = MediaUsage::findOne($fileId);
        $this->assertNotNull($usage);
        $this->assertSame(MediaUsage::STATE_WITHDRAWN, $usage->state);
        $this->assertNotNull($usage->withdrawn_at);

        // A reserved tag removal simply releases the reservation.
        $reservedFileId = $this->uniqueId();
        $reservedImageId = $this->insertGalleryImage($reservedFileId, 1);
        $errors = [];
        MediaUsageService::reserveTarget(
            MediaUsage::TARGET_PAGE,
            900031,
            [$reservedFileId],
            [],
            null,
            'Page test',
            1,
            $errors
        );
        $this->assertSame(MediaUsage::STATE_RESERVED, MediaUsage::findOne($reservedFileId)->state);
        MediaUsageService::withdrawForTagRemoval($reservedImageId, 1);
        $this->assertNull(MediaUsage::findOne($reservedFileId));
    }

    public function testResetUsageOnMissingRow(): void
    {
        $errors = MediaUsageService::resetUsage($this->uniqueId());
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString("n a pas d historique", $errors[0]);
    }

    private function uniqueId(): int
    {
        return random_int(700000000, 899999999);
    }

    private function insertGalleryImage(int $fileId, int $isVitrine): int
    {
        Yii::$app->db->createCommand()->insert('gallery_plus_image', [
            'gallery_id' => 1,
            'file_id' => $fileId,
            'sort_order' => 0,
            'is_vitrine' => $isVitrine,
            'created_at' => date('Y-m-d H:i:s'),
        ])->execute();

        return (int)Yii::$app->db->getLastInsertID();
    }
}
