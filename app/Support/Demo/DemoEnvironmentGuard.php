<?php

namespace App\Support\Demo;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use LogicException;

final readonly class DemoEnvironmentGuard
{
    public function __construct(
        private Application $application,
        private ConfigRepository $config,
    ) {}

    public function assertCanSeed(): void
    {
        if ($this->application->environment('production')) {
            throw new LogicException('Demo seeding is forbidden in production.');
        }

        if (! filter_var($this->config->get('demo.seed_enabled'), FILTER_VALIDATE_BOOL)) {
            throw new LogicException('Demo seeding is disabled. Set DEMO_SEED_ENABLED=true outside production.');
        }
    }
}
