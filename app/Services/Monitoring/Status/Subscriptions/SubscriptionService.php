<?php

namespace App\Services\Monitoring\Status\Subscriptions;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Models\Monitoring\ComponentSubscriber;
use App\Services\Comms\Address;
use App\Services\Comms\SuppressionService;
use App\Support\Ops\ConfiguredUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Durum sayfası e-posta aboneliği: kayıt (çift onay), onay, çıkış ve bildirim dağıtımı.
 *
 * İlkeler: adresin sistemde olup olmadığı dışarıya hiçbir yanıtla sızmaz (kayıt isteği her durumda aynı sonucu verir);
 * onaylanmamış adrese yalnız bir onay iletisi gider; çıkış kaydı silinmez (çıkan adrese yeni onay olmadan ileti gitmez);
 * bağlantılar imzalıdır ve veritabanında belirteç saklanmaz.
 */
final class SubscriptionService
{
    /** Aynı adrese onay iletisini yeniden göndermek için beklenecek süre (dakika). */
    private const RESEND_AFTER_MINUTES = 5;

    /** Onay bağlantısının geçerlilik süresi (saat). */
    private const CONFIRM_LINK_HOURS = 72;

    public function __construct(private readonly SuppressionService $suppressions) {}

    /**
     * Abonelik isteğini kaydeder ve gerekiyorsa onay iletisini kuyruğa alır. Dönüş değeri yoktur: çağıran taraf
     * adres durumundan bağımsız aynı yanıtı gösterir.
     */
    public function request(string $email, string $locale): void
    {
        $email = Address::normalizeEmail($email);
        $hash = Address::hash(MessageChannel::Mail, $email);

        if ($this->suppressions->isSuppressed(MessageChannel::Mail, $email, NotificationCategory::Product)) {
            return;
        }

        $subscriber = ComponentSubscriber::query()->firstOrNew(['email_hash' => $hash]);

        if ($subscriber->exists && $subscriber->status === SubscriberStatus::Confirmed) {
            return;
        }

        $recentlySent = $subscriber->exists
            && $subscriber->status === SubscriberStatus::Pending
            && $subscriber->confirmation_sent_at?->gt(now()->subMinutes(self::RESEND_AFTER_MINUTES));

        if ($recentlySent) {
            return;
        }

        try {
            $subscriber->fill([
                'email' => $email,
                'locale' => $locale,
                'status' => SubscriberStatus::Pending,
                'confirmation_sent_at' => now(),
                'unsubscribed_at' => null,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            // Aynı yeni adres için eşzamanlı ikinci istek kaydı az önce oluşturdu ve onay iletisini o gönderdi.
            return;
        }

        $this->send($subscriber, StatusMail::CONFIRM);
    }

    /**
     * Bekleyen aboneliği onaylar. Onaylı ya da çıkmış aboneye dokunmaz: çıkıştan sonra eski bir onay bağlantısı
     * (72 saat geçerli) aboneliği geri getiremez; yeniden abonelik yeni bir istek ve yeni onay bağlantısı ister.
     */
    public function confirm(ComponentSubscriber $subscriber): void
    {
        if ($subscriber->status !== SubscriberStatus::Pending) {
            return;
        }

        $subscriber->forceFill(['status' => SubscriberStatus::Confirmed, 'confirmed_at' => now(), 'unsubscribed_at' => null])->save();
    }

    /** Aboneyi çıkarır; kayıt silinmez. */
    public function unsubscribe(ComponentSubscriber $subscriber): void
    {
        if ($subscriber->status === SubscriberStatus::Unsubscribed) {
            return;
        }

        $subscriber->forceFill(['status' => SubscriberStatus::Unsubscribed, 'unsubscribed_at' => now()])->save();
    }

    /** İmzalı ve süreli onay bağlantısı; abonenin dilini taşır (onay sayfası o dilde açılır). */
    public function confirmUrl(ComponentSubscriber $subscriber): string
    {
        return ConfiguredUrl::make(fn (): string => URL::temporarySignedRoute('status.subscription.confirm', now()->addHours(self::CONFIRM_LINK_HOURS), ['subscriber' => $subscriber->public_id, 'lang' => $subscriber->locale]));
    }

    /** İmzalı çıkış bağlantısı: süresizdir, çünkü eski bir ileti yıllar sonra da çıkış sağlayabilmelidir; abonenin dilini taşır. */
    public function unsubscribeUrl(ComponentSubscriber $subscriber): string
    {
        return ConfiguredUrl::make(fn (): string => URL::signedRoute('status.subscription.unsubscribe', ['subscriber' => $subscriber->public_id, 'lang' => $subscriber->locale]));
    }

    /**
     * Onaylı tüm abonelere bir bildirim iletisi kuyruğa alır; kuyruğa alınan ileti sayısını döndürür.
     * Aboneler parça parça gezilir. `$dedupeKey` verilirse her abone için bir işaret konur: iş yarıda kalıp yeniden
     * denendiğinde bildirim alan aboneye ikinci kez gönderilmez, gönderimi hata veren aboneninki ise yeniden denenir.
     *
     * @param  string  $kind  `StatusMail::INCIDENT_*` ya da `StatusMail::MAINTENANCE`
     */
    public function notify(string $kind, string $subjectId, ?string $dedupeKey = null): int
    {
        $count = 0;

        ComponentSubscriber::query()
            ->where('status', SubscriberStatus::Confirmed)
            ->eachById(function (ComponentSubscriber $subscriber) use ($kind, $subjectId, $dedupeKey, &$count): void {
                if ($this->suppressions->isSuppressed(MessageChannel::Mail, $subscriber->email, NotificationCategory::Product)) {
                    return;
                }

                $marker = $dedupeKey === null ? null : "{$dedupeKey}:subscriber:{$subscriber->getKey()}";

                if ($marker !== null && ! Cache::add($marker, true, now()->addDay())) {
                    return;
                }

                try {
                    $this->send($subscriber, $kind, $subjectId);
                    $subscriber->forceFill(['last_notified_at' => now()])->save();
                } catch (Throwable $exception) {
                    if ($marker !== null) {
                        Cache::forget($marker);
                    }

                    throw $exception;
                }

                $count++;
            });

        return $count;
    }

    private function send(ComponentSubscriber $subscriber, string $kind, ?string $subjectId = null): void
    {
        Mail::to($subscriber->email)->locale($subscriber->locale)->queue(new StatusMail($subscriber, $kind, $subjectId));
    }
}
