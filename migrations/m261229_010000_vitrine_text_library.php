<?php

use humhub\components\Migration;
use yii\db\Query;

/**
 * Editorial text library for the Circle (independent from HumHub spaces) and
 * migration of the existing "À propos" page text container to the new
 * "editorial_text" container type.
 */
class m261229_010000_vitrine_text_library extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_text', true);
        if ($schema === null) {
            $this->createTable('vitrine_text', [
                'id' => $this->primaryKey(),
                'title' => $this->string(255)->notNull(),
                'subtitle' => $this->string(255)->null(),
                'body' => $this->text()->null(),
                'cover_file_id' => $this->integer()->null(),
                'created_at' => $this->dateTime()->null(),
                'updated_at' => $this->dateTime()->null(),
                'created_by' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
            ]);
            $this->createIndex('idx_vitrine_text_updated', 'vitrine_text', ['updated_at', 'id']);
        }

        // Migrate the existing "À propos" page text container into the library.
        $page = (new Query())
            ->select(['id'])
            ->from('vitrine_page')
            ->where(['slug' => 'a-propos'])
            ->one($this->db);

        if (!is_array($page)) {
            return;
        }

        $container = (new Query())
            ->select(['id', 'settings_json', 'content_json'])
            ->from('vitrine_container')
            ->where(['page_id' => (int)$page['id'], 'type' => 'text'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->one($this->db);

        if (!is_array($container)) {
            return;
        }

        $content = json_decode((string)$container['content_json'], true);
        if (!is_array($content)) {
            return;
        }

        $title = trim((string)($content['title'] ?? ''));
        $eyebrow = trim((string)($content['eyebrow'] ?? ''));
        $body = (string)($content['body'] ?? '');
        if (trim($body) === '') {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->insert('vitrine_text', [
            'title' => 'À propos du Cercle',
            'subtitle' => $eyebrow !== '' ? $eyebrow : null,
            'body' => $body,
            'created_at' => $now,
            'updated_at' => $now,
            'created_by' => 1,
            'updated_by' => 1,
        ]);
        $textId = (int)$this->db->getLastInsertID();

        $newContent = [
            'text_id' => $textId,
            'eyebrow' => $eyebrow,
            'title' => $title,
        ];

        $this->update('vitrine_container', [
            'type' => 'editorial_text',
            'content_json' => json_encode($newContent, JSON_UNESCAPED_UNICODE),
            'updated_at' => $now,
        ], ['id' => (int)$container['id']]);
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_text', true);
        if ($schema !== null) {
            $this->dropTable('vitrine_text');
        }
    }
}
