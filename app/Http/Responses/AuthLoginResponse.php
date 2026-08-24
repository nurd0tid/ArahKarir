<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\Auth\LoginDestinationResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class AuthLoginResponse implements LoginResponseContract
{
    public function __construct(private readonly LoginDestinationResolver $destinations) {}

    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $unverified = $user->email_verified_at === null;
        $destination = $unverified ? route('verification.otp.show') : $this->destinations->for($user);

        if ($request->wantsJson()) {
            return app(ApiResponse::class)->success(
                request: $request,
                code: $unverified ? 'AUTH_EMAIL_UNVERIFIED' : 'AUTH_LOGIN_SUCCESS',
                message: $unverified ? 'Verifikasi email diperlukan.' : 'Login berhasil.',
                data: ['redirect_url' => $destination],
            );
        }

        return $unverified ? redirect()->to($destination) : redirect()->intended($destination);
    }
}
