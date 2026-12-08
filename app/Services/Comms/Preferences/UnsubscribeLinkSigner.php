<?php

namespace App\Services\Comms\Preferences;

use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\ContactPreference;
use App\Services\Comms\Recipient;
use App\Support\Ops\ConfiguredUrl;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use JsonException;

/**
 * Müşteri/kişi için imzalı, kimlik doğrulamasız tercih bağlantıları üretir ve çözer.
 *
 * Bağlantı iki katman korunur: Laravel imzalı URL (değiştirilemez) ve şifreli jeton (iç kimlik URL'de görünmez).
 * Bağlantı süresizdir (e-posta yıllar sonra da açılabilir) ama tek amaçlıdır: yalnız o kişinin e-posta tercihlerini
 * değiştirir. Kategori verilirse (tek tıkla çıkış, RFC 8058) jeton yalnız o kategoriyi kapatabilir.
 */
class UnsubscribeLinkSigner
{
    public const ROUTE_PAGE = 'comms.preferences.show';

    public const ROUTE_ONE_CLICK = 'comms.preferences.one-click';

    /** Tercih sayfası bağlantısı (tüm kapatılabilir kategoriler). */
    public function pageUrl(string $contactType, int $contactId, string $locale): string
    {
        return ConfiguredUrl::make(fn (): string => URL::signedRoute(self::ROUTE_PAGE, ['token' => $this->token($contactType, $contactId, null, $locale)]));
    }

    /** Tek tıkla çıkış bağlantısı (`List-Unsubscribe` başlığı): yalnız verilen kategoriyi kapatır. */
    public function oneClickUrl(string $contactType, int $contactId, NotificationCategory $category, string $locale): string
    {
        return ConfiguredUrl::make(fn (): string => URL::signedRoute(self::ROUTE_ONE_CLICK, ['token' => $this->token($contactType, $contactId, $category, $locale)]));
    }

    /** Alıcının tercih sayfası bağlantısı; bilinen bir müşteri/kişi değilse ya da kategori kapatılamazsa null. */
    public function pageUrlFor(Recipient $recipient, NotificationCategory $category): ?string
    {
        $type = self::contactType($recipient->type);

        return $type === null || $recipient->id === null || ! $category->isUnsubscribable()
            ? null
            : $this->pageUrl($type, $recipient->id, $recipient->locale);
    }

    /** Alıcı türünün tercih kaydındaki karşılığı; müşteri/kişi dışındakiler (kullanıcı, ham adres) için null. */
    public static function contactType(?string $recipientType): ?string
    {
        return match ($recipientType) {
            Recipient::TYPE_CONTACT => ContactPreference::TYPE_CONTACT,
            Recipient::TYPE_CUSTOMER => ContactPreference::TYPE_CUSTOMER,
            default => null,
        };
    }

    /** Jetonu çözer; bozuk, kurcalanmış ya da tanınmayan içerikte null. */
    public function resolve(string $token): ?PreferenceTarget
    {
        try {
            /** @var array{t?: string, i?: int, c?: string|null, l?: string} $payload */
            $payload = json_decode(Crypt::decryptString($token), true, 4, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        $type = $payload['t'] ?? null;
        $id = $payload['i'] ?? null;

        if (! in_array($type, [ContactPreference::TYPE_CUSTOMER, ContactPreference::TYPE_CONTACT], true) || ! is_int($id)) {
            return null;
        }

        $category = isset($payload['c']) ? NotificationCategory::tryFrom($payload['c']) : null;

        if (isset($payload['c']) && ($category === null || ! $category->isUnsubscribable())) {
            return null;
        }

        return new PreferenceTarget($type, $id, $category, (string) ($payload['l'] ?? config('locales.default')));
    }

    private function token(string $contactType, int $contactId, ?NotificationCategory $category, string $locale): string
    {
        return Crypt::encryptString(json_encode(['t' => $contactType, 'i' => $contactId, 'c' => $category?->value, 'l' => $locale], JSON_THROW_ON_ERROR));
    }
}
