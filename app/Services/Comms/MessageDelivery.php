<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageEventType;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Transport\ErrorMessage;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Comms\Transport\SmsMessage;
use App\Services\Comms\Transport\SmsSegments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Bir giden mesajı gerçekten taşıyıcıya verir ve sonucu `MessageStatusRecorder` ile kaydeder.
 * Kuyruk işleri ve eşzamanlı gönderim (tek kullanımlık bağlantı taşıyan iletiler) aynı yolu kullanır.
 */
class MessageDelivery
{
    /** "Gönderiliyor" durumunda takılı kalmış sayılma süresi (dakika): işçi çökmüşse mesaj yeniden alınabilir. */
    private const STALE_SENDING_MINUTES = 10;

    public function __construct(
        private readonly MailTransportManager $mail,
        private readonly SmsGatewayManager $sms,
        private readonly MessageStatusRecorder $recorder,
        private readonly MailHeaders $headers,
    ) {}

    /**
     * @param  MailEnvelope|null  $envelope  Verilirse (eşzamanlı gönderim) kayıttaki değil bu içerik gönderilir
     * @param  bool  $allowRetry  false ise geçici hata da kalıcı sayılır (içerik kuyruğa yazılmadığı için tekrar denenemez)
     */
    public function deliverMail(OutboundMessage $message, ?MailEnvelope $envelope = null, bool $allowRetry = true): DeliveryOutcome
    {
        if (! $this->claim($message)) {
            return DeliveryOutcome::Skipped;
        }

        $envelope ??= new MailEnvelope(
            to: $message->recipient_encrypted,
            subject: (string) $message->subject,
            html: (string) $message->body_html,
            text: (string) $message->body_text,
            messageRef: $message->public_id,
            headers: $this->headers->for($message),
        );

        try {
            $result = $this->mail->send($envelope);
        } catch (Throwable $exception) {
            return $this->failed($message, ErrorMessage::clean($exception), $allowRetry, permanent: false);
        }

        if (! $result->accepted) {
            return $this->failed($message, (string) $result->error, $allowRetry, $result->permanent, $result->driver);
        }

        $this->recorder->record($message, MessageEventType::Sent, detail: null, attributes: [
            'driver' => $result->driver,
            'provider_message_id' => $result->providerMessageId,
        ]);

        if ($result->failedOver()) {
            $this->announceFailover($result->failedDrivers, $result->driver);
        }

        return DeliveryOutcome::Sent;
    }

    public function deliverSms(OutboundMessage $message, ?SmsMessage $sms = null, bool $allowRetry = true): DeliveryOutcome
    {
        if (! $this->claim($message)) {
            return DeliveryOutcome::Skipped;
        }

        $text = (string) $message->body_text;
        $analysis = SmsSegments::analyze($text);
        $sms ??= new SmsMessage($message->recipient_encrypted, $text, $message->public_id, $analysis['encoding'], $analysis['segments']);

        try {
            $result = $this->sms->driverFor($sms->to)->send($sms);
        } catch (Throwable $exception) {
            return $this->failed($message, ErrorMessage::clean($exception), $allowRetry, permanent: false);
        }

        if (! $result->accepted) {
            return $this->failed($message, (string) $result->error, $allowRetry, $result->permanent, $result->driver);
        }

        $this->recorder->record($message, MessageEventType::Sent, attributes: [
            'driver' => $result->driver,
            'provider_message_id' => $result->providerMessageId,
            'sms_segments' => $sms->segments,
            'sms_encoding' => $sms->encoding,
        ]);

        return DeliveryOutcome::Sent;
    }

    /** Başarısızlığı kaydeder; kuyruk işi deneme hakkını tüketince çağırır. */
    public function markFailed(OutboundMessage $message, string $error): void
    {
        if (! $message->refresh()->isTerminal()) {
            $this->recorder->record($message, MessageEventType::Failed, detail: $error, attributes: ['last_error' => $error]);
        }
    }

    /**
     * Mesajı bu işçiye ayırır: yalnız kuyruktaki (veya takılı kalmış) mesaj alınır, deneme sayısı artar.
     * Satır kilidi iki işçinin aynı mesajı birlikte göndermesini önler.
     */
    private function claim(OutboundMessage $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $fresh = OutboundMessage::query()->lockForUpdate()->find($message->getKey());

            if ($fresh === null || $fresh->isTerminal() || $fresh->status === MessageStatus::Sent) {
                return false;
            }

            $stuck = $fresh->status === MessageStatus::Sending
                && $fresh->status_changed_at?->gt(now()->subMinutes(self::STALE_SENDING_MINUTES));

            if ($stuck) {
                return false;
            }

            $this->recorder->record($fresh, MessageEventType::Sending, attributes: ['attempts' => $fresh->attempts + 1]);
            $message->setRawAttributes($fresh->refresh()->getAttributes(), true);

            return true;
        });
    }

    private function failed(OutboundMessage $message, string $error, bool $allowRetry, bool $permanent, ?string $driver = null): DeliveryOutcome
    {
        $attributes = array_filter(['last_error' => $error, 'driver' => $driver]);
        $exhausted = $message->attempts >= (int) config('comms.delivery.tries');

        if ($permanent || ! $allowRetry || $exhausted) {
            $this->recorder->record($message, MessageEventType::Failed, detail: $error, attributes: $attributes);

            return DeliveryOutcome::Failed;
        }

        $this->recorder->record($message, MessageEventType::RetryScheduled, detail: $error, attributes: $attributes);

        return DeliveryOutcome::Retry;
    }

    /**
     * Birincil sürücü düşüp yedek devreye girdiyse yöneticilere haber verir; bildirim hatası gönderimi bozmaz.
     *
     * @param  list<string>  $failedDrivers
     */
    private function announceFailover(array $failedDrivers, string $usedDriver): void
    {
        try {
            app(NotificationDispatcher::class)->dispatch(NotificationEvent::SystemMailFailoverActivated, [
                'data' => ['from_driver' => implode(', ', $failedDrivers), 'to_driver' => $usedDriver],
            ]);
        } catch (Throwable $exception) {
            Log::warning('comms.failover_announcement_failed', ['error' => ErrorMessage::clean($exception)]);
        }
    }
}
