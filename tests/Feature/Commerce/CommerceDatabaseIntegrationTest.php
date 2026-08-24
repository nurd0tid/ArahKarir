<?php

use App\Actions\Commerce\ExpireCommerceAccess;
use App\Actions\Commerce\GrantEntitlement;
use App\Actions\Commerce\RevokeEntitlementGrant;
use App\Enums\RoleName;
use App\Models\CommerceAuditEvent;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;
use Database\Seeders\CommerceDemoSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

function commerceDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (commerceDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.default_provider', 'sandbox');
        config()->set('commerce.providers.sandbox.webhook_secret', 'commerce-integration-secret');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(CommerceDemoSeeder::class);
    }
});

function commerceMember(string $email = 'member.free@career.test'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function signedCommerceWebhook(Order $order, string $eventId, string $status = 'paid', ?int $amount = null): array
{
    $body = json_encode([
        'event_id' => $eventId,
        'payment_id' => 'sbx_'.$order->public_id,
        'status' => $status,
        'amount_minor' => $amount ?? (int) $order->total_minor,
        'currency' => $order->currency,
    ], JSON_THROW_ON_ERROR);

    return [$body, hash_hmac('sha256', $body, 'commerce-integration-secret')];
}

it('seeds four data-driven plan archetypes and free sample member states idempotently', function () {
    $this->seed(CommerceDemoSeeder::class);

    expect(Plan::query()->whereIn('code', ['FREE', 'FOCUS_STAGE_1', 'FOCUS_STAGE_2', 'COMPLETE'])->count())->toBe(4)
        ->and(Plan::query()->where('code', 'TRIAL_7D')->exists())->toBeFalse()
        ->and(User::query()->whereIn('email', ['member.free@career.test', 'member.sample@career.test', 'member.stage1@career.test', 'member.stage2@career.test', 'member.complete@career.test', 'member.expired@career.test'])->count())->toBe(6)
        ->and(Subscription::query()->count())->toBe(4);
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('renders the public three-column package comparison from active server data', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-public-plan-grid', false)
        ->assertSee('data-plan-card="FOCUS_STAGE_1"', false)
        ->assertSee('data-plan-card="COMPLETE"', false)
        ->assertSee('data-plan-card="FOCUS_STAGE_2"', false)
        ->assertSee('Best value')
        ->assertSee('Tryout Tahap 1')
        ->assertDontSee('TRIAL_7D');
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('creates an idempotent order from the current server price snapshot', function () {
    $member = commerceMember();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();
    $key = (string) Str::uuid();
    $payload = ['plan_id' => $plan->public_id, 'idempotency_key' => $key, 'total_minor' => 1];

    $first = $this->actingAs($member)->postJson('/api/v1/orders', $payload)->assertCreated()->assertJsonPath('code', 'ORDER_CREATED');
    $second = $this->actingAs($member)->postJson('/api/v1/orders', $payload)->assertCreated();
    $order = Order::query()->where('idempotency_key', $key)->sole();

    expect($first->json('data.order.id'))->toBe($second->json('data.order.id'))
        ->and(Order::query()->where('idempotency_key', $key)->count())->toBe(1)
        ->and($order->total_minor)->toBe(29900000)
        ->and($order->plan_snapshot['amount_minor'])->toBe(29900000);
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('activates one subscription from a verified webhook and ignores a duplicate event', function () {
    $member = commerceMember();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();
    $orderId = $this->actingAs($member)->postJson('/api/v1/orders', ['plan_id' => $plan->public_id, 'idempotency_key' => (string) Str::uuid()])->json('data.order.id');
    $this->actingAs($member)->postJson('/api/v1/orders/'.$orderId.'/payment')->assertCreated();
    $order = Order::query()->where('public_id', $orderId)->firstOrFail();
    [$body, $signature] = signedCommerceWebhook($order, 'evt_paid_once');

    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $signature], $body)
        ->assertOk()->assertJsonPath('data.duplicate', false);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $signature], $body)
        ->assertOk()->assertJsonPath('data.duplicate', true);

    expect(Subscription::query()->where('source_order_id', $order->getKey())->count())->toBe(1)
        ->and(PaymentWebhookEvent::query()->where('provider_event_id', 'evt_paid_once')->count())->toBe(1)
        ->and(CommerceAuditEvent::query()->where('action', 'payment.paid_subscription.activated')->count())->toBe(1)
        ->and(app(EntitlementResolver::class)->allows($member, 'stage.1.tryout.execute'))->toBeTrue();
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('rejects invalid signature and amount without activating access', function () {
    $member = commerceMember();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();
    $orderId = $this->actingAs($member)->postJson('/api/v1/orders', ['plan_id' => $plan->public_id, 'idempotency_key' => (string) Str::uuid()])->json('data.order.id');
    $this->actingAs($member)->postJson('/api/v1/orders/'.$orderId.'/payment')->assertCreated();
    $order = Order::query()->where('public_id', $orderId)->firstOrFail();
    [$body] = signedCommerceWebhook($order, 'evt_bad_signature');

    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => 'invalid'], $body)
        ->assertUnauthorized()->assertJsonPath('code', 'PAYMENT_WEBHOOK_INVALID');
    [$mismatchBody, $mismatchSignature] = signedCommerceWebhook($order, 'evt_amount_mismatch', amount: 1);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $mismatchSignature], $mismatchBody)
        ->assertUnprocessable()->assertJsonPath('code', 'PAYMENT_WEBHOOK_INVALID');

    expect(Subscription::query()->where('source_order_id', $order->getKey())->exists())->toBeFalse()
        ->and(PaymentWebhookEvent::query()->where('provider_event_id', 'evt_bad_signature')->exists())->toBeFalse()
        ->and(PaymentWebhookEvent::query()->where('provider_event_id', 'evt_amount_mismatch')->value('error_code'))->toBe('PAYMENT_AMOUNT_MISMATCH');
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps pending failed and expired payment states durable and blocks expired checkout', function () {
    $member = commerceMember();
    $plan = Plan::query()->where('code', 'FOCUS_STAGE_1')->firstOrFail();

    foreach (['failed', 'expired'] as $providerStatus) {
        $orderId = $this->actingAs($member)->postJson('/api/v1/orders', ['plan_id' => $plan->public_id, 'idempotency_key' => (string) Str::uuid()])->json('data.order.id');
        $paymentResponse = $this->actingAs($member)->postJson('/api/v1/orders/'.$orderId.'/payment')->assertCreated()->assertJsonPath('data.payment.status', 'pending');
        $order = Order::query()->where('public_id', $orderId)->firstOrFail();
        [$body, $signature] = signedCommerceWebhook($order, 'evt_'.$providerStatus, $providerStatus);

        $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $signature], $body)->assertOk();

        expect($order->refresh()->getRawOriginal('status'))->toBe($providerStatus)
            ->and(Payment::query()->where('public_id', $paymentResponse->json('data.payment.id'))->firstOrFail()->getRawOriginal('status'))->toBe($providerStatus)
            ->and(Subscription::query()->where('source_order_id', $order->getKey())->exists())->toBeFalse();
    }

    $expiredOrderId = $this->actingAs($member)->postJson('/api/v1/orders', ['plan_id' => $plan->public_id, 'idempotency_key' => (string) Str::uuid()])->json('data.order.id');
    Order::query()->where('public_id', $expiredOrderId)->update(['expires_at' => now()->subMinute()]);
    $this->actingAs($member)->postJson('/api/v1/orders/'.$expiredOrderId.'/payment')
        ->assertConflict()->assertJsonPath('code', 'ORDER_NOT_PAYABLE');
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('resolves free sample subscribed expired and audited manual grant states', function () {
    Cache::store('array')->clear();
    $resolver = app(EntitlementResolver::class);
    $free = commerceMember();
    $sample = commerceMember('member.sample@career.test');
    $stage1 = commerceMember('member.stage1@career.test');
    $expired = commerceMember('member.expired@career.test');

    expect($resolver->resolve($free))->toBe([])
        ->and($resolver->resolve($sample))->toBe([])
        ->and($resolver->allows($stage1, 'stage.1.tryout.execute'))->toBeTrue()
        ->and($resolver->allows($stage1, 'stage.2.tryout.execute'))->toBeFalse()
        ->and($resolver->allows($expired, 'recording.premium.read'))->toBeFalse();

    $admin = commerceMember('admin@career.test');
    $admin->syncRoles([RoleName::Admin->value]);
    $grant = app(GrantEntitlement::class)->execute($admin, $free, 'recording.premium.read', true, now(), now()->addDay(), 'Akses bantuan untuk kasus dukungan demo.');

    expect($resolver->allows($free, 'recording.premium.read'))->toBeTrue();
    app(RevokeEntitlementGrant::class)->execute($admin, $grant, 'Kasus dukungan demo telah ditutup.');

    expect($resolver->allows($free, 'recording.premium.read'))->toBeFalse()
        ->and(CommerceAuditEvent::query()->whereIn('action', ['entitlement.granted', 'entitlement.revoked'])->count())->toBe(2);
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps the sample persona free of a timed subscription and expires stale paid access durably', function () {
    $sample = commerceMember('member.sample@career.test');

    expect(Subscription::query()->whereBelongsTo($sample)->exists())->toBeFalse();

    $expired = commerceMember('member.expired@career.test');
    $subscription = Subscription::query()->whereBelongsTo($expired)->sole();
    $subscription->forceFill(['status' => 'active', 'ends_at' => now()->subMinute()])->save();

    expect(app(EntitlementResolver::class)->allows($expired, 'recording.premium.read'))->toBeFalse();
    $result = app(ExpireCommerceAccess::class)->execute();

    expect($result['subscriptions'])->toBeGreaterThanOrEqual(1)
        ->and($subscription->refresh()->getRawOriginal('status'))->toBe('expired')
        ->and(CommerceAuditEvent::query()->where('action', 'subscription.expired')->where('entity_public_id', $subscription->public_id)->exists())->toBeTrue();
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('returns validation forbidden and business errors with canonical API codes', function () {
    $member = commerceMember();
    $admin = commerceMember('admin@career.test');

    $this->actingAs($member)->postJson('/api/v1/orders', [])->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_FAILED');
    $this->actingAs($admin)->postJson('/api/v1/orders', ['plan_id' => (string) Str::ulid(), 'idempotency_key' => (string) Str::uuid()])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    $this->actingAs($member)->postJson('/api/v1/orders', ['plan_id' => (string) Str::ulid(), 'idempotency_key' => (string) Str::uuid()])->assertConflict()->assertJsonPath('code', 'PLAN_UNAVAILABLE');

    $order = Order::query()->whereBelongsTo($member)->latest('id')->first();
    expect($order)->toBeNull();
})->skip(fn (): bool => ! commerceDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
