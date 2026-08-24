<?php

namespace App\Http\Controllers\Api\V1\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Commerce\EntitlementResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EntitlementController extends Controller
{
    public function __invoke(Request $request, EntitlementResolver $resolver, ApiResponse $api): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $api->success($request, 'ENTITLEMENTS_RESOLVED', 'Entitlement aktif tersedia.', ['items' => $resolver->resolve($user)]);
    }
}
