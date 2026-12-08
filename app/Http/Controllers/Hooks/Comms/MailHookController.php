<?php

namespace App\Http\Controllers\Hooks\Comms;

use App\Http\Controllers\Controller;
use App\Jobs\Comms\ProcessMailEventsJob;
use App\Services\Comms\Mail\MailEventParsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * E-posta sağlayıcısının teslim/bounce/şikayet bildirimlerini alır. İmza doğrulanmadan hiçbir şey okunmaz ya da kaydedilmez;
 * işleme kuyrukta yapılır ki sağlayıcı hızlı yanıt alsın.
 */
class MailHookController extends Controller
{
    public function __invoke(Request $request, string $provider, MailEventParsers $parsers): JsonResponse
    {
        $parser = $parsers->find($provider);

        if ($parser === null) {
            return response()->json(['status' => 'unknown_provider'], 404);
        }

        if (! $parser->verify($request)) {
            return HookAttemptLimiter::reject($request, 'invalid_signature');
        }

        $events = $parser->parse($request);

        if ($events !== []) {
            ProcessMailEventsJob::dispatch($parser->name(), $events);
        }

        return response()->json(['status' => 'accepted', 'events' => count($events)], 202);
    }
}
