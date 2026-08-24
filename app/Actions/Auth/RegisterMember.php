<?php

namespace App\Actions\Auth;

use App\Data\Auth\RegistrationResult;
use App\Enums\RoleName;
use App\Models\LegalDocument;
use App\Models\MemberProfile;
use App\Models\User;
use App\Services\Auth\EmailOtpManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class RegisterMember
{
    public function __construct(private EmailOtpManager $otpManager) {}

    /** @param array<string, mixed> $data */
    public function execute(array $data, ?string $ipAddress, ?string $userAgent): RegistrationResult
    {
        try {
            $user = DB::transaction(function () use ($data, $ipAddress, $userAgent): User {
                $documents = LegalDocument::query()
                    ->whereIn('public_id', [(string) $data['terms_document_id'], (string) $data['privacy_document_id']])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('public_id');

                if ($documents->count() !== 2) {
                    throw ValidationException::withMessages([
                        'terms_accepted' => 'Dokumen legal telah diperbarui. Muat ulang halaman sebelum melanjutkan.',
                    ]);
                }

                $user = User::query()->create([
                    'name' => (string) $data['name'],
                    'email' => (string) $data['email'],
                    'password' => Hash::make((string) $data['password']),
                    'email_verified_at' => null,
                ]);
                $user->assignRole(RoleName::Member->value);
                $profile = new MemberProfile(['completion_percent' => 0]);
                $profile->user()->associate($user);
                $profile->save();

                foreach ($documents as $document) {
                    $user->legalConsents()->create([
                        'legal_document_id' => $document->getKey(),
                        'accepted_at' => now(),
                        'ip_hash' => $this->metadataHash($ipAddress),
                        'user_agent_hash' => $this->metadataHash($userAgent),
                    ]);
                }

                return $user;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23505') {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan oleh akun lain.']);
            }

            throw $exception;
        }

        $otpQueued = true;

        try {
            $this->otpManager->issue($user);
        } catch (Throwable $exception) {
            report($exception);
            $otpQueued = false;
        }

        return new RegistrationResult($user, $otpQueued);
    }

    private function metadataHash(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return hash_hmac('sha256', Str::limit($value, 1000, ''), (string) config('app.key'));
    }
}
