<?php

namespace App\Models;

use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property AvatarKind|null $avatar_kind
 * @property EducationChoice|null $major_choice
 * @property EducationChoice|null $university_choice
 */
class MemberProfile extends Model
{
    protected $fillable = [
        'username', 'phone_whatsapp', 'province_id', 'city_id', 'university_choice',
        'university_id', 'university_other', 'major_choice', 'major_id', 'major_other',
        'graduation_year', 'know_us_from', 'avatar_kind',
        'avatar_media_asset_id', 'completion_percent', 'profile_completed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $profile): void {
            $profile->public_id ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<University, $this> */
    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    /** @return BelongsTo<Major, $this> */
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function avatarMediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'avatar_media_asset_id');
    }

    protected function casts(): array
    {
        return [
            'completion_percent' => 'integer',
            'profile_completed_at' => 'immutable_datetime',
            'graduation_year' => 'integer',
            'university_choice' => EducationChoice::class,
            'major_choice' => EducationChoice::class,
            'avatar_kind' => AvatarKind::class,
        ];
    }
}
