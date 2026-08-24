<?php

use App\Actions\Commerce\CreateOrder;
use App\Enums\RoleName;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\CommerceDemoSeeder;
use Illuminate\Support\Str;

function memberCommerceDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (memberCommerceDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.default_provider', 'sandbox');
        config()->set('commerce.providers.sandbox.webhook_secret', 'member-commerce-integration-secret');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(CommerceDemoSeeder::class);
    }
});

it('shows current server plans and creates a pending order without trusting a browser amount', function () {
    $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();

    $this->actingAs($member)->get(route('member.packages.index'))
        ->assertOk()->assertSee('Fokus Tahap 1')->assertSee('299.000,00');
    $this->actingAs($member)->post(route('member.packages.purchase', $plan), [
        'idempotency_key' => (string) Str::uuid(),
        'total_minor' => 1,
    ])->assertRedirect(route('member.transactions.index'));

    $order = Order::query()->whereBelongsTo($member)->sole();
    expect($order->total_minor)->toBe(29900000)
        ->and($order->payments()->sole()->getRawOriginal('status'))->toBe('pending');
    $this->actingAs($member)->get(route('member.transactions.index'))
        ->assertOk()->assertSee($order->public_id)->assertSee('Menunggu pembayaran');
})->skip(fn (): bool => ! memberCommerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('paginates only the signed-in member order history', function () {
    $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $other = User::query()->where('email', 'member.stage1@career.test')->firstOrFail();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();

    foreach (range(1, 11) as $index) {
        app(CreateOrder::class)->execute($member, (string) $plan->public_id, (string) Str::uuid());
    }
    app(CreateOrder::class)->execute($other, (string) $plan->public_id, (string) Str::uuid());

    $firstPage = $this->actingAs($member)->get(route('member.transactions.index'));
    $firstPage->assertOk()->assertSee('?page=2', false);
    expect(substr_count($firstPage->getContent(), 'data-transaction-cards'))->toBe(1)
        ->and(Order::query()->whereBelongsTo($member)->count())->toBe(11)
        ->and(Order::query()->whereBelongsTo($other)->count())->toBe(1);
})->skip(fn (): bool => ! memberCommerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('blocks another member from retrying an order payment by direct URL', function () {
    $owner = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $attacker = User::query()->where('email', 'member.stage1@career.test')->firstOrFail();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();
    $order = app(CreateOrder::class)->execute($owner, (string) $plan->public_id, (string) Str::uuid());

    $this->actingAs($attacker)->post(route('member.transactions.payment.retry', $order))->assertForbidden();
    expect($order->payments()->exists())->toBeFalse();
})->skip(fn (): bool => ! memberCommerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps package discovery open to a verified incomplete member', function () {
    $member = User::factory()->create(['email_verified_at' => now(), 'account_status' => 'active']);
    $member->assignRole(RoleName::Member->value);

    $this->actingAs($member)->get(route('member.packages.index'))->assertOk()->assertSee('Program Lengkap');
})->skip(fn (): bool => ! memberCommerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
