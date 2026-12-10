<?php

namespace App\Services\Comms\Panel;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\Customer;
use App\Models\CustomerContact;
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
 * (içeriği günlüğe yazılmayan) olaylar, şu an bastırma listesinde olan adresler, kategoriden çıkmış alıcılar, pasifleşmiş/izni kalmamış yönetici
 * hesapları ve zaten bir kez yeniden gönderilmiş mesajlar.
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

        $recipient = $this->recipientOf($original, $address);

        // Alıcı bu arada kategoriden çıktıysa (ya da pazarlamada onayı yoksa) yeniden gönderim abonelik kuralını aşamaz;
        // kişi kaydı ve bağlı olduğu müşteri kaydı normal gönderimdeki gibi birlikte değerlendirilir.
        $keys = $recipient->preferenceKeys();
        $ownerType = UnsubscribeLinkSigner::contactType($original->recipient_type);

        // Alıcı kaydı artık bulunamıyorsa (silinmiş) özgün kimlik üzerinden tek anahtarla denetlenir.
        if ($keys === [] && $ownerType !== null && $original->recipient_id !== null) {
            $keys = [[$ownerType, (int) $original->recipient_id]];
        }

        if ($keys !== [] && $original->category->isUnsubscribable()
            && ! $this->preferences->isSubscribedAcross($keys, $original->category)) {
            throw ValidationException::withMessages(['message' => __('comms_panel.messages.resend.unsubscribed')]);
        }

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

        // Özgün kimliği tekilleştirme anahtarıdır: aynı başarısız mesaj ikinci kez yeniden gönderilemez (çift teslim koruması).
        $copy = $this->composer->compose($recipient, $event, $channel, $content, dedupe: 'resend:'.$original->getKey(), triggeredBy: $actor->getKey(), isTest: (bool) $original->is_test);

        if ($copy === null) {
            throw ValidationException::withMessages(['message' => __('comms_panel.messages.resend.already_resent')]);
        }

        $job = $channel === MessageChannel::Sms ? new SendSmsMessageJob($copy) : new SendMailMessageJob($copy);
        dispatch($job->onQueue($copy->severity->queueName())->afterCommit());

        return $copy;
    }

    /**
     * Özgün alıcıyı kaydıyla birlikte yeniden kurar; yönetici alıcıda hesabın hâlâ aktif ve olay iznine sahip olduğu
     * doğrulanır (normal gönderimdeki kurallar).
     *
     * @throws ValidationException Yönetici hesabı pasifleşmiş, silinmiş ya da olay izni kalmamışsa
     */
    private function recipientOf(OutboundMessage $original, string $address): Recipient
    {
        $channel = $original->channel;
        $model = match ($original->recipient_type) {
            Recipient::TYPE_USER => User::query()->find($original->recipient_id),
            Recipient::TYPE_CUSTOMER => Customer::query()->find($original->recipient_id),
            Recipient::TYPE_CONTACT => CustomerContact::query()->find($original->recipient_id),
            default => null,
        };

        if ($model instanceof User && (! $model->is_active || ! $original->eventEnum()?->spec()->staffEligible($model))) {
            throw ValidationException::withMessages(['message' => __('comms_panel.messages.resend.recipient_unavailable')]);
        }

        return new Recipient(
            $original->recipient_type,
            $original->recipient_id,
            null,
            $channel === MessageChannel::Mail ? $address : null,
            $channel === MessageChannel::Sms ? $address : null,
            $original->locale,
            match (true) {
                $model instanceof User => Audience::Staff,
                $model instanceof CustomerContact => Audience::Contact,
                default => Audience::Customer,
            },
            $model,
        );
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
