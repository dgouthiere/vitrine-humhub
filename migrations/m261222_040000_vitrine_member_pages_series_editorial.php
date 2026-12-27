<?php

use humhub\components\Migration;
use yii\db\Query;

class m261222_040000_vitrine_member_pages_series_editorial extends Migration
{
    public function up()
    {
        $this->safeAddColumn(
            'vitrine_member_profile',
            'slug',
            $this->string(160)->null()->after('user_id'),
        );
        $this->safeAddColumn(
            'vitrine_member_series',
            'intro',
            $this->text()->null()->after('title'),
        );
        $this->safeAddColumn(
            'vitrine_member_series',
            'cover_image_id',
            $this->integer()->null()->after('display_mode'),
        );

        $this->backfillProfileSlugs();
        $this->createIndex('idx-vitrine-member-profile-slug', 'vitrine_member_profile', 'slug', true);
    }

    public function down()
    {
        $this->dropIndex('idx-vitrine-member-profile-slug', 'vitrine_member_profile');
        $this->safeDropColumn('vitrine_member_series', 'cover_image_id');
        $this->safeDropColumn('vitrine_member_series', 'intro');
        $this->safeDropColumn('vitrine_member_profile', 'slug');
    }

    private function backfillProfileSlugs(): void
    {
        $rows = (new Query())
            ->select(['id', 'first_name', 'last_name', 'slug'])
            ->from('vitrine_member_profile')
            ->orderBy(['id' => SORT_ASC])
            ->all();

        $used = [];
        foreach ($rows as $row) {
            $existing = trim((string)($row['slug'] ?? ''));
            if ($existing !== '') {
                $used[$existing] = true;
            }
        }

        foreach ($rows as $row) {
            if (trim((string)($row['slug'] ?? '')) !== '') {
                continue;
            }

            $base = $this->slugify(trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? '')));
            if ($base === '') {
                $base = 'membre-' . (int)$row['id'];
            }
            if (strlen($base) > 140) {
                $base = rtrim(substr($base, 0, 140), '-');
            }

            $slug = $base;
            $suffix = 2;
            while (isset($used[$slug])) {
                $slug = $base . '-' . $suffix;
                $suffix++;
            }

            $used[$slug] = true;
            $this->update('vitrine_member_profile', ['slug' => $slug], ['id' => (int)$row['id']]);
        }
    }

    private function slugify(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $value = strtr($value, [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'Æ' => 'AE', 'æ' => 'ae',
            'Ç' => 'C', 'ç' => 'c',
            'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'Ñ' => 'N', 'ñ' => 'n',
            'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
            'Œ' => 'OE', 'œ' => 'oe',
            'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ý' => 'Y', 'Ÿ' => 'Y', 'ý' => 'y', 'ÿ' => 'y',
            'ß' => 'ss',
        ]);
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value);

        return trim((string)$value, '-');
    }
}
