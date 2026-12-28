<?php

use humhub\components\Migration;
use yii\db\Query;

class m261228_000000_vitrine_post_journal extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_post_tag', true);
        if ($schema === null) {
            $this->createTable('vitrine_post_tag', [
                'post_id' => $this->integer()->notNull(),
                'is_vitrine' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'tagged_at' => $this->dateTime()->null(),
                'tagged_by' => $this->integer()->null(),
                'updated_at' => $this->dateTime()->null(),
                'PRIMARY KEY (post_id)',
            ]);
            $this->createIndex('idx_vitrine_post_tag_is_vitrine', 'vitrine_post_tag', 'is_vitrine');
        }

        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema === null) {
            $this->createTable('vitrine_post_presentation', [
                'post_id' => $this->integer()->notNull(),
                'cover_file_id' => $this->integer()->null(),
                'presentation' => $this->string(24)->notNull()->defaultValue('classic'),
                'text_side' => $this->string(8)->notNull()->defaultValue('left'),
                'text_width' => $this->integer()->notNull()->defaultValue(40),
                'presentation_options' => $this->text()->null(),
                'category' => $this->string(64)->null(),
                'featured_image_width' => $this->integer()->notNull()->defaultValue(30),
                'slug' => $this->string(160)->notNull(),
                'created_at' => $this->dateTime()->null(),
                'updated_at' => $this->dateTime()->null(),
                'PRIMARY KEY (post_id)',
            ]);
            $this->createIndex('idx_vitrine_post_presentation_slug', 'vitrine_post_presentation', 'slug', true);
            $this->createIndex('idx_vitrine_post_presentation_category', 'vitrine_post_presentation', 'category');
        }

        // Allow authors to give posts a title (used as the Journal article title).
        $exists = (new Query())
            ->from('{{%setting}}')
            ->where(['module_id' => 'post', 'name' => 'titleMode'])
            ->exists($this->db);
        if ($exists) {
            $this->update('{{%setting}}', ['value' => 'optional'], [
                'module_id' => 'post',
                'name' => 'titleMode',
            ]);
        } else {
            $this->insert('{{%setting}}', [
                'name' => 'titleMode',
                'value' => 'optional',
                'module_id' => 'post',
            ]);
        }
    }

    public function down()
    {
        $this->dropTable('vitrine_post_presentation');
        $this->dropTable('vitrine_post_tag');
    }
}
