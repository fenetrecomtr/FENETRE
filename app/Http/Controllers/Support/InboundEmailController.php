<?php

namespace App\Http\Controllers\Support;

use App\Enums\Support\MailboxDriver;
use App\Jobs\Support\ProcessInboundEmail;
use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\UnparsableMessage;
use App\Services\Support\Inbound\RawMessageStore;
use App\Services\Support\Inbound\Webhook\InboundWebhookVerifier;
use App\Services\Support\Inbound\Webhook\WebhookPayloadReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook sürücülü posta kutusunun gelen-posta ucu. İstek önce imzayla doğrulanır; doğrulanamayan istek `401` alır ve
 * günlüğe (anahtarsız) yazılır. Geçerli ileti ham olarak özel diske konup kuyruk işine verilir, yanıt hemen `202` döner.
 * Pasif/olmayan kutu ve sürücü uyumsuzluğu aynı `404` yanıtını verir (kutu varlığı sızmaz).
 */
class InboundEmailController
{
    public function __construct(
        private readonly InboundWebhookVerifier $verifier,
        private readonly WebhookPayloadReader $reader,
        private readonly RawMessageStore $store,
    ) {}

    public function __invoke(Request $request, SupportMailbox $mailbox): JsonResponse
    {
        abort_unless($mailbox->is_active && $mailbox->driver === MailboxDriver::Webhook, 404);

        // Sınır iki yerden korunur: bildirilen uzunluk (multipart gövdede `getContent()` boş döner) ve okunan ham ileti.
        $limit = (int) config('support.webhook.max_body_kb') * 1024;

        if (max((int) $request->server('CONTENT_LENGTH'), strlen($request->getContent())) > $limit) {
            return $this->tooLarge();
        }

        if (! $this->verifier->verify($mailbox, $request)) {
            Log::warning('Support inbound webhook rejected: invalid signature.', ['mailbox' => $mailbox->public_id, 'provider' => $mailbox->provider, 'ip' => $request->ip()]);

            return response()->json(['error' => 'unauthorized'], 401);
        }

        try {
            $raw = $this->reader->raw($mailbox, $request);
        } catch (UnparsableMessage $exception) {
            return response()->json(['error' => 'unprocessable', 'reason' => $exception->getMessage()], 422);
        }

        if (strlen($raw) > $limit) {
            return $this->tooLarge();
        }

        ProcessInboundEmail::dispatch($mailbox->getKey(), $this->store->put($raw));

        return response()->json(['status' => 'accepted'], 202);
    }

    private function tooLarge(): JsonResponse
    {
        return response()->json(['error' => 'payload_too_large'], 413);
    }
}
