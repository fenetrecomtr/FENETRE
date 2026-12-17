<?php

namespace App\Site\Rendering\Cache;

use App\Site\Rendering\Chrome\AnnouncementBoot;
use App\Site\Settings\SpeculationRules;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Seo\SeoEpoch;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;

/**
 * Genel sitenin sunucu tarafı sayfa önbelleği: çizilmiş yanıtı (gövde + doğrulayıcı başlıklar) ayrı `page` deposunda tutar.
 *
 * Anahtar; biçim (html/markdown), kaynak (şema + sunucu adı), dil, yol, sayfa numarası, uygulama sürümü (`VERSION`), derleme
 * kimliği, gömülü duyuru betiğinin ve ön getirme kurallarının özeti (gövde ile CSP başlığı ayrışmasın), Vite sıcak kipi (geliştirme sunucusu) ve `SeoEpoch` sayacından türer. İçerik, menü, ayar
 * ya da çeviri değişince sayaç artar (`BumpsSeoEpoch`, ayar dinleyicisi) ve eski girdiler erişilemez kalır: elle silme
 * gerekmez, bayat sayfa sunulamaz. `ttl` yalnız depo temizliği içindir; zamanlanmış bloğu olan sayfanın girdisi ise
 * bloğun bir sonraki pencere anında sona erer.
 */
final class PageCache
{
    /** Önbelleğe alınan yanıtın saklanacak başlıkları (diğerlerini her yanıt kendisi üretir). */
    private const STORED_HEADERS = ['Content-Type', 'Content-Language', 'Cache-Control', 'ETag', 'Last-Modified', 'Link', 'Vary', 'X-Robots-Tag'];

    public function __construct(private readonly BuildFingerprint $fingerprint) {}

    public function enabled(): bool
    {
        return (bool) config('site.page_cache.enabled');
    }

    /**
     * @param  string  $format  `html` ya da `markdown` (aynı adresin iki gösterimi).
     * @param  string  $origin  Şema + sunucu adı (`https://alan.adi`): varlık adresleri istekten türediği için her kaynak ayrı girdidir.
     */
    public function key(string $format, string $origin, string $locale, string $path, int $page): string
    {
        return 'page:'.sha1(implode('|', [
            $format, $origin, $locale, $path, $page,
            (string) config('version.current'), (string) config('site.page_cache.generation'), $this->fingerprint->buildId(),
            // Vite sıcak kipinde (geliştirme sunucusu) varlık adresleri dev sunucusuna gider; derlenmiş sayfayla karışmasın.
            Vite::isRunningHot() ? 'hot' : 'built',
            AnnouncementBoot::cspSource(), ...SpeculationRules::cspSources(),
            SeoEpoch::current(),
        ]));
    }

    /**
     * Girdi; süresi (zamanlanmış blok sınırı) dolmuş girdi yok sayılır.
     *
     * @return array{body: string, headers: array<string, string>, expires: int|null}|null
     */
    public function get(string $key): ?array
    {
        $entry = $this->store()->get($key);

        if (! is_array($entry) || ! is_string($entry['body'] ?? null) || ! is_array($entry['headers'] ?? null)) {
            return null;
        }

        $expires = is_int($entry['expires'] ?? null) ? $entry['expires'] : null;

        if ($expires !== null && $expires <= now()->getTimestamp()) {
            return null;
        }

        $headers = [];

        foreach ($entry['headers'] as $name => $value) {
            if (is_string($name) && is_string($value)) {
                $headers[$name] = $value;
            }
        }

        return ['body' => $entry['body'], 'headers' => $headers, 'expires' => $expires];
    }

    /**
     * @param  array<string, list<string|null>|string|null>  $headers  Yanıtın tüm başlıkları; yalnız doğrulayıcılar saklanır.
     * @param  int|null  $expires  İçeriğin zamanla değişeceği an (Unix saniyesi); girdi bu andan sonra sunulmaz.
     */
    public function put(string $key, string $body, array $headers, ?int $expires = null): void
    {
        // Boş gövde hiçbir adresin geçerli gösterimi değildir; saklanırsa süresi dolana dek boş sayfa sunulurdu.
        if (trim($body) === '') {
            return;
        }

        $ttl = (int) config('site.page_cache.ttl');

        if ($expires !== null) {
            $ttl = min($ttl, $expires - now()->getTimestamp());

            if ($ttl <= 0) {
                return;
            }
        }

        $kept = [];

        foreach (self::STORED_HEADERS as $name) {
            $value = $headers[strtolower($name)] ?? null;
            $value = is_array($value) ? ($value[0] ?? null) : $value;

            if ($value !== null) {
                $kept[$name] = (string) $value;
            }
        }

        $this->store()->put($key, ['body' => $body, 'headers' => $kept, 'expires' => $expires], $ttl);
    }

    /** Tüm sayfa önbelleğini boşaltır (yalnız sayfa deposu; genel önbelleğe dokunmaz). */
    public function flush(): void
    {
        $this->store()->flush();
    }

    private function store(): Repository
    {
        return Cache::store((string) config('site.page_cache.store'));
    }
}
