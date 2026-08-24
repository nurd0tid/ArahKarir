<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    protected $fillable = [
        'provider', 'purpose',
        'cloudinary_public_id', 'resource_type', 'delivery_type', 'format', 'mime_type', 'bytes',
        'width', 'height', 'duration_seconds', 'checksum', 'provider_version', 'original_filename', 'folder', 'visibility', 'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $asset): void {
            $asset->public_id ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<MemberProfile, $this> */
    public function avatarProfiles(): HasMany
    {
        return $this->hasMany(MemberProfile::class, 'avatar_media_asset_id');
    }

    protected function casts(): array
    {
        return [
            'bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'float',
            'provider_version' => 'integer',
        ];
    }
}
