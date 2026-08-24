<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\LegalDocument;
use App\Models\User;
use App\Models\UserSession;
use App\Support\Demo\DemoEnvironmentGuard;
use App\Support\Security\SecurityMetadata;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class AuthDemoSeeder extends Seeder
{
    public function run(DemoEnvironmentGuard $guard, SecurityMetadata $metadata): void
    {
        $guard->assertCanSeed();
        $this->call(RbacSeeder::class);
        $password = config('demo.password');

        if (! is_string($password) || mb_strlen($password) < 10) {
            throw new LogicException('DEMO_PASSWORD must contain at least 10 characters.');
        }

        DB::transaction(function () use ($password, $metadata): void {
            foreach ([
                ['Root Demo', 'superadmin@career.test', RoleName::Superadmin],
                ['Admin Demo', 'admin@career.test', RoleName::Admin],
                ['Staff Demo', 'staff@career.test', RoleName::Staff],
                ['CS Demo', 'cs@career.test', RoleName::CustomerService],
                ['Mentor Demo', 'mentor@career.test', RoleName::Mentor],
            ] as [$name, $email, $role]) {
                $backofficeUser = User::query()->firstOrNew(['email' => $email]);
                $backofficeUser->forceFill([
                    'name' => $name,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'account_status' => 'active',
                ])->save();
                $backofficeUser->syncRoles([$role->value]);
            }

            $user = User::query()->firstOrNew(['email' => 'member.unverified@career.test']);
            $user->forceFill([
                'name' => 'Member Belum Terverifikasi',
                'password' => Hash::make($password),
                'email_verified_at' => null,
                'account_status' => 'active',
            ])->save();
            $user->syncRoles([RoleName::Member->value]);

            $profile = $user->memberProfile()->firstOrNew();
            $profile->completion_percent = 0;
            $profile->profile_completed_at = null;
            $profile->save();

            foreach (LegalDocument::query()->where('is_active', true)->get() as $document) {
                $user->legalConsents()->firstOrCreate(
                    ['legal_document_id' => $document->getKey()],
                    ['accepted_at' => now()],
                );
            }

            $deviceUser = User::query()->firstOrNew(['email' => 'member.device@career.test']);
            $deviceUser->forceFill([
                'name' => 'Member Device Takeover',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'account_status' => 'active',
            ])->save();
            $deviceUser->syncRoles([RoleName::Member->value]);

            $deviceProfile = $deviceUser->memberProfile()->firstOrNew();
            $deviceProfile->completion_percent = 0;
            $deviceProfile->profile_completed_at = null;
            $deviceProfile->save();

            foreach (LegalDocument::query()->where('is_active', true)->get() as $document) {
                $deviceUser->legalConsents()->firstOrCreate(
                    ['legal_document_id' => $document->getKey()],
                    ['accepted_at' => now()],
                );
            }

            $incompleteUser = User::query()->firstOrNew(['email' => 'member.incomplete@career.test']);
            $incompleteUser->forceFill([
                'name' => 'Member Profil Belum Lengkap',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'account_status' => 'active',
            ])->save();
            $incompleteUser->syncRoles([RoleName::Member->value]);

            $incompleteProfile = $incompleteUser->memberProfile()->firstOrNew();
            $incompleteProfile->forceFill([
                'username' => 'member_incomplete',
                'avatar_kind' => 'preset_female',
                'completion_percent' => 25,
                'profile_completed_at' => null,
            ])->save();

            foreach (LegalDocument::query()->where('is_active', true)->get() as $document) {
                $incompleteUser->legalConsents()->firstOrCreate(
                    ['legal_document_id' => $document->getKey()],
                    ['accepted_at' => now()],
                );
            }

            $demoSessionPublicId = '01K3M9T7QK0000000000000210';
            $deviceSession = UserSession::query()->firstOrNew(['public_id' => $demoSessionPublicId]);
            $deviceSession->user()->associate($deviceUser);
            $deviceSession->forceFill([
                'session_fingerprint_hash' => $metadata->hashRequired($demoSessionPublicId),
                'device_label' => 'Chrome · Windows',
                'user_agent_hash' => $metadata->hashRequired('demo-chrome-windows'),
                'last_ip_hash' => null,
                'first_seen_at' => $deviceSession->first_seen_at ?? now(),
                'last_seen_at' => now(),
                'revoked_at' => null,
                'revoked_reason' => null,
            ])->save();
        });
    }
}
