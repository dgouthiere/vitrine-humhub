<?php

use humhub\components\Migration;
use yii\db\Query;

class m261224_000000_vitrine_candidate_photos extends Migration
{
    public function up()
    {
        $this->createTable('vitrine_candidate_photo', [
            'id' => $this->primaryKey(),
            'image_id' => $this->integer()->notNull(),
            'created_by' => $this->integer()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx_vitrine_candidate_photo_image', 'vitrine_candidate_photo', 'image_id', true);

        // Backfill from the former reserved GalleryPlus tag.
        $tagType = 'humhub\\modules\\gallery_plus\\models\\GalleryImageTag';
        $imageModel = 'humhub\\modules\\gallery_plus\\models\\GalleryImage';
        $imageIds = (new Query())
            ->select('c.object_id')
            ->distinct()
            ->from(['ctr' => 'content_tag_relation'])
            ->innerJoin(['ct' => 'content_tag'], 'ct.id = ctr.tag_id')
            ->innerJoin(['c' => 'content'], 'c.id = ctr.content_id')
            ->where([
                'ct.name' => 'Vitrine',
                'ct.type' => $tagType,
                'ct.module_id' => 'gallery_plus',
                'c.object_model' => $imageModel,
            ])
            ->column();

        $now = date('Y-m-d H:i:s');
        foreach ($imageIds as $imageId) {
            $imageId = (int)$imageId;
            if ($imageId <= 0) {
                continue;
            }
            $exists = (new Query())
                ->from('vitrine_candidate_photo')
                ->where(['image_id' => $imageId])
                ->exists();
            if (!$exists) {
                $this->insert('vitrine_candidate_photo', [
                    'image_id' => $imageId,
                    'created_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Remove the old reserved tag relations and tag definitions.
        $tagIds = (new Query())
            ->select('id')
            ->from('content_tag')
            ->where([
                'name' => 'Vitrine',
                'type' => $tagType,
                'module_id' => 'gallery_plus',
            ])
            ->column();

        if (!empty($tagIds)) {
            $tagIds = array_values(array_map('intval', $tagIds));
            $this->delete('content_tag_relation', ['tag_id' => $tagIds]);
            if ($this->db->getTableSchema('gallery_plus_tag_addition', true) !== null) {
                $this->delete('gallery_plus_tag_addition', ['tag_id' => $tagIds]);
            }
            $this->delete('content_tag', ['id' => $tagIds]);
        }
    }

    public function down()
    {
        $this->dropTable('vitrine_candidate_photo');
    }
}
