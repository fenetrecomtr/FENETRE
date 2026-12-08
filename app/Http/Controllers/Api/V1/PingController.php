<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiOperation;
use Illuminate\Http\JsonResponse;

/** Kimliksiz sağlık ucu: API sürümü ve sunucu zamanı. */
class PingController extends Controller
{
    #[ApiOperation(summary: 'Check that the API is reachable.', tag: 'meta')]
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['status' => 'ok', 'version' => 'v1', 'time' => now()->toIso8601String()]]);
    }
}
