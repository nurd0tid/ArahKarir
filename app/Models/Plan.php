<?php

namespace App\Models;

use App\Enums\PlanDurationType;
use App\Enums\PlanStatus;
use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasPublicUlid;

    protected $fillable = ['code', 'name', 'slug', 'short_description', 'description', 'status', 'duration_type', 'duration_value', 'fixed_end_at', 'display_order', 'is_featured'];

    /** @return HasMany<PlanPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /** @return HasMany<PlanFeature, $this> */
    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function durationType(): PlanDurationType
    {
        return PlanDurationType::from((string) $this->getRawOriginal('duration_type'));
    }

    public function fixedEndAt(): ?CarbonImmutable
    {
        $value = $this->getRawOriginal('fixed_end_at');

        return $value === null ? null : CarbonImmutable::parse((string) $value);
    }

    /** @param Builder<Plan> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', PlanStatus::Active);
    }

    protected function casts(): array
    {
        return ['status' => PlanStatus::class, 'duration_type' => PlanDurationType::class, 'fixed_end_at' => 'immutable_datetime', 'is_featured' => 'boolean'];
    }
}
