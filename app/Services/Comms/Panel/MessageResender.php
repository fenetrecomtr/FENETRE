<?php

namespace App\Services\Comms\Panel;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\Jobs\SendMailMessageJob;
use App\Services\Comms\Jobs\SendSmsMessageJob;
use App\Services\Comms\MessageComposer;
use App\Services\Comms\Preferences\ContactPreferenceService;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use App\Services\Comms\Recipient;
use App\Services\Comms\RenderedMessage;
use App\Services\Comms\SuppressionService;
use Illuminate\Validation\ValidationException;

/**
 * Başarısız ya da geri dönen bir mesajı AYNI içerikle yeni bir günlük kaydı olarak yeniden gönderir.
 * Özgün kayıt değişmez (salt-ekleme); yeni kayıt `triggered_by` ile işlemi yapan kullanıcıyı taşır.
 *
 * Reddedilen durumlar: durum uygun değil, saklama süresi dolup içerik silinmiş, tek kullanımlık bağlantı taşıyan
 * (içeriği günlüğe yazılmayan) olaylar, şu an bastırma listesinde olan adresler ve kategoriden çıkmış alıcılar.
 */
class MessageResender
{
    public function __construct(
        private readonly MessageComposer $composer,
        private readonly SuppressionService $suppressions,
        private readonly ContactPreferenceService $preferences,
    ) {}

    /** @throws ValidationException İşlem reddedildiğinde (mesaj arayüzde gösterilir) */
    public function resend(OutboundMessage $original, User $actor): OutboundMessage
    {
        $event = $this->resendableEvent($original);
        $address = $original->recipient_encrypted;
        $channel = $original->channel;

        if ($this->suppressions->isSuppressed($channel, $address, $original->category)) {
            throw ValidationException::withMessages(['message' => __('comms_panel.messages.resend.suppressed')]);
        }

        // Alıcı bu arada kategoriden çıktıysa (ya da pazarlamada onayı yoksa) yeniden gönderim abonelik kuralını aşamaz.
        $contactType = UnsubscribeLinkSigner::contactType($original->recipient_type);

        if ($contactType !== null && $original->recipient_id !== null && $original->category->isUnsubscribable()
            && ! $this->preferences->isSubscribed($contactType, (int) $original->recipient_id, $original->category)) {
            throw ValidationException::withMessages(['message' => __('comms_panel.messages.resend.unsubscribed')]);
        }

        $recipient = new Recipient(
            $original->recipient_type,
            $original->recipient_id,
            null,
            $channel === MessageChannel::Mail ? $address : null,
            $channel === MessageChannel::Sms ? $address : null,
            $original->locale,
            Audience::Customer,
        );

        $content = new RenderedMessage(
            $original->locale,
            $original->subject,
            (string) $original->body_text,
            (string) $original->body_text,
            $original->body_html,
            null,
            null,
            $original->template_id,
            $original->template_version,
            $original->sms_segments,
            $original->sms_encoding,
        );

        $copy = $this->composer->compose($recipient, $event, $channel, $content, triggeredBy: $actor->getKey(), isTest: (bool) $original->is_test);

        $job = $channel === MessageChannel::Sms ? new SendSmsMessageJob($copy) : new SendMailMessageJob($copy);
        dispatch($job->onQueue($copy->severity->queueName())->afterCommit());

        return $copy;
    }

    /** Mesaj yeniden gönderilebilirse olayını verir; değilse nedenini istisna olarak bildirir. */
    private function resendableEvent(OutboundMessage $message): NotificationEvent
    {
        $reject = fn (string $reason): ValidationException => ValidationException::withMessages(['message' => __('comms_panel.messages.resend.'.$reason)]);

        if (! in_array($message->status, [MessageStatus::Failed, MessageStatus::Bounced], true)) {
            throw $reject('status');
        }

        if ($message->body_purged_at !== null || blank($message->body_text)) {
            throw $reject('purged');
        }

        $event = $message->eventEnum();

        if ($event === null || $event->spec()->sensitive) {
            throw $reject('sensitive');
        }

        return $event;
    }
}
