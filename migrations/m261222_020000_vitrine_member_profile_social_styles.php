<?php

use humhub\components\Migration;

class m261222_020000_vitrine_member_profile_social_styles extends Migration
{
    public function up()
    {
        $this->safeAddColumn('vitrine_member_profile', 'website', $this->string(255)->null()->after('bio'));
        $this->safeAddColumn('vitrine_member_profile', 'contact_email', $this->string(255)->null()->after('website'));
        $this->safeAddColumn('vitrine_member_profile', 'facebook', $this->string(255)->null()->after('contact_email'));
        $this->safeAddColumn('vitrine_member_profile', 'linkedin', $this->string(255)->null()->after('facebook'));
        $this->safeAddColumn('vitrine_member_profile', 'instagram', $this->string(255)->null()->after('linkedin'));
        $this->safeAddColumn('vitrine_member_profile', 'behance', $this->string(255)->null()->after('instagram'));
        $this->safeAddColumn('vitrine_member_profile', 'flickr', $this->string(255)->null()->after('behance'));
        $this->safeAddColumn(
            'vitrine_member_profile',
            'default_series_display',
            $this->string(16)->notNull()->defaultValue('row')->after('veil_enabled'),
        );

        // Existing series used "row" only because it was the implicit default.
        // Let them inherit the new member-level default style until explicitly overridden.
        $this->update('vitrine_member_series', ['display_mode' => 'default'], ['display_mode' => 'row']);
    }

    public function down()
    {
        $this->update('vitrine_member_series', ['display_mode' => 'row'], ['display_mode' => 'default']);
        $this->safeDropColumn('vitrine_member_profile', 'default_series_display');
        $this->safeDropColumn('vitrine_member_profile', 'flickr');
        $this->safeDropColumn('vitrine_member_profile', 'behance');
        $this->safeDropColumn('vitrine_member_profile', 'instagram');
        $this->safeDropColumn('vitrine_member_profile', 'linkedin');
        $this->safeDropColumn('vitrine_member_profile', 'facebook');
        $this->safeDropColumn('vitrine_member_profile', 'contact_email');
        $this->safeDropColumn('vitrine_member_profile', 'website');
    }
}
