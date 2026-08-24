<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\EmailOtpFailure;
use App\Exceptions\EmailOtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ResendEmailOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyEmailOtpApiRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\EmailOtpManager;
use App\Services\Auth\TemporaryRegistrationToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailOtpController extends Controller
{
    public function resend(
        ResendEmailOtpRequest $request,
        TemporaryRegistrationToken $tokens,
        EmailOtpManager $manager,
        ApiResponse $responses,
    ): JsonResponse {
        $user = $tokens->resolve($request->string('verification_token')->toString());

        if ($user === null) {
            return $responses->error($request, 'AUTH_VERIFICATION_CONTEXT_INVALID', 'Konteks verifikasi tidak valid atau sudah berakhir.', 401);
        }

        try {
            $challenge = $manager->issue($user, true);
        } catch (EmailOtpException $exception) {
            return $this->failure($request, $exception, $responses);
        }

        return $responses->success(
            request: $request,
            code: 'AUTH_OTP_SENT',
            message: 'Kode verifikasi baru telah dikirim.',
            data: $challenge,
            status: 202,
        );
    }

    public function verify(
        VerifyEmailOtpApiRequest $request,
        TemporaryRegistrationToken $tokens,
        EmailOtpManager $manager,
        ApiResponse $responses,
    ): JsonResponse {
        $user = $tokens->resolve($request->string('verification_token')->toString());

        if ($user === null) {
            return $responses->error($request, 'AUTH_VERIFICATION_CONTEXT_INVALID', 'Konteks verifikasi tidak valid atau sudah berakhir.', 401);
        }

        try {
            $manager->verify(
                $user,
                $request->string('challenge_id')->toString(),
                $request->string('otp')->toString(),
            );
        } catch (EmailOtpException $exception) {
            if ($exception->reason === EmailOtpFailure::AlreadyVerified) {
                return $responses->success($request, 'AUTH_EMAIL_VERIFIED', 'Email sudah terverifikasi.', ['user_id' => $user->public_id]);
            }

            return $this->failure($request, $exception, $responses);
        }

        return $responses->success(
            request: $request,
            code: 'AUTH_EMAIL_VERIFIED',
            message: 'Email berhasil diverifikasi.',
            data: ['user_id' => $user->public_id],
        );
    }

    private function failure(Request $request, EmailOtpException $exception, ApiResponse $responses): JsonResponse
    {
        [$status, $message] = match ($exception->reason) {
            EmailOtpFailure::Cooldown => [429, 'Tunggu sebelum meminta kode baru.'],
            EmailOtpFailure::RateLimited => [429, 'Batas pengiriman kode tercapai. Coba lagi nanti.'],
            EmailOtpFailure::Expired => [410, 'Kode sudah kedaluwarsa atau diganti.'],
            EmailOtpFailure::Invalid => [422, 'Kode verifikasi tidak sesuai.'],
            EmailOtpFailure::AttemptsExceeded => [429, 'Batas percobaan kode tercapai. Minta kode baru.'],
            EmailOtpFailure::AlreadyVerified => [409, 'Email sudah terverifikasi.'],
        };

        $response = $responses->error(
            request: $request,
            code: $exception->reason->value,
            message: $message,
            status: $status,
            meta: $exception->retryAfter === null ? [] : ['retry_after' => $exception->retryAfter],
        );

        if ($exception->retryAfter !== null) {
            $response->header('Retry-After', (string) $exception->retryAfter);
        }

        return $response;
    }
}
