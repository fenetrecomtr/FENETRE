<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageEventType;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Postmark webhook adaptörü. Postmark gövdeyi imzalamaz; webhook yapılandırmasına eklenen özel başlık
 * (`X-Comms-Token`) ortak sırla karşılaştırılır. `Bounce` türünün `Type` alanı sert/yumuşak ayrımını verir.
 */
class PostmarkEventParser implements MailEventParser
{
    /** Teslim edilemezliği kalıcı olan Postmark bounce türleri. */
    private const HARD_BOUNCES = ['HardBounce', 'BadEmailAddress', 'ManuallyDeactivated', 'Blocked'];

    public function name(): string
    {
        return 'postmark';
    }

    public function verify(Request $request): bool
    {
        $token = (string) config('comms.hooks.postmark.token');

        return $token !== '' && hash_equals($token, (string) $request->header('X-Comms-Token'));
    }

    public function parse(Request $request): array
    {
        // Ortak sır doğrulanmış olsa bile gövde beklenmedik tipte olabilir: her alan tip denetimiyle okunur.
        $payload = $request->all();

        $type = match (Arr::get($payload, 'RecordType')) {
            'Delivery' => MessageEventType::Delivered,
            'Bounce' => in_array(Arr::get($payload, 'Type'), self::HARD_BOUNCES, true) ? MessageEventType::BouncedHard : MessageEventType::BouncedSoft,
            'SpamComplaint' => MessageEventType::Complained,
            default => null,
        };

        $messageId = $this->text(Arr::get($payload, 'MessageID'));

        if ($type === null || $messageId === null) {
            return [];
        }

        return [new MailEvent(
            type: $type,
            eventId: $this->text(Arr::get($payload, 'ID')) ?? $messageId,
            messageRef: $this->text(Arr::get($payload, 'Metadata.message_ref')),
            providerMessageId: $messageId,
            detail: $this->text(Arr::get($payload, 'Details')) ?? $this->text(Arr::get($payload, 'Description')),
            occurredAt: $this->time(Arr::get($payload, 'BouncedAt') ?? Arr::get($payload, 'DeliveredAt')),
        )];
    }

    /** Yalnız dolu düz metin kabul edilir; dizi/nesne/boş değerler null olur. */
    private function text(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /** Geçersiz tarih metni olayı düşürmez: zaman bilinmiyor sayılır. */
    private function time(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
