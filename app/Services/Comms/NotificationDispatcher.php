<?php

namespace App\Services\Comms;

use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Comms\Transport\ErrorMessage;
use App\Services\Webhooks\WebhookRelay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Bildirimin TEK giriş noktası: olay (katalog) -> alıcılar -> tercih/bastırma kararı -> şablon -> gönderim.
 * Alan kodu doğrudan `Mail::send` / `Http::post` çağırmaz; bildirimi buradan verir.
 *
 * Bağlam anahtarları (hepsi isteğe bağlı):
 *  - `subject`      konu kaydı (müşteri, lisans, bilet ...): günlüğe bağlanır, fırtına bastırması konuya göre yapılır
 *  - `data`         şablon değişkenleri (olayın beyaz listesinde olmayanlar kullanılmaz); `action_url` düğme adresidir
 *  - `recipients`   açık alıcı listesi (User, Customer, CustomerContact, Recipient, e-posta metni); verilmezse kitle çözümlenir
 *  - `customer`, `contact`  kitle çözümlemesi için müşteri / iletişim kişisi
 *  - `dedupe`       tekilleştirme anahtarı (aynı olay + alıcı + konu + anahtar ikinci kez gönderilmez)
 *  - `triggered_by` işlemi başlatan kullanıcı kimliği
 *
 * Gönderim hattındaki bir sorun asıl iş akışını (ödeme, lisans) bozmaz: hata günlüğe yazılır, istisna fırlatılmaz.
 * Olayın webhook karşılığı varsa (`WebhookEventType`) aynı çağrıda abone uçlara da iletilir (`WebhookRelay`).
 * Katalogda olmayan olay anahtarı ise programlama hatasıdır ve `UnknownNotificationEvent` fırlatır.
 */
class NotificationDispatcher
{
    public function __construct(
        private readonly RecipientResolver $resolver,
        private readonly PreferenceEvaluator $evaluator,
        private readonly NotificationThrottle $throttle,
        private readonly MessageSender $sender,
        private readonly WebhookRelay $webhooks,
    ) {}

    /** @param  array<string, mixed>  $context */
    public function dispatch(NotificationEvent|string $event, array $context = []): DispatchResult
    {
        if (is_string($event)) {
            $event = NotificationEvent::tryFrom($event) ?? throw UnknownNotificationEvent::forKey($event);
        }

        // Giden webhook: olayın webhook karşılığı varsa abone uçlara iletilir (alıcı çözümlemesinden bağımsız).
        $this->webhooks->relay($event, $context);

        $subject = ($context['subject'] ?? null) instanceof Model ? $context['subject'] : null;
        $explicit = $this->resolver->isExplicit($context);

        try {
            $recipients = $this->resolver->resolve($event, $context);
        } catch (Throwable $exception) {
            return $this->fail($event, 'resolve', $exception);
        }

        $notified = $throttled = 0;
        $messages = $denied = [];

        foreach ($recipients as $recipient) {
            try {
                $repeats = $this->throttle->attempt($event, $recipient, $subject);

                if ($repeats === null) {
                    $throttled++;

                    continue;
                }

                $decisions = $this->evaluator->decide($event, $recipient, $explicit && ! $recipient->isUser());
                $allowed = array_values(array_map(fn (Decision $d): MessageChannel => $d->channel, array_filter($decisions, fn (Decision $d): bool => $d->allowed)));
                array_push($denied, ...array_values(array_filter($decisions, fn (Decision $d): bool => ! $d->allowed)));

                $data = [...(array) ($context['data'] ?? []), 'repeat_count' => $repeats > 0 ? $repeats : ''];
                $this->recordSuppressed($event, $recipient, $decisions, $data, $subject, $context['dedupe'] ?? null);

                if ($allowed === []) {
                    continue;
                }

                $notification = new CatalogNotification($event, $data, $subject, $allowed, $context['dedupe'] ?? null, $context['triggered_by'] ?? null, $recipient);
                $this->notify($recipient, $notification);

                $notified += in_array(MessageChannel::Database, $allowed, true) || in_array(MessageChannel::Broadcast, $allowed, true) ? 1 : 0;
                array_push($messages, ...$notification->messages());
            } catch (Throwable $exception) {
                $this->fail($event, $recipient->key(), $exception);
            }
        }

        return new DispatchResult(count($recipients), $notified, $messages, $denied, $throttled);
    }

    /**
     * Bastırma listesi yüzünden elenen e-posta/SMS için denetim kaydı bırakır.
     *
     * @param  list<Decision>  $decisions
     * @param  array<string, mixed>  $data
     */
    private function recordSuppressed(NotificationEvent $event, Recipient $recipient, array $decisions, array $data, ?Model $subject, ?string $dedupe): void
    {
        foreach ($decisions as $decision) {
            if (! $decision->allowed && $decision->reason === DecisionReason::Suppressed) {
                $this->sender->recordSuppressed($recipient, $event, $decision->channel, [...$data, 'recipient.name' => $recipient->name ?? ''], $subject, $dedupe);
            }
        }
    }

    private function notify(Recipient $recipient, CatalogNotification $notification): void
    {
        if ($recipient->model instanceof User) {
            $recipient->model->notifyNow($notification);

            return;
        }

        Notification::route('comms', $recipient->key())->notifyNow($notification);
    }

    private function fail(NotificationEvent $event, string $where, Throwable $exception): DispatchResult
    {
        Log::error('comms.dispatch_failed', ['event' => $event->value, 'where' => $where, 'error' => ErrorMessage::clean($exception)]);

        if (! config('comms.dispatch.swallow_errors')) {
            throw $exception;
        }

        return DispatchResult::failure();
    }
}
