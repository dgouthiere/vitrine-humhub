<?php

use humhub\components\Migration;
use humhub\modules\vitrine\components\GalleryPresentation;

class m261227_030000_vitrine_series_remove_default_display extends Migration
{
    public function up()
    {
        $seriesSchema = $this->db->getTableSchema('vitrine_member_series', true);
        if ($seriesSchema === null) {
            return;
        }

        $profileSchema = $this->db->getTableSchema('vitrine_member_profile', true);
        if ($profileSchema !== null && $profileSchema->getColumn('default_series_display') !== null) {
            $profiles = $this->db->createCommand(
                'SELECT id, default_series_display FROM vitrine_member_profile'
            )->queryAll();

            foreach ($profiles as $profile) {
                $profileId = (int)($profile['id'] ?? 0);
                if ($profileId <= 0) {
                    continue;
                }
                $mode = GalleryPresentation::normalize((string)($profile['default_series_display'] ?? ''), 'row');
                $this->update(
                    'vitrine_member_series',
                    ['display_mode' => $mode],
                    ['profile_id' => $profileId, 'display_mode' => 'default'],
                );
            }
        }

        $this->update('vitrine_member_series', ['display_mode' => 'row'], ['display_mode' => 'default']);
        $this->update('vitrine_member_series', ['display_mode' => 'masonry'], ['display_mode' => 'mosaic']);
    }

    public function down()
    {
        // Data migration: the previous "default" value has no equivalent to restore safely.
    }
}
