<?php

use App\Services\Operations\ProductionConfigurationValidator;
use Illuminate\Support\Facades\Route;

it('ships hardened Nginx PHP-FPM systemd and fallback artifacts', function () {
    $nginx = file_get_contents(base_path('examples/nginx/app.conf.example'));
    $reverb = file_get_contents(base_path('examples/nginx/reverb.conf.example'));
    $fpm = file_get_contents(base_path('examples/php-fpm/career-learning.conf.example'));
    $horizon = file_get_contents(base_path('examples/systemd/career-learning-horizon.service'));
    $scheduler = file_get_contents(base_path('examples/systemd/career-learning-scheduler.timer'));

    expect($nginx)->toContain('root /var/www/career-learning/current/public;')
        ->toContain('Cache-Control "public, max-age=31536000, immutable"')
        ->toContain('location = /health/ready')
        ->toContain('deny all;')
        ->toContain('error_page 502')
        ->not->toContain('proxy_pass http://0.0.0.0')
        ->and($reverb)->toContain('proxy_pass http://127.0.0.1:8080')
        ->toContain('proxy_set_header Upgrade $http_upgrade')
        ->and($fpm)->toContain('pm.max_children = 20')
        ->toContain('request_slowlog_timeout = 5s')
        ->toContain('display_errors] = off')
        ->and($horizon)->toContain('artisan horizon')->toContain('Restart=always')
        ->and($scheduler)->toContain('OnCalendar=*-*-* *:*:00');
});

it('isolates Redis purposes and separates Horizon queue priorities', function () {
    expect(config('database.redis.cache.database'))->toBe('1')
        ->and(config('database.redis.session.database'))->toBe('2')
        ->and(config('database.redis.queue.database'))->toBe('3')
        ->and(config('database.redis.reverb.database'))->toBe('4')
        ->and(config('database.redis.ranking.database'))->toBe('5')
        ->and(config('queue.connections.redis.connection'))->toBe('queue')
        ->and(config('session.connection'))->toBe('session')
        ->and(config('horizon.use'))->toBe('queue')
        ->and(array_keys(config('horizon.defaults')))->toContain(
            'supervisor-critical', 'supervisor-ranking', 'supervisor-notifications', 'supervisor-media', 'supervisor-low',
        );
});

it('documents an evidence threshold instead of prematurely enabling PgBouncer', function () {
    $runbook = file_get_contents(base_path('docs/operations/PRODUCTION_RUNBOOK.md'));

    expect(config('operations.pgbouncer.enabled'))->toBeFalse()
        ->and($runbook)->toContain('peak PostgreSQL connection utilization reaches 70%')
        ->toContain('fewer than 20% server connections remain')
        ->toContain('Test transaction pooling')
        ->toContain('Re-evaluate during TASK083');
});

it('rejects unsafe production configuration and accepts the hardened contract', function () {
    $validator = app(ProductionConfigurationValidator::class);
    expect($validator->failures())->not->toBeEmpty();

    config()->set([
        'app.env' => 'production',
        'app.debug' => false,
        'app.key' => 'base64:configured-key',
        'app.url' => 'https://example.com',
        'database.default' => 'pgsql',
        'database.redis.client' => 'phpredis',
        'cache.default' => 'redis',
        'session.driver' => 'redis',
        'session.connection' => 'session',
        'session.secure' => true,
        'queue.default' => 'redis',
        'queue.connections.redis.connection' => 'queue',
        'broadcasting.default' => 'reverb',
        'reverb.servers.reverb.host' => '127.0.0.1',
        'reverb.apps.apps.0.allowed_origins' => ['https://example.com'],
        'operations.health.token' => 'configured-health-token',
        'services.cloudinary.cloud_name' => 'configured',
        'services.cloudinary.api_key' => 'configured',
        'services.cloudinary.api_secret' => 'configured',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.example.com',
        'mail.mailers.smtp.username' => 'configured',
        'mail.mailers.smtp.password' => 'configured',
        'demo.seed_enabled' => false,
    ]);

    expect($validator->failures())->toBeEmpty();
});

it('restricts readiness access by IP or opaque token', function () {
    Route::middleware('health.internal')->get('/_testing/health-access', fn () => response()->json(['ok' => true]));
    config()->set('operations.health.allowed_ips', []);
    config()->set('operations.health.token', 'opaque-health-token');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->getJson('/_testing/health-access')->assertNotFound();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withToken('opaque-health-token')->getJson('/_testing/health-access')->assertOk();
});

it('registers cheap liveness restricted readiness and singleton heartbeat', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());
    $readiness = $routes->first(fn ($route): bool => $route->getName() === 'health.ready');
    $schedule = $this->artisan('schedule:list')->expectsOutputToContain('operations:scheduler-heartbeat');

    expect($readiness)->not->toBeNull()
        ->and($readiness->gatherMiddleware())->toContain('health.internal', 'throttle:30,1');
    $this->get('/up')->assertOk();
    $schedule->assertExitCode(0);
});
