<?php

use humhub\components\Migration;

class m261222_000000_vitrine_members extends Migration
{
    public function up()
    {
        $this->createTable('vitrine_member_profile', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'first_name' => $this->string(120)->null(),
            'last_name' => $this->string(120)->null(),
            'bio' => $this->text()->null(),
            'portrait_file_id' => $this->integer()->null(),
            'status' => $this->tinyInteger()->notNull()->defaultValue(0),
            'rejection_reason' => $this->string(500)->null(),
            'sort_order' => $this->integer()->null(),
            'submitted_at' => $this->dateTime()->null(),
            'approved_at' => $this->dateTime()->null(),
            'approved_by' => $this->integer()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
        ]);
        $this->createIndex('idx_vitrine_member_user', 'vitrine_member_profile', 'user_id', true);
        $this->createIndex('idx_vitrine_member_status_order', 'vitrine_member_profile', ['status', 'sort_order']);

        $this->createTable('vitrine_member_series', [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer()->notNull(),
            'title' => $this->string(255)->notNull(),
            'display_mode' => $this->string(16)->notNull()->defaultValue('row'),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx_vitrine_member_series_profile', 'vitrine_member_series', ['profile_id', 'sort_order']);

        $this->createTable('vitrine_member_series_photo', [
            'id' => $this->primaryKey(),
            'series_id' => $this->integer()->notNull(),
            'image_id' => $this->integer()->notNull(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx_vitrine_member_photo_series', 'vitrine_member_series_photo', ['series_id', 'sort_order']);
        $this->createIndex('idx_vitrine_member_photo_unique', 'vitrine_member_series_photo', ['series_id', 'image_id'], true);
        $this->createIndex('idx_vitrine_member_photo_image', 'vitrine_member_series_photo', 'image_id');

        $this->createTable('vitrine_member_presentation', [
            'id' => $this->primaryKey(),
            'profile_id' => $this->integer()->notNull(),
            'portrait_file_id' => $this->integer()->null(),
            'snapshot_json' => $this->text()->notNull(),
            'created_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
        ]);
        $this->createIndex('idx_vitrine_member_presentation_profile', 'vitrine_member_presentation', ['profile_id', 'id']);
        $this->createIndex('idx_vitrine_member_presentation_portrait', 'vitrine_member_presentation', 'portrait_file_id');
    }

    public function down()
    {
        $this->dropTable('vitrine_member_presentation');
        $this->dropTable('vitrine_member_series_photo');
        $this->dropTable('vitrine_member_series');
        $this->dropTable('vitrine_member_profile');
    }
}
