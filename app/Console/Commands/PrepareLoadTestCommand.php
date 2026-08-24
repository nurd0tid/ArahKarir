<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\ExamSet;
use App\Models\ExamSubtest;
use App\Models\User;
use App\Support\Demo\DemoEnvironmentGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

final class PrepareLoadTestCommand extends Command
{
    private const EMAIL_PREFIX = 'load.member.';

    private const EMAIL_DOMAIN = '@career.test';

    protected $signature = 'load-test:prepare {--users=60 : Number of isolated synthetic members to create}';

    protected $description = 'Prepare isolated local load-test members and a non-secret k6 context file';

    public function handle(DemoEnvironmentGuard $guard): int
    {
        $guard->assertCanSeed();

        $count = (int) $this->option('users');
        if ($count < 60 || $count > 500) {
            $this->components->error('The users option must be between 60 and 500.');

            return self::INVALID;
        }

        $source = User::query()
            ->with(['memberProfile', 'seasonPreference', 'legalConsents'])
            ->where('email', 'member.free@career.test')
            ->first();
        $exam = ExamSet::query()->where('code', 'FREE_STAGE1_TRYOUT_01')->first();
        $subtest = $exam?->subtests()->orderBy('display_order')->first();

        if (! $source instanceof User || ! $exam instanceof ExamSet || ! $subtest instanceof ExamSubtest) {
            throw new RuntimeException('Run app:bootstrap-demo before preparing the load-test fixtures.');
        }
        if ($source->memberProfile === null || $source->seasonPreference === null) {
            throw new RuntimeException('The load-test source member must have a complete profile and season.');
        }

        DB::transaction(function () use ($count, $source): void {
            $loadUserIds = User::query()
                ->where('email', 'like', self::EMAIL_PREFIX.'%'.self::EMAIL_DOMAIN)
                ->pluck('id');
            $attemptIds = DB::table('exam_attempts')->whereIn('user_id', $loadUserIds)->pluck('id');

            DB::table('leaderboard_entries')->whereIn('user_id', $loadUserIds)->delete();
            DB::table('xp_ledger')->whereIn('user_id', $loadUserIds)->delete();
            DB::table('exam_attempt_events')->whereIn('exam_attempt_id', $attemptIds)->delete();
            DB::table('exam_attempts')->whereIn('id', $attemptIds)->delete();
            User::query()
                ->where('email', 'like', self::EMAIL_PREFIX.'%'.self::EMAIL_DOMAIN)
                ->eachById(static fn (User $user): bool => (bool) $user->delete());

            $profile = $source->memberProfile->getAttributes();
            unset($profile['id'], $profile['public_id'], $profile['user_id'], $profile['created_at'], $profile['updated_at']);
            $preference = $source->seasonPreference->getAttributes();
            unset($preference['id'], $preference['public_id'], $preference['user_id'], $preference['created_at'], $preference['updated_at']);

            foreach (range(1, $count) as $number) {
                $suffix = str_pad((string) $number, 3, '0', STR_PAD_LEFT);
                $user = User::query()->create([
                    'name' => 'Load Member '.$suffix,
                    'email' => self::EMAIL_PREFIX.$suffix.self::EMAIL_DOMAIN,
                    'password' => $source->getRawOriginal('password'),
                ]);
                $user->forceFill([
                    'email_verified_at' => now(),
                    'account_status' => 'active',
                ])->save();
                $user->syncRoles([RoleName::Member->value]);
                $user->memberProfile()->create(array_merge($profile, [
                    'username' => 'load_member_'.$suffix,
                    'phone_whatsapp' => '6281399'.$suffix.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                ]));
                $user->seasonPreference()->create($preference);

                foreach ($source->legalConsents as $consent) {
                    $user->legalConsents()->create([
                        'legal_document_id' => $consent->legal_document_id,
                        'accepted_at' => now(),
                    ]);
                }
            }
        });

        $context = [
            'schema_version' => 1,
            'email_prefix' => self::EMAIL_PREFIX,
            'email_domain' => self::EMAIL_DOMAIN,
            'user_count' => $count,
            'exam_id' => $exam->public_id,
            'subtest_id' => $subtest->public_id,
            'cohorts' => [
                'login' => ['start' => 1, 'count' => 20],
                'exam' => ['start' => 21, 'count' => 20],
                'ranking' => ['start' => 41, 'count' => 20],
            ],
        ];
        $path = storage_path('app/private/load-testing/context.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($context, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL);

        $this->table(['Fixture', 'Count'], [
            ['Isolated load-test members', $count],
            ['Login burst members', 20],
            ['Exam flow members', 20],
            ['Ranking spike members', 20],
        ]);
        $this->components->info('Load-test fixtures and non-secret context are ready. The password is never written to the context file.');

        return self::SUCCESS;
    }
}
