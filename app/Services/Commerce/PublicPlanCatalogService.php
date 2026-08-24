<?php

namespace App\Services\Commerce;

use App\Data\Commerce\PublicPlanCard;
use App\Enums\PlanDurationType;
use App\Enums\PlanStatus;
use App\Models\Plan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Number;
use Throwable;

final class PublicPlanCatalogService
{
    /** @return list<PublicPlanCard> */
    public function plans(): array
    {
        try {
            $plans = Plan::query()
                ->where('status', PlanStatus::Active)
                ->whereIn('code', ['FOCUS_STAGE_1', 'COMPLETE', 'FOCUS_STAGE_2'])
                ->with(['planFeatures.feature', 'prices' => fn ($query) => $query->current()->orderByDesc('id')])
                ->get()
                ->sortBy(fn (Plan $plan): int => match ((string) $plan->code) {
                    'FOCUS_STAGE_1' => 1,
                    'COMPLETE' => 2,
                    'FOCUS_STAGE_2' => 3,
                    default => 99,
                })
                ->values();
        } catch (Throwable $exception) {
            Log::warning('public_plan_catalog_unavailable', ['exception_class' => $exception::class]);

            return [];
        }

        $benefitUniverse = $this->benefitUniverse($plans);

        return $plans->map(function (Plan $plan) use ($benefitUniverse): ?PublicPlanCard {
            $price = $plan->prices->first();
            if ($price === null) {
                return null;
            }

            $included = $plan->planFeatures->pluck('feature.key')->filter()->flip();
            $benefits = $benefitUniverse->map(fn (array $benefit): array => [
                'label' => $benefit['label'],
                'included' => $included->has($benefit['key']),
            ])->all();

            return new PublicPlanCard(
                code: (string) $plan->code,
                name: (string) $plan->name,
                description: (string) $plan->short_description,
                price: $this->money((int) $price->amount_minor, (string) $price->currency),
                originalPrice: $price->original_amount_minor === null ? null : $this->money((int) $price->original_amount_minor, (string) $price->currency),
                duration: $this->duration($plan),
                benefits: $benefits,
                featured: (bool) $plan->is_featured,
            );
        })->filter()->values()->all();
    }

    /**
     * @param  Collection<int, Plan>  $plans
     * @return Collection<int, array{key: string, label: string}>
     */
    private function benefitUniverse(Collection $plans): Collection
    {
        return $plans
            ->flatMap(fn (Plan $plan) => $plan->planFeatures)
            ->sortBy('display_order')
            ->unique('feature.key')
            ->map(fn ($feature): array => [
                'key' => (string) $feature->feature->key,
                'label' => (string) ($feature->public_label ?: $feature->feature->name),
            ])
            ->values();
    }

    private function money(int $amountMinor, string $currency): string
    {
        return Number::currency($amountMinor / 100, in: $currency, locale: 'id');
    }

    private function duration(Plan $plan): string
    {
        return match ($plan->durationType()) {
            PlanDurationType::Days => $plan->duration_value.' hari',
            PlanDurationType::Months => $plan->duration_value.' bulan',
            PlanDurationType::FixedEnd => 'sampai '.$plan->fixedEndAt()?->locale('id')->translatedFormat('d M Y'),
        };
    }
}
