<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterMemberRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\EmailOtpManager;
use App\Services\Auth\TemporaryRegistrationToken;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    public function __invoke(
        RegisterMemberRequest $request,
        RegisterMember $action,
        EmailOtpManager $otpManager,
        TemporaryRegistrationToken $tokens,
        ApiResponse $responses,
    ): JsonResponse {
        $result = $action->execute($request->validated(), $request->ip(), $request->userAgent());

        return $responses->success(
            request: $request,
            code: 'AUTH_REGISTERED_VERIFICATION_REQUIRED',
            message: $result->otpQueued
                ? 'Akun dibuat. Masukkan kode verifikasi yang telah dikirim.'
                : 'Akun dibuat, tetapi kode belum dapat dikirim. Minta pengiriman ulang.',
            data: [
                'user_id' => $result->user->public_id,
                'verification_token' => $tokens->issue($result->user),
                'challenge_id' => $otpManager->currentChallengeId($result->user),
                'delivery_queued' => $result->otpQueued,
            ],
            status: 201,
        );
    }
}
