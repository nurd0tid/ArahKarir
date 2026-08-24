<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Province;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ProfileCityReferenceController extends Controller
{
    public function __invoke(Request $request, string $province, ApiResponse $api): JsonResponse
    {
        $region = Province::query()->where('public_id', $province)->where('is_active', true)->firstOrFail();
        $cities = $region->cities()->where('is_active', true)->orderBy('name')->get(['public_id', 'name']);

        return $api->success(
            request: $request,
            code: 'PROFILE_CITIES_LISTED',
            message: 'Daftar kota/kabupaten tersedia.',
            data: ['items' => $cities->map(fn ($city): array => [
                'id' => $city->public_id,
                'name' => $city->name,
            ])->values()],
        );
    }
}
