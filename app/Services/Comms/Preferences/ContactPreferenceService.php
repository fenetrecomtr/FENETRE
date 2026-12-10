<?php

namespace App\Services\Comms\Preferences;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\ContactPreference;
use App\Services\Comms\Recipient;

/**
 * Müşteri/kişi abonelik tercihlerinin tek yazıcısı. Yalnız kapatılabilir kategoriler (ürün, pazarlama) ve e-posta kanalı
 * yazılır; zorunlu kategoriler (güvenlik, hesap, faturalama) için satır tutulmaz ve değiştirilemez.
 * Abonelik açma, kişinin açık eylemidir: onay kaynağı, zamanı ve IP'si kanıt olarak saklanır.
 */
class ContactPreferenceService
{
    /** Tercih sayfasında yönetilebilen kategoriler. */
    public const MANAGEABLE = [NotificationCategory::Product, NotificationCategory::Marketing];

    /**
     * Tek tercih kaydı sahibi (kişi ya da müşteri) için kategorinin güncel abonelik durumu: ürün, çıkış yapılmadıkça
     * açık; pazarlama, açık onay verilmedikçe kapalıdır. Kişi + bağlı müşteri birlikte değerlendirilecekse
     * {@see isSubscribedAcross()} kullanılır.
     */
    public function isSubscribed(string $contactType, int $contactId, NotificationCategory $category): bool
    {
        return $this->isSubscribedAcross([[$contactType, $contactId]], $category);
    }

    /**
     * Birden çok tercih sahibinin (örn. kişi ve bağlı olduğu müşteri) satırlarını birlikte değerlendirir; dağıtıcının
     * kuralıyla aynıdır: kapatan kazanır (çıkış her zaman geçerlidir), pazarlamada herhangi bir açık onay yeter.
     *
     * @param  list<array{0: string, 1: int}>  $keys  {@see Recipient::preferenceKeys()} biçimi
     */
    public function isSubscribedAcross(array $keys, NotificationCategory $category): bool
    {
        $rows = collect($keys)->flatMap(
            fn (array $key) => ContactPreference::query()
                ->where('contact_type', $key[0])
                ->where('contact_id', $key[1])
                ->where('category', $category->value)
                ->where('channel', MessageChannel::Mail->value)
                ->get(),
        );

        if ($category->requiresOptIn()) {
            return $rows->contains(fn (ContactPreference $row): bool => $row->is_subscribed);
        }

        return ! $rows->contains(fn (ContactPreference $row): bool => ! $row->is_subscribed);
    }

    /**
     * @return bool Kayıt yapıldıysa true; kategori kapatılamaz türdeyse false (hiçbir şey yazılmaz)
     */
    public function set(string $contactType, int $contactId, NotificationCategory $category, bool $subscribed, string $source, ?string $ip = null): bool
    {
        if (! $category->isUnsubscribable()) {
            return false;
        }

        ContactPreference::query()->updateOrCreate(
            [
                'contact_type' => $contactType,
                'contact_id' => $contactId,
                'category' => $category->value,
                'channel' => MessageChannel::Mail->value,
            ],
            [
                'is_subscribed' => $subscribed,
                'consent_source' => $source,
                'consented_at' => $subscribed ? now() : null,
                'consent_ip' => $subscribed && $ip !== null ? inet_pton($ip) : null,
            ],
        );

        return true;
    }
}
