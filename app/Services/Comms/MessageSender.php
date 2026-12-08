<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Jobs\RetrySensitiveMessageJob;
use App\Services\Comms\Jobs\SendMailMessageJob;
use App\Services\Comms\Jobs\SendSmsMessageJob;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\SmsMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Bir alıcıya tek bir e-posta/SMS üretir: içeriği çizer, gönderim kaydını yazar ve gönderimi kuyruğa bırakır.
 *
 * Tek kullanımlık bağlantı taşıyan olaylarda (`EventSpec::$sensitive`) bağlantı günlük kaydına YAZILMAZ: gerçek içerik
 * bellekten, istek içinde gönderilir. Yalnız geçici hatada şifreli, 15 dakikalık bir yeniden deneme işi kuyruğa girer.
 */
class MessageSender
{
    public function __construct(
        private readonly TemplateRenderer $renderer,
        private readonly MessageComposer $composer,
        private readonly MessageDelivery $delivery,
        private readonly MailHeaders $headers,
        private readonly UnsubscribeLinkSigner $links,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return OutboundMessage|null Oluşan kayıt; şablon pasifse ya da aynı tekilleştirme anahtarı daha önce işlendiyse null
     */
    public function send(
        Recipient $recipient,
        NotificationEvent $event,
        MessageChannel $channel,
        array $data,
        ?Model $subject = null,
        ?string $dedupe = null,
        ?int $triggeredBy = null,
        bool $isTest = false,
    ): ?OutboundMessage {
        if ($this->smsDailyLimitReached($recipient, $channel, $event->spec()->severity)) {
            Log::warning('comms.sms_daily_limit', ['event' => $event->value]);

            return null;
        }

        $sensitive = $event->spec()->sensitive;

        if ($channel === MessageChannel::Mail && ($link = $this->links->pageUrlFor($recipient, $event->spec()->category)) !== null) {
            $data['unsubscribe_url'] = $link;
        }

        $content = $this->renderer->render($event, $channel, $recipient->locale, $data);

        if ($content === null) {
            return null;
        }

        $stored = $sensitive ? ($this->renderer->render($event, $channel, $recipient->locale, $data, redactLink: true) ?? $content) : $content;
        $message = $this->composer->compose($recipient, $event, $channel, $stored, $subject, $dedupe, $triggeredBy, $isTest);

        if ($message === null) {
            return null;
        }

        if ($sensitive) {
            $this->deliverNow($message, $content, $channel);
        } else {
            $this->enqueue($message, $channel);
        }

        return $message->refresh();
    }

    /**
     * Bastırılmış adrese gönderim yapılmaz ama denetim için "bastırıldı" durumunda kayıt düşer.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordSuppressed(Recipient $recipient, NotificationEvent $event, MessageChannel $channel, array $data, ?Model $subject = null, ?string $dedupe = null): ?OutboundMessage
    {
        $content = $this->renderer->render($event, $channel, $recipient->locale, $data, redactLink: true);

        return $content === null
            ? null
            : $this->composer->compose($recipient, $event, $channel, $content, $subject, $dedupe, status: MessageStatus::Suppressed);
    }

    /**
     * Aynı numaraya 24 saatte gidecek SMS sayısını sınırlar (maliyet suistimali ve olay fırtınası koruması); 0 = sınırsız.
     * Kritik olaylar sınırdan muaftır: fırtına sırasında güvenlik SMS'i sessizce düşmemelidir (maliyet, kritik olayların
     * zaten seyrek olmasıyla ve numara başına dakikalık gönderim sınırıyla sınırlı kalır).
     */
    private function smsDailyLimitReached(Recipient $recipient, MessageChannel $channel, NotificationSeverity $severity): bool
    {
        $limit = (int) config('comms.sms.max_per_recipient_per_day');
        $address = $recipient->addressFor($channel);

        if ($channel !== MessageChannel::Sms || $limit <= 0 || $address === null || $severity === NotificationSeverity::Critical) {
            return false;
        }

        return OutboundMessage::query()
            ->where('channel', MessageChannel::Sms->value)
            ->where('recipient_hash', Address::hash($channel, $address))
            ->where('created_at', '>=', now()->subDay())
            ->where('status', '!=', MessageStatus::Suppressed->value)
            ->count() >= $limit;
    }

    private function enqueue(OutboundMessage $message, MessageChannel $channel): void
    {
        $job = $channel === MessageChannel::Sms ? new SendSmsMessageJob($message) : new SendMailMessageJob($message);

        dispatch($job->onQueue($message->severity->queueName())->afterCommit());
    }

    /**
     * İçeriği önce istek içinde, bellekten gönderir (kuyruk yükü ve `jobs` tablosu yok). Geçici hata olursa kullanıcı
     * bağlantıyı yine de almalıdır: ileti, şifreli ve kısa ömürlü bir kuyruk işiyle yeniden denenir
     * (`RetrySensitiveMessageJob`). Kalıcı hata (geçersiz adres, devre dışı sürücü) yeniden denenmez.
     */
    private function deliverNow(OutboundMessage $message, RenderedMessage $content, MessageChannel $channel): void
    {
        if ($channel === MessageChannel::Sms) {
            $sms = new SmsMessage($message->recipient_encrypted, $content->text, $message->public_id, (string) $content->smsEncoding, (int) $content->smsSegments);
            $outcome = $this->delivery->deliverSms($message, $sms);
            $retry = new RetrySensitiveMessageJob($message, $sms);
        } else {
            $envelope = new MailEnvelope(
                to: $message->recipient_encrypted,
                subject: (string) $content->subject,
                html: (string) $content->html,
                text: $content->text,
                messageRef: $message->public_id,
                headers: $this->headers->for($message),
            );
            $outcome = $this->delivery->deliverMail($message, $envelope);
            $retry = new RetrySensitiveMessageJob($message, $envelope);
        }

        if ($outcome === DeliveryOutcome::Retry) {
            dispatch($retry->onQueue($message->severity->queueName())->delay(now()->addSeconds($retry->backoff()[0])));
        }
    }
}
