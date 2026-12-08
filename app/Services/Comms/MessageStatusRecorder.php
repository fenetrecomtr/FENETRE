<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageEventType;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\MessageEvent;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Transport\ErrorMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Giden mesajın durumunu yazan TEK yer. Her olay `comms_message_events` satırı olarak eklenir; mesajın durum
 * alanı (projeksiyon) yalnız geçerli geçişlerde güncellenir (örn. `delivered` sonrası gelen geç `sent` yok sayılır).
 * Sert bounce ve şikayet adresi otomatik bastırma listesine alır. Aynı sağlayıcı olayının tekrarı idempotenttir.
 */
class MessageStatusRecorder
{
    /** Olayla birlikte yazılabilen izleme alanları (içerik alanlarına dokunulamaz). */
    private const ATTRIBUTES = ['driver', 'provider_message_id', 'attempts', 'last_error', 'sms_segments', 'sms_encoding'];

    public function __construct(private readonly SuppressionService $suppressions) {}

    /**
     * @param  array<string, mixed>  $attributes  `driver`, `provider_message_id`, `attempts`, `last_error` ...
     * @return bool Olay yeni kaydedildiyse true; daha önce işlenmiş bir sağlayıcı olayıysa false
     */
    public function record(
        OutboundMessage $message,
        MessageEventType $type,
        ?string $providerEventId = null,
        ?string $detail = null,
        array $attributes = [],
        ?Carbon $occurredAt = null,
    ): bool {
        $recorded = DB::transaction(function () use ($message, $type, $providerEventId, $detail, $attributes, $occurredAt): bool {
            /** @var OutboundMessage $locked */
            $locked = OutboundMessage::query()->lockForUpdate()->findOrFail($message->getKey());

            if ($providerEventId !== null && $this->alreadyRecorded($locked, $type, $providerEventId)) {
                return false;
            }

            try {
                MessageEvent::query()->create([
                    'message_id' => $locked->getKey(),
                    'type' => $type,
                    'provider_event_id' => $providerEventId,
                    'detail' => $detail !== null ? ErrorMessage::clean($detail) : null,
                    'occurred_at' => $occurredAt ?? now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return false;
            }

            $this->project($locked, $type, $attributes);
            $message->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($recorded && $this->shouldSuppress($message, $type)) {
            $this->suppressAddress($message, $type);
        }

        return $recorded;
    }

    /**
     * Adres ne zaman bastırılır: şikayette hemen; kalıcı geri dönüşte `hard_bounce_threshold`, geçici geri dönüşte
     * `soft_bounce_threshold` kadar olaya ulaşınca (aynı adres, tüm mesajlar, son `window_days` gün).
     */
    private function shouldSuppress(OutboundMessage $message, MessageEventType $type): bool
    {
        $threshold = match ($type) {
            MessageEventType::Complained => 1,
            MessageEventType::BouncedHard => max(1, (int) config('comms.suppression.hard_bounce_threshold', 1)),
            MessageEventType::BouncedSoft => max(1, (int) config('comms.suppression.soft_bounce_threshold', 5)),
            default => null,
        };

        if ($threshold === null) {
            return false;
        }

        if ($threshold === 1) {
            return true;
        }

        return MessageEvent::query()
            ->where('type', $type->value)
            ->where('occurred_at', '>=', now()->subDays(max(1, (int) config('comms.suppression.window_days', 30))))
            ->whereIn('message_id', OutboundMessage::query()->select('id')->where('recipient_hash', $message->recipient_hash)->where('channel', $message->channel->value))
            ->count() >= $threshold;
    }

    private function alreadyRecorded(OutboundMessage $message, MessageEventType $type, string $providerEventId): bool
    {
        return MessageEvent::query()
            ->where('message_id', $message->getKey())
            ->where('type', $type->value)
            ->where('provider_event_id', $providerEventId)
            ->exists();
    }

    /**
     * Durum projeksiyonunu uygular; geçersiz geçişte durum korunur ama izleme alanları yine de güncellenir.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function project(OutboundMessage $message, MessageEventType $type, array $attributes): void
    {
        $changes = array_intersect_key($attributes, array_flip(self::ATTRIBUTES));
        $next = $type->resultingStatus();

        if ($next !== null && $message->status->canTransitionTo($next)) {
            $changes['status'] = $next;
            $changes['status_changed_at'] = now();
        }

        if ($changes !== []) {
            $message->update($changes);
        }
    }

    private function suppressAddress(OutboundMessage $message, MessageEventType $type): void
    {
        $channel = $message->channel === MessageChannel::Sms ? MessageChannel::Sms : MessageChannel::Mail;

        $reason = match ($type) {
            MessageEventType::Complained => SuppressionReason::Complaint,
            MessageEventType::BouncedSoft => SuppressionReason::BounceSoft,
            default => SuppressionReason::BounceHard,
        };

        // Geçici geri dönüş bastırması süreli olur: posta kutusu düzelirse adres kendiliğinden yeniden açılır.
        $this->suppressions->suppress(
            $channel,
            $message->recipient_encrypted,
            $reason,
            $message->getKey(),
            expiresAt: $reason === SuppressionReason::BounceSoft ? now()->addDays(max(1, (int) config('comms.suppression.soft_bounce_days', 7))) : null,
        );
    }
}
