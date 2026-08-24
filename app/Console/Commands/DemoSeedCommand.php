<?php

namespace App\Console\Commands;

use App\Models\LeaderboardEntry;
use App\Models\QuestionReport;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Console\Command;

final class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed';

    protected $description = 'Seed idempotent local/testing demo personas and scenario fixtures';

    public function handle(DemoEnvironmentGuard $guard): int
    {
        $guard->assertCanSeed();
        $status = $this->call('db:seed', ['--class' => DemoScenarioSeeder::class, '--force' => true]);
        if ($status !== self::SUCCESS) {
            return $status;
        }

        $this->table(['Fixture', 'Count'], [
            ['Named demo personas', User::query()->whereIn('email', self::personaEmails())->count()],
            ['Synthetic ranking members', User::query()->where('email', 'like', 'ranking.member%@career.test')->count()],
            ['Leaderboard rows', LeaderboardEntry::query()->count()],
            ['Question reports', QuestionReport::query()->count()],
        ]);
        $this->components->info('Demo fixtures are ready. Password comes from DEMO_PASSWORD and is never printed.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    public static function personaEmails(): array
    {
        return [
            'superadmin@career.test', 'admin@career.test', 'staff@career.test', 'cs@career.test', 'mentor@career.test',
            'member.free@career.test', 'member.sample@career.test', 'member.stage1@career.test', 'member.stage2@career.test',
            'member.complete@career.test', 'member.expired@career.test', 'member.incomplete@career.test',
            'member.unverified@career.test', 'member.device@career.test',
        ];
    }
}
