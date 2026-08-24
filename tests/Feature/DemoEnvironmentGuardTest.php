<?php

use App\Support\Demo\DemoEnvironmentGuard;

test('demo seeding is refused in production even when enabled', function () {
    $this->app->instance('env', 'production');
    config()->set('demo.seed_enabled', true);

    expect(fn () => app(DemoEnvironmentGuard::class)->assertCanSeed())
        ->toThrow(LogicException::class, 'Demo seeding is forbidden in production.');
});

test('demo seeding is refused when the feature flag is disabled', function () {
    $this->app->instance('env', 'testing');
    config()->set('demo.seed_enabled', false);

    expect(fn () => app(DemoEnvironmentGuard::class)->assertCanSeed())
        ->toThrow(LogicException::class, 'Demo seeding is disabled.');
});

test('demo seeding is allowed only outside production when explicitly enabled', function () {
    $this->app->instance('env', 'testing');
    config()->set('demo.seed_enabled', true);

    app(DemoEnvironmentGuard::class)->assertCanSeed();

    expect(true)->toBeTrue();
});
