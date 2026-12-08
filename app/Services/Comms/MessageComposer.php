<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageEventType;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hazır içerikten giden mesaj kaydını (`comms_outbound_messages`) ve ilk `queued` olayını oluşturur.
 * Tekilleştirme: çağıran bir `dedupe` anahtarı verirse aynı olay + kanal + alıcı + konu + anahtar ikinci kez kaydedilmez.
 */
class MessageComposer
{
    public function __construct(private readonly MessageStatusRecorder $recorder) {}

    /**
     * @return OutboundMessage|null Kayıt; aynı tekilleştirme anahtarıyla daha önce oluşturulmuşsa null
     */
    public function compose(
        Recipient $recipient,
        NotificationEvent $event,
        MessageChannel $channel,
        RenderedMessage $content,
        ?Model $subject = null,
        ?string $dedupe = null,
        ?int $triggeredBy = null,
        bool $isTest = false,
        MessageStatus $status = MessageStatus::Queued,
    ): ?OutboundMessage {
        $address = $recipient->addressFor($channel);
        $spec = $event->spec();

        try {
            $message = DB::transaction(function () use ($recipient, $event, $channel, $content, $subject, $dedupe, $triggeredBy, $isTest, $status, $address, $spec): OutboundMessage {
                $message = OutboundMessage::query()->create([
                    'channel' => $channel,
                    'event' => $event->value,
                    'template_id' => $content->templateId,
                    'template_version' => $content->templateVersion,
                    'locale' => $content->locale,
                    'category' => $spec->category,
                    'severity' => $spec->severity,
                    'recipient_type' => $recipient->type,
                    'recipient_id' => $recipient->id,
                    'recipient_encrypted' => (string) $address,
                    'recipient_hash' => Address::hash($channel, (string) $address),
                    'subject' => $channel === MessageChannel::Mail ? $content->subject : null,
                    'body_html' => $content->html,
                    'body_text' => $content->text,
                    'sms_segments' => $content->smsSegments,
                    'sms_encoding' => $content->smsEncoding,
                    'status' => MessageStatus::Queued,
                    'idempotency_key' => $this->idempotencyKey($event, $channel, (string) $address, $subject, $dedupe),
                    'subject_type' => $subject?->getMorphClass(),
                    'subject_id' => $subject?->getKey(),
                    'triggered_by' => $triggeredBy,
                    'is_test' => $isTest,
                ]);

                $this->recorder->record($message, MessageEventType::Queued);

                if ($status === MessageStatus::Suppressed) {
                    $this->recorder->record($message, MessageEventType::Suppressed);
                }

                return $message;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        return $message->refresh();
    }

    /** Tekilleştirme anahtarı verilmediyse her gönderim benzersizdir (aynı olay meşru biçimde tekrar edebilir). */
    private function idempotencyKey(NotificationEvent $event, MessageChannel $channel, string $address, ?Model $subject, ?string $dedupe): string
    {
        if ($dedupe === null) {
            return (string) Str::ulid();
        }

        return hash('sha256', implode('|', [
            $event->value,
            $channel->value,
            Address::hash($channel, $address),
            $subject ? $subject->getMorphClass().'.'.$subject->getKey() : '-',
            $dedupe,
        ]));
    }
}
