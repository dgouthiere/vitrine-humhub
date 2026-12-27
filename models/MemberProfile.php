<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\file\models\File;
use humhub\modules\user\models\User;
use Yii;
use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $slug
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $bio
 * @property string|null $background_color
 * @property int $veil_enabled
 * @property string $default_series_display
 * @property int $vellum_duration_ms
 * @property string|null $website
 * @property string|null $contact_email
 * @property string|null $facebook
 * @property string|null $linkedin
 * @property string|null $instagram
 * @property string|null $behance
 * @property string|null $flickr
 * @property int|null $portrait_file_id
 * @property int $status
 * @property string|null $rejection_reason
 * @property int|null $sort_order
 * @property string|null $submitted_at
 * @property string|null $approved_at
 * @property int|null $approved_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property-read User $user
 * @property-read File|null $portraitFile
 * @property-read MemberSeries[] $series
 * @property-read MemberPresentation[] $presentations
 */
class MemberProfile extends ActiveRecord
{
    public const STATUS_DRAFT = 0;
    public const STATUS_SUBMITTED = 1;
    public const STATUS_APPROVED = 2;
    public const STATUS_REJECTED = 3;

    public static function tableName()
    {
        return 'vitrine_member_profile';
    }

    public function rules()
    {
        return [
            [['user_id'], 'required'],
            [['user_id', 'portrait_file_id', 'sort_order', 'approved_by'], 'integer'],
            [['slug'], 'trim'],
            [['slug'], 'string', 'max' => 160],
            [['first_name', 'last_name', 'rejection_reason'], 'trim'],
            [['first_name', 'last_name'], 'string', 'max' => 120],
            [['bio'], 'trim'],
            [['bio'], 'string', 'max' => 4000],
            [['website', 'contact_email', 'facebook', 'linkedin', 'instagram', 'behance', 'flickr'], 'trim'],
            [['website', 'contact_email', 'facebook', 'linkedin', 'instagram', 'behance', 'flickr'], 'string', 'max' => 255],
            [['vellum_duration_ms'], 'integer', 'min' => 300, 'max' => 3000],
            [['background_color'], 'trim'],
            [['background_color'], 'match', 'pattern' => '/^#[0-9a-f]{6}$/', 'message' => 'La couleur de fond doit être au format #RRGGBB.'],
            [['slug', 'background_color', 'veil_enabled', 'website', 'contact_email', 'facebook', 'linkedin', 'instagram', 'behance', 'flickr', 'vellum_duration_ms'], 'safe'],
            [['veil_enabled'], 'boolean'],
            [['rejection_reason'], 'string', 'max' => 500],
            [['status'], 'in', 'range' => array_keys(self::statusOptions())],
        ];
    }

    public function beforeValidate()
    {
        if ($this->hasAttribute('background_color') && trim((string)$this->background_color) === '') {
            $this->background_color = null;
        }

        return parent::beforeValidate();
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Brouillon',
            self::STATUS_SUBMITTED => 'En attente de validation',
            self::STATUS_APPROVED => 'Validé',
            self::STATUS_REJECTED => 'Refusé',
        ];
    }

    public function attributeLabels()
    {
        return [
            'user_id' => 'Utilisateur',
            'slug' => 'Adresse de la page membre',
            'first_name' => 'Prénom',
            'last_name' => 'Nom',
            'bio' => 'Présentation',
            'website' => 'Site web personnel',
            'contact_email' => 'Email (facultatif)',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            'instagram' => 'Instagram',
            'behance' => 'Behance',
            'flickr' => 'Flickr',
            'background_color' => 'Couleur de fond',
            'veil_enabled' => 'Voile de révélation',
            'vellum_duration_ms' => 'Durée de lever du papier calque',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getPortraitFile(): ActiveQuery
    {
        return $this->hasOne(File::class, ['id' => 'portrait_file_id']);
    }

    public function getSeries(): ActiveQuery
    {
        return $this->hasMany(MemberSeries::class, ['profile_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getPresentations(): ActiveQuery
    {
        return $this->hasMany(MemberPresentation::class, ['profile_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    public function getDisplayName(): string
    {
        return trim(trim((string)$this->first_name) . ' ' . trim((string)$this->last_name));
    }

    public function getStatusLabel(): string
    {
        $options = self::statusOptions();

        return $options[(int)$this->status] ?? '';
    }

    public function isDraft(): bool
    {
        return (int)$this->status === self::STATUS_DRAFT;
    }

    public function isSubmitted(): bool
    {
        return (int)$this->status === self::STATUS_SUBMITTED;
    }

    public function isApproved(): bool
    {
        return (int)$this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return (int)$this->status === self::STATUS_REJECTED;
    }

    public function hasPublishedPresentation(): bool
    {
        return MemberPresentation::find()->where(['profile_id' => $this->id])->exists();
    }

    public function markDraftAfterEdit(): void
    {
        if ((int)$this->status !== self::STATUS_DRAFT) {
            $this->status = self::STATUS_DRAFT;
            $this->submitted_at = null;
            $this->rejection_reason = null;
        }
    }

    public static function findOrCreateForUser(int $userId): self
    {
        $profile = static::find()->where(['user_id' => $userId])->one();

        if ($profile !== null) {
            return $profile;
        }

        $profile = new static([
            'user_id' => $userId,
            'status' => self::STATUS_DRAFT,
        ]);
        $profile->save(false);

        return $profile;
    }
}
