<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Console\Command;

final class BootstrapDemoCommand extends Command
{
    protected $signature = 'app:bootstrap-demo {--fresh : Drop all tables before migrating and seeding demo data}';

    protected $description = 'Prepare the local/testing database and install the complete demo scenario';

    public function handle(DemoEnvironmentGuard $guard): int
    {
        $guard->assertCanSeed();
        $migration = $this->option('fresh') ? 'migrate:fresh' : 'migrate';
        $status = $this->call($migration, ['--force' => true]);
        if ($status !== self::SUCCESS) {
            return $status;
        }

        return $this->call('demo:seed');
    }
}
