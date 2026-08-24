<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Operations\ReadinessProbe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ReadinessController extends Controller
{
    public function __invoke(Request $request, ReadinessProbe $probe, ApiResponse $api): JsonResponse
    {
        $result = $probe->run();
        $data = [
            'status' => $result['ready'] ? 'ready' : 'not_ready',
            'checks' => $result['checks'],
            'release' => (string) config('app.release', 'unknown'),
            'checked_at' => $result['checked_at'],
        ];

        $response = $result['ready']
            ? $api->success($request, 'SYSTEM_READY', 'Aplikasi siap menerima trafik.', $data)
            : $api->error($request, 'SYSTEM_NOT_READY', 'Aplikasi belum siap menerima trafik.', 503, data: $data);

        return $response->header('Cache-Control', 'no-store, private');
    }
}
