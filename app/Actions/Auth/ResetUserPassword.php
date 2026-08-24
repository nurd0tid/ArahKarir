<?php

namespace App\Actions\Auth;

use App\Enums\TransactionalMailType;
use App\Models\User;
use App\Services\Notifications\TransactionalMailDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

final readonly class ResetUserPassword implements ResetsUserPasswords
{
    public function __construct(private TransactionalMailDispatcher $mail) {}

    /** @param array<string, string> $input */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => ['required', 'string', Password::min(10)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $user->forceFill([
                'password' => Hash::make($input['password']),
                'remember_token' => Str::random(60),
            ])->save();

            $user->userSessions()->whereNull('revoked_at')->update([
                'revoked_at' => now(),
                'revoked_reason' => 'security_policy',
                'updated_at' => now(),
            ]);

            $this->mail->dispatch(
                $user,
                TransactionalMailType::PasswordChanged,
                'password-changed:'.$user->public_id.':'.($user->updated_at?->format('YmdHisv') ?? now()->format('YmdHisv')),
                ['message' => 'Password akunmu telah diperbarui. Seluruh sesi lama telah dicabut untuk keamanan.'],
            );
        });
    }
}
