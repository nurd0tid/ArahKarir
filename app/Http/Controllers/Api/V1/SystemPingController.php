<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SystemPingController extends Controller
{
    public function __invoke(Request $request, ApiResponse $responses): JsonResponse
    {
        return $responses->success(
            request: $request,
            code: 'SYSTEM_OK',
            message: 'Layanan tersedia.',
            data: ['status' => 'ok'],
        );
    }
}
