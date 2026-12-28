<?php

use humhub\components\Migration;
use yii\db\Query;

/**
 * Align Vitrine member networks with HumHub's standard profile fields.
 *
 * - Copies legacy Vitrine fields into HumHub profile fields when those are empty.
 * - Moves Behance/Flickr to the new vitrine_member_link table.
 * - Drops the duplicated Vitrine columns (including the private contact email,
 *   now read from user.email).
 */
class m261228_040000_vitrine_member_hub_links extends Migration
{
    public function up()
    {
        $linkSchema = $this->db->getTableSchema('vitrine_member_link', true);
        if ($linkSchema === null) {
            $this->createTable('vitrine_member_link', [
                'id' => $this->primaryKey(),
                'profile_id' => $this->integer()->notNull(),
                'label' => $this->string(120)->notNull(),
                'url' => $this->string(500)->notNull(),
                'sort_order' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->dateTime()->null(),
                'updated_at' => $this->dateTime()->null(),
            ]);
            $this->createIndex('idx_vitrine_member_link_profile', 'vitrine_member_link', ['profile_id', 'sort_order']);
        }

        $profileSchema = $this->db->getTableSchema('vitrine_member_profile', true);
        if ($profileSchema === null) {
            return;
        }

        $legacyColumns = ['website', 'contact_email', 'facebook', 'linkedin', 'instagram', 'behance', 'flickr'];
        $hasLegacy = false;
        foreach ($legacyColumns as $column) {
            if ($profileSchema->getColumn($column) !== null) {
                $hasLegacy = true;
                break;
            }
        }

        if ($hasLegacy) {
            $select = ['id', 'user_id'];
            foreach ($legacyColumns as $column) {
                if ($profileSchema->getColumn($column) !== null) {
                    $select[] = $column;
                }
            }

            $rows = (new Query())->select($select)->from('vitrine_member_profile')->all($this->db);
            $now = date('Y-m-d H:i:s');
            $hubMap = [
                'website' => 'url',
                'facebook' => 'url_facebook',
                'linkedin' => 'url_linkedin',
                'instagram' => 'url_instagram',
            ];

            foreach ($rows as $row) {
                $profileId = (int)($row['id'] ?? 0);
                $userId = (int)($row['user_id'] ?? 0);
                if ($profileId <= 0 || $userId <= 0) {
                    continue;
                }

                $hubProfile = (new Query())
                    ->select(['url', 'url_facebook', 'url_linkedin', 'url_instagram'])
                    ->from('profile')
                    ->where(['user_id' => $userId])
                    ->one($this->db);

                if (is_array($hubProfile)) {
                    $updates = [];
                    foreach ($hubMap as $legacyField => $hubField) {
                        $legacyValue = trim((string)($row[$legacyField] ?? ''));
                        $hubValue = trim((string)($hubProfile[$hubField] ?? ''));
                        if ($legacyValue !== '' && $hubValue === '') {
                            $updates[$hubField] = $legacyValue;
                        }
                    }
                    if (!empty($updates)) {
                        $this->update('profile', $updates, ['user_id' => $userId]);
                    }
                }

                $extras = [
                    'Behance' => trim((string)($row['behance'] ?? '')),
                    'Flickr' => trim((string)($row['flickr'] ?? '')),
                ];
                $sortOrder = 10;
                foreach ($extras as $label => $url) {
                    if ($url === '') {
                        $sortOrder += 10;
                        continue;
                    }
                    $exists = (new Query())
                        ->from('vitrine_member_link')
                        ->where(['profile_id' => $profileId, 'url' => $url])
                        ->exists($this->db);
                    if (!$exists) {
                        $this->db->createCommand()->insert('vitrine_member_link', [
                            'profile_id' => $profileId,
                            'label' => $label,
                            'url' => $url,
                            'sort_order' => $sortOrder,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])->execute();
                    }
                    $sortOrder += 10;
                }
            }

            $freshSchema = $this->db->getTableSchema('vitrine_member_profile', true);
            foreach ($legacyColumns as $column) {
                if ($freshSchema !== null && $freshSchema->getColumn($column) !== null) {
                    $this->dropColumn('vitrine_member_profile', $column);
                }
            }
        }
    }

    public function down()
    {
        $profileSchema = $this->db->getTableSchema('vitrine_member_profile', true);
        if ($profileSchema !== null) {
            $columns = [
                'website' => $this->string(255)->null()->after('bio'),
                'contact_email' => $this->string(255)->null()->after('website'),
                'facebook' => $this->string(255)->null()->after('contact_email'),
                'linkedin' => $this->string(255)->null()->after('facebook'),
                'instagram' => $this->string(255)->null()->after('linkedin'),
                'behance' => $this->string(255)->null()->after('instagram'),
                'flickr' => $this->string(255)->null()->after('behance'),
            ];
            foreach ($columns as $name => $type) {
                if ($profileSchema->getColumn($name) === null) {
                    $this->addColumn('vitrine_member_profile', $name, $type);
                }
            }

            $rows = (new Query())
                ->select(['vp.id', 'vp.user_id', 'u.email'])
                ->from(['vp' => 'vitrine_member_profile'])
                ->leftJoin(['u' => 'user'], 'u.id = vp.user_id')
                ->all($this->db);

            foreach ($rows as $row) {
                $userId = (int)($row['user_id'] ?? 0);
                $profileId = (int)($row['id'] ?? 0);
                if ($userId <= 0 || $profileId <= 0) {
                    continue;
                }
                $hubProfile = (new Query())
                    ->select(['url', 'url_facebook', 'url_linkedin', 'url_instagram'])
                    ->from('profile')
                    ->where(['user_id' => $userId])
                    ->one($this->db);
                $updates = ['contact_email' => trim((string)($row['email'] ?? '')) ?: null];
                if (is_array($hubProfile)) {
                    $updates['website'] = trim((string)($hubProfile['url'] ?? '')) ?: null;
                    $updates['facebook'] = trim((string)($hubProfile['url_facebook'] ?? '')) ?: null;
                    $updates['linkedin'] = trim((string)($hubProfile['url_linkedin'] ?? '')) ?: null;
                    $updates['instagram'] = trim((string)($hubProfile['url_instagram'] ?? '')) ?: null;
                }
                $this->update('vitrine_member_profile', $updates, ['id' => $profileId]);
            }
        }

        $linkSchema = $this->db->getTableSchema('vitrine_member_link', true);
        if ($linkSchema !== null) {
            $this->dropTable('vitrine_member_link');
        }
    }
}
