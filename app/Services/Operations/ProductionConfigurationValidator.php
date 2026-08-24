<?php

namespace App\Services\Operations;

final class ProductionConfigurationValidator
{
    /** @return list<string> */
    public function failures(): array
    {
        $checks = [
            'APP_ENV must be production' => config('app.env') === 'production',
            'APP_DEBUG must be false' => config('app.debug') === false,
            'APP_KEY must be configured' => $this->filled(config('app.key')),
            'APP_URL must use HTTPS' => str_starts_with((string) config('app.url'), 'https://'),
            'PostgreSQL must be the default database' => config('database.default') === 'pgsql',
            'PhpRedis must be the Redis client' => config('database.redis.client') === 'phpredis',
            'Redis cache store must be enabled' => config('cache.default') === 'redis',
            'Redis session connection must be isolated' => config('session.driver') === 'redis' && config('session.connection') === 'session',
            'Session cookie must be secure' => config('session.secure') === true,
            'Redis queue connection must be isolated' => config('queue.default') === 'redis' && config('queue.connections.redis.connection') === 'queue',
            'Reverb broadcasting must be enabled' => config('broadcasting.default') === 'reverb',
            'Reverb must bind internally' => in_array(config('reverb.servers.reverb.host'), ['127.0.0.1', '::1'], true),
            'Reverb origins must be exact HTTPS origins' => $this->validOrigins((array) config('reverb.apps.apps.0.allowed_origins', [])),
            'Health check token must be configured' => $this->filled(config('operations.health.token')),
            'Cloudinary server credentials must be configured' => $this->allFilled([
                config('services.cloudinary.cloud_name'),
                config('services.cloudinary.api_key'),
                config('services.cloudinary.api_secret'),
            ]),
            'Transactional SMTP must be configured' => config('mail.default') === 'smtp'
                && $this->allFilled([config('mail.mailers.smtp.host'), config('mail.mailers.smtp.username'), config('mail.mailers.smtp.password')]),
            'Demo seed must be disabled' => config('demo.seed_enabled') === false,
        ];

        return array_keys(array_filter($checks, fn (bool $passes): bool => ! $passes));
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    /** @param array<int, mixed> $values */
    private function allFilled(array $values): bool
    {
        return count(array_filter($values, fn (mixed $value): bool => $this->filled($value))) === count($values);
    }

    /** @param array<int, mixed> $origins */
    private function validOrigins(array $origins): bool
    {
        if ($origins === []) {
            return false;
        }

        foreach ($origins as $origin) {
            if (! is_string($origin) || $origin === '*' || ! str_starts_with($origin, 'https://')) {
                return false;
            }
        }

        return true;
    }
}
