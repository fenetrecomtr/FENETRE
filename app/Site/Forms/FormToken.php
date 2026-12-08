<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Oturumsuz form belirteci. Genel site çerez ve oturum kullanmadığı için (tam sayfa önbelleği, CDN) CSRF
 * jetonu yerine imzalı belirteç taşınır: form türü + dil + üretim anı HMAC ile mühürlenir.
 *
 * Belirteç yalnız bu forma ve dile aittir (başka forma/dile yeniden kullanılamaz), eskiyince geçersizdir ve
 * çok hızlı gönderimler (insan olamayacak kadar çabuk) reddedilir. Önbellekteki sayfa eski belirteç
 * taşıyabileceğinden sayfaya gömülen SABİT belirtecin geçerlilik süresi sayfa önbelleğinden uzundur.
 *
 * Sabit belirteç sayfa önbelleğinde tüm ziyaretçilerle paylaşıldığı için tek kullanımlık olamaz; bu yüzden
 * betik, form odaklanınca `FormTokenController` uç noktasından TAZE bir belirteç alır. Taze belirteç rastgele
 * bir nonce taşır, kısa ömürlüdür ve ilk başarılı denetimde tüketilir (yeniden kullanım `Replayed` olur).
 * Bot koruması (Turnstile) açıkken yalnız taze belirteç kabul edilir.
 */
final class FormToken
{
    /** Gizli tuzak alanı: insan görmez/doldurmaz, bot doldurur. */
    public const HONEYPOT = 'website';

    /** Formun çizildiği andan itibaren en az beklenen süre (saniye). */
    private const MIN_AGE_SECONDS = 2;

    /** Sabit belirteç geçerlilik süresi (saniye): 7 gün. */
    private const MAX_AGE_SECONDS = 604800;

    /** Taze (tek kullanımlık) belirteç geçerlilik süresi (saniye): 30 dakika. */
    private const FRESH_MAX_AGE_SECONDS = 1800;

    /** Sabit belirteç: sayfaya gömülür, önbellekle paylaşılır, süre dolana dek yeniden kullanılabilir. */
    public function issue(FormKey $form, string $locale): string
    {
        return $this->seal($form->value.'|'.$locale.'|'.now()->timestamp);
    }

    /** Taze belirteç: rastgele nonce taşır; ilk başarılı `check` ile tüketilir. */
    public function issueFresh(FormKey $form, string $locale): string
    {
        return $this->seal($form->value.'|'.$locale.'|'.now()->timestamp.'|'.Str::random(24));
    }

    /**
     * @param  bool  $requireFresh  Yalnız taze (tek kullanımlık) belirteç kabul edilir.
     */
    public function check(?string $token, FormKey $form, string $locale, bool $requireFresh = false): TokenVerdict
    {
        [$encoded, $signature] = array_pad(explode('.', (string) $token, 2), 2, '');
        $payload = $this->decode($encoded);

        if ($payload === null || ! hash_equals($this->sign($payload), $signature)) {
            return TokenVerdict::Invalid;
        }

        [$tokenForm, $tokenLocale, $issuedAt, $nonce] = array_pad(explode('|', $payload), 4, '');

        if ($tokenForm !== $form->value || $tokenLocale !== $locale || ! ctype_digit($issuedAt)) {
            return TokenVerdict::Invalid;
        }

        $fresh = $nonce !== '';

        if ($requireFresh && ! $fresh) {
            return TokenVerdict::Invalid;
        }

        $age = now()->timestamp - (int) $issuedAt;

        if ($age > ($fresh ? self::FRESH_MAX_AGE_SECONDS : self::MAX_AGE_SECONDS)) {
            return TokenVerdict::Expired;
        }

        if ($age < self::MIN_AGE_SECONDS) {
            return TokenVerdict::TooFast;
        }

        // Nonce yalnız bir kez tüketilebilir; `add` atomiktir, ikinci kullanım başarısız olur.
        if ($fresh && ! Cache::add('site-form-nonce:'.sha1($nonce), true, self::FRESH_MAX_AGE_SECONDS)) {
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
