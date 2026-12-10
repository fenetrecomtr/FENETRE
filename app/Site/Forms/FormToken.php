<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Oturumsuz form belirteci. Genel site çerez ve oturum kullanmadığı için (tam sayfa önbelleği, CDN) CSRF
 * jetonu yerine imzalı belirteç taşınır: form türü + dil + üretim anı + rastgele nonce HMAC ile mühürlenir.
 *
 * Belirteç yalnız bu forma ve dile aittir (başka forma/dile yeniden kullanılamaz), kısa ömürlüdür, çok hızlı
 * gönderimler (insan olamayacak kadar çabuk) reddedilir ve ilk başarılı denetimde tüketilir (yeniden kullanım
 * `Replayed` olur). Sayfa önbelleğinde tüm ziyaretçilerle paylaşılacak sabit belirteç YOKTUR: sayfa belirteç alanını
 * boş basar, betik form odaklanınca `FormTokenController` uç noktasından belirteci alır.
 */
final class FormToken
{
    /** Gizli tuzak alanı: insan görmez/doldurmaz, bot doldurur. */
    public const HONEYPOT = 'website';

    /** Formun çizildiği andan itibaren en az beklenen süre (saniye). */
    private const MIN_AGE_SECONDS = 2;

    /** Belirteç geçerlilik süresi (saniye): 30 dakika. */
    private const MAX_AGE_SECONDS = 1800;

    /** Belirteç üretir: rastgele nonce taşır; ilk başarılı `check` ile tüketilir. */
    public function issue(FormKey $form, string $locale): string
    {
        return $this->seal($form->value.'|'.$locale.'|'.now()->getTimestamp().'|'.Str::random(24));
    }

    public function check(?string $token, FormKey $form, string $locale): TokenVerdict
    {
        [$encoded, $signature] = array_pad(explode('.', (string) $token, 2), 2, '');
        $payload = $this->decode($encoded);

        if ($payload === null || ! hash_equals($this->sign($payload), $signature)) {
            return TokenVerdict::Invalid;
        }

        [$tokenForm, $tokenLocale, $issuedAt, $nonce] = array_pad(explode('|', $payload), 4, '');

        if ($tokenForm !== $form->value || $tokenLocale !== $locale || ! ctype_digit($issuedAt) || $nonce === '') {
            return TokenVerdict::Invalid;
        }

        $age = now()->getTimestamp() - (int) $issuedAt;

        if ($age > self::MAX_AGE_SECONDS) {
            return TokenVerdict::Expired;
        }

        if ($age < self::MIN_AGE_SECONDS) {
            return TokenVerdict::TooFast;
        }

        // Nonce yalnız bir kez tüketilebilir; `add` atomiktir, ikinci kullanım başarısız olur.
        if (! Cache::add('site-form-nonce:'.sha1($nonce), true, self::MAX_AGE_SECONDS)) {
            return TokenVerdict::Replayed;
        }

        return TokenVerdict::Valid;
    }

    private function seal(string $payload): string
    {
        return $this->encode($payload).'.'.$this->sign($payload);
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', 'site-form|'.$payload, (string) config('app.key'));
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function decode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false || $decoded === '' ? null : $decoded;
    }
}
