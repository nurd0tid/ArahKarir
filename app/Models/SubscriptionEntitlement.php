<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionEntitlement extends Model
{
    protected $fillable = ['feature_key', 'value', 'source_plan_feature_id', 'snapshot_version'];

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<PlanFeature, $this> */
    public function sourcePlanFeature(): BelongsTo
    {
        return $this->belongsTo(PlanFeature::class);
    }

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
