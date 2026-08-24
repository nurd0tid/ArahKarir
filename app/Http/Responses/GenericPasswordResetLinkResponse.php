<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

final class GenericPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(string $status)
    {
        if ($status === '') {
            throw new InvalidArgumentException('Password reset broker status must not be empty.');
        }
    }

    public function toResponse($request)
    {
        $message = 'Permintaan diterima. Periksa email kamu bila akun tersebut terdaftar.';

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->withInput($request->only('email'))->with('status', $message);
    }
}
