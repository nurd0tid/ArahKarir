<?php

namespace Database\Seeders;

use App\Enums\AvatarKind;
use App\Enums\EducationChoice;
use App\Enums\PlanDurationType;
use App\Enums\PlanStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\City;
use App\Models\Feature;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\Province;
use App\Models\Season;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class CommerceDemoSeeder extends Seeder
{
    /** @var array<string, array{name: string, price: int, duration: int, features: list<string>}> */
    private const PLANS = [
        'FREE' => ['name' => 'Akses Gratis', 'price' => 0, 'duration' => 36500, 'features' => ['catalog.all_stages.read', 'exam.sample.execute', 'flashcard.preview.read', 'group.free.read', 'performance.own.read']],
        'FOCUS_STAGE_1' => ['name' => 'Fokus Tahap 1', 'price' => 29900000, 'duration' => 3, 'features' => ['stage.1.tryout.execute', 'stage.1.booster.execute', 'stage.1.material.read', 'stage.1.recording.read', 'live_class.premium.join', 'recording.premium.read', 'flashcard.full.read', 'group.premium.read', 'performance.full.read']],
        'FOCUS_STAGE_2' => ['name' => 'Fokus Tahap 2', 'price' => 34900000, 'duration' => 3, 'features' => ['stage.2.tryout.execute', 'stage.2.booster.execute', 'stage.2.material.read', 'stage.2.recording.read', 'live_class.premium.join', 'recording.premium.read', 'flashcard.full.read', 'group.premium.read', 'performance.full.read']],
        'COMPLETE' => ['name' => 'Program Lengkap', 'price' => 69900000, 'duration' => 6, 'features' => ['stage.1.tryout.execute', 'stage.1.booster.execute', 'stage.1.material.read', 'stage.1.recording.read', 'stage.2.tryout.execute', 'stage.2.booster.execute', 'stage.2.material.read', 'stage.2.recording.read', 'stage.3.tryout.execute', 'stage.3.booster.execute', 'stage.3.material.read', 'stage.3.recording.read', 'live_class.premium.join', 'recording.premium.read', 'flashcard.full.read', 'group.premium.read', 'performance.full.read', 'season.pcpm40.read']],
    ];

    public function run(DemoEnvironmentGuard $guard): void
    {
        $guard->assertCanSeed();
        $this->call([ReferenceProfileDataSeeder::class, AuthDemoSeeder::class]);
        $password = config('demo.password');

        if (! is_string($password) || mb_strlen($password) < 10) {
            throw new LogicException('DEMO_PASSWORD must contain at least 10 characters.');
        }

        DB::transaction(function () use ($password): void {
            $this->removeLegacyTrialPlan();
            $features = $this->seedFeatures();
            $plans = $this->seedPlans($features);
            $members = $this->seedMembers($password);
            $now = now()->toImmutable();

            $this->seedSubscription($members['stage1'], $plans['FOCUS_STAGE_1'], $now->subMonth(), $now->addMonths(2), SubscriptionStatus::Active);
            $this->seedSubscription($members['stage2'], $plans['FOCUS_STAGE_2'], $now->subMonth(), $now->addMonths(2), SubscriptionStatus::Active);
            $this->seedSubscription($members['complete'], $plans['COMPLETE'], $now->subMonth(), $now->addMonths(5), SubscriptionStatus::Active);
            $this->seedSubscription($members['expired'], $plans['COMPLETE'], $now->subMonths(7), $now->subMonth(), SubscriptionStatus::Expired);
        });
    }

    /** @return array<string, Feature> */
    private function seedFeatures(): array
    {
        $keys = collect(self::PLANS)->pluck('features')->flatten()->unique()->values();
        $features = [];

        foreach ($keys as $key) {
            $features[$key] = Feature::query()->updateOrCreate(
                ['key' => $key],
                ['name' => $this->featureLabel((string) $key), 'value_type' => 'boolean', 'status' => 'active'],
            );
        }

        Feature::query()->updateOrCreate(
            ['key' => 'season.pcpm40.read'],
            ['name' => 'Season PCPM 40 Read', 'value_type' => 'boolean', 'status' => 'active'],
        );

        return $features;
    }

    /**
     * @param  array<string, Feature>  $features
     * @return array<string, Plan>
     */
    private function seedPlans(array $features): array
    {
        $plans = [];

        foreach (self::PLANS as $index => $definition) {
            $code = (string) $index;
            $plans[$code] = Plan::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'slug' => str($code)->lower()->replace('_', '-')->toString(),
                    'short_description' => match ($code) {
                        'FREE' => 'Katalog semua tahap dan soal contoh untuk mengenal alur belajar.',
                        'FOCUS_STAGE_1' => 'Fokus pada tryout, booster, materi, kelas, dan evaluasi Tahap 1.',
                        'FOCUS_STAGE_2' => 'Fokus pada tryout, booster, materi, kelas, dan evaluasi Tahap 2.',
                        'COMPLETE' => 'Akses lintas Tahap 1, 2, dan 3 dalam satu program lengkap.',
                    },
                    'status' => PlanStatus::Active,
                    'duration_type' => $code === 'FREE' ? PlanDurationType::Days : PlanDurationType::Months,
                    'duration_value' => $definition['duration'],
                    'fixed_end_at' => null,
                    'display_order' => array_search($code, array_keys(self::PLANS), true) + 1,
                    'is_featured' => $code === 'COMPLETE',
                ],
            );
            $plans[$code]->prices()->updateOrCreate(
                ['currency' => 'IDR', 'starts_at' => null],
                ['amount_minor' => $definition['price'], 'original_amount_minor' => $code === 'COMPLETE' ? 89900000 : null, 'ends_at' => null, 'status' => 'active'],
            );

            foreach ($definition['features'] as $displayOrder => $featureKey) {
                $plans[$code]->planFeatures()->updateOrCreate(
                    ['feature_id' => $features[$featureKey]->getKey()],
                    ['value' => true, 'public_label' => $features[$featureKey]->name, 'display_order' => $displayOrder + 1],
                );
            }
        }

        return $plans;
    }

    /** @return array{free: User, sample: User, stage1: User, stage2: User, complete: User, expired: User} */
    private function seedMembers(string $password): array
    {
        $definitions = [
            'free' => ['Member Gratis', 'member.free@career.test'],
            'sample' => ['Member Soal Contoh', 'member.sample@career.test'],
            'stage1' => ['Member Fokus Tahap 1', 'member.stage1@career.test'],
            'stage2' => ['Member Fokus Tahap 2', 'member.stage2@career.test'],
            'complete' => ['Member Program Lengkap', 'member.complete@career.test'],
            'expired' => ['Member Paket Kedaluwarsa', 'member.expired@career.test'],
        ];
        $members = [];
        $province = Province::query()->orderBy('id')->firstOrFail();
        $city = City::query()->whereBelongsTo($province)->orderBy('id')->firstOrFail();
        $season = Season::query()->where('is_default', true)->firstOrFail();

        foreach ($definitions as $key => [$name, $email]) {
            $member = User::query()->firstOrNew(['email' => $email]);
            $member->forceFill(['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now(), 'account_status' => 'active'])->save();
            $member->syncRoles([RoleName::Member->value]);
            $profile = $member->memberProfile()->firstOrNew();
            $profile->forceFill([
                'username' => 'demo_'.$key,
                'phone_whatsapp' => '628120000'.str_pad((string) count($members), 4, '0', STR_PAD_LEFT),
                'province_id' => $province->getKey(),
                'city_id' => $city->getKey(),
                'university_choice' => EducationChoice::NotApplicable,
                'major_choice' => EducationChoice::NotApplicable,
                'graduation_year' => now()->year,
                'know_us_from' => 'Demo seed',
                'avatar_kind' => in_array($key, ['sample', 'stage1', 'expired'], true) ? AvatarKind::PresetMale : AvatarKind::PresetFemale,
                'completion_percent' => 100,
                'profile_completed_at' => $profile->profile_completed_at ?? now(),
            ])->save();
            $member->seasonPreference()->updateOrCreate([], ['season_id' => $season->getKey(), 'selected_at' => now()]);

            foreach (LegalDocument::query()->where('is_active', true)->get() as $document) {
                $member->legalConsents()->firstOrCreate(['legal_document_id' => $document->getKey()], ['accepted_at' => now()]);
            }

            $members[$key] = $member;
        }

        return $members;
    }

    private function seedSubscription(User $member, Plan $plan, CarbonImmutable $startsAt, CarbonImmutable $endsAt, SubscriptionStatus $status): void
    {
        $subscription = Subscription::query()->updateOrCreate(
            ['user_id' => $member->getKey(), 'plan_id' => $plan->getKey(), 'source_order_id' => null],
            ['status' => $status, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'activated_at' => $startsAt, 'entitlement_snapshot_version' => 1],
        );

        foreach ($plan->planFeatures()->with('feature')->get() as $planFeature) {
            $subscription->entitlements()->updateOrCreate(
                ['feature_key' => $planFeature->feature->key],
                ['value' => $planFeature->value, 'source_plan_feature_id' => $planFeature->getKey(), 'snapshot_version' => 1],
            );
        }
    }

    private function removeLegacyTrialPlan(): void
    {
        $legacyUser = User::query()->where('email', 'member.trial@career.test')->first();
        if ($legacyUser !== null && ! User::query()->where('email', 'member.sample@career.test')->exists()) {
            $legacyUser->forceFill(['email' => 'member.sample@career.test', 'name' => 'Member Soal Contoh'])->save();
        }

        $legacyPlan = Plan::query()->where('code', 'TRIAL_7D')->first();
        if ($legacyPlan === null) {
            return;
        }

        Subscription::query()->whereBelongsTo($legacyPlan)->delete();
        $legacyPlan->planFeatures()->delete();
        $legacyPlan->prices()->delete();
        $legacyPlan->delete();
    }

    private function featureLabel(string $key): string
    {
        return [
            'catalog.all_stages.read' => 'Katalog Tahap 1, 2, dan 3',
            'exam.sample.execute' => 'Soal contoh gratis',
            'flashcard.preview.read' => 'Preview flashcard',
            'group.free.read' => 'Grup belajar gratis',
            'performance.own.read' => 'Ringkasan performa sendiri',
            'stage.1.tryout.execute' => 'Tryout Tahap 1',
            'stage.1.booster.execute' => 'Booster Tahap 1',
            'stage.1.material.read' => 'Master notes Tahap 1',
            'stage.1.recording.read' => 'Rekaman kelas Tahap 1',
            'stage.2.tryout.execute' => 'Tryout Tahap 2',
            'stage.2.booster.execute' => 'Booster Tahap 2',
            'stage.2.material.read' => 'Master notes Tahap 2',
            'stage.2.recording.read' => 'Rekaman kelas Tahap 2',
            'stage.3.tryout.execute' => 'Tryout Tahap 3',
            'stage.3.booster.execute' => 'Booster Tahap 3',
            'stage.3.material.read' => 'Materi Tahap 3',
            'stage.3.recording.read' => 'Rekaman kelas Tahap 3',
            'live_class.premium.join' => 'Live Class interaktif',
            'recording.premium.read' => 'Rekaman Live Class',
            'flashcard.full.read' => 'Flashcard lengkap',
            'group.premium.read' => 'Grup belajar premium',
            'performance.full.read' => 'Analitik performa lengkap',
            'season.pcpm40.read' => 'Akses season historis',
        ][$key] ?? str($key)->replace(['.', '_'], ' ')->title()->toString();
    }
}
