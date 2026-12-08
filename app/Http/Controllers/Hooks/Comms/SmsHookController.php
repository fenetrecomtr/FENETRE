<?php

namespace App\Http\Controllers\Hooks\Comms;

use App\Http\Controllers\Controller;
use App\Jobs\Comms\ProcessSmsReportsJob;
use App\Services\Comms\Transport\SmsGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** Teslim raporunu webhook ile ileten SMS sağlayıcılarının geri çağrısını alır; doğrulamayı sürücü yapar. */
class SmsHookController extends Controller
{
    public function __invoke(Request $request, string $driver, SmsGatewayManager $gateways): JsonResponse
    {
        try {
            $gateway = $gateways->driver($driver);
        } catch (InvalidArgumentException) {
            return response()->json(['status' => 'unknown_provider'], 404);
        }

        if (! $gateway->supportsPush()) {
            return response()->json(['status' => 'unknown_provider'], 404);
        }

        $report = $gateway->parseCallback($request);

        if ($report === null) {
            return HookAttemptLimiter::reject($request, 'invalid_callback');
        }

        ProcessSmsReportsJob::dispatch($gateway->name(), [$report]);

        return response()->json(['status' => 'accepted'], 202);
    }
}
