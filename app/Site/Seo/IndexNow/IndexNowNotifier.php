<?php

namespace App\Site\Seo\IndexNow;

use App\Models\Cms\Page;
use App\Models\Cms\SeoMeta;
use App\Settings\SeoSettings;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\SiteIdentity;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Yayımlanan içeriğin adresini IndexNow kuyruğuna ekler. Aynı adres pencere (`seo.indexnow.window_seconds`)
 * içinde yalnız bir kez gönderilir; tek bir gecikmeli iş (`SubmitIndexNowUrls`) birikenleri toplu yollar.
 * Arama motorlarına kapalı site/sayfa (`noindex`) bildirilmez; kapalıyken hiçbir şey yazılmaz.
 */
final class IndexNowNotifier
{
    private const PENDING = 'seo:indexnow:pending';

    private const SCHEDULED = 'seo:indexnow:scheduled';

    private const LOCK = 'seo:indexnow:pending-lock';

    public function __construct(
        private readonly SeoSettings $settings,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteIdentity $identity,
    ) {}

    public function handle(ContentPublished $event): void
    {
        if (! $this->settings->indexnow_enabled || blank($this->settings->indexnow_key) || $this->settings->noindex_site) {
            return;
        }

        if ($event->content instanceof Page && $event->content->kind->isUtility()) {
            return;
        }

        $url = $this->urls->url($event->content, $event->locale);

        if ($url === null || ! $this->isIndexable($event, $url)) {
            return;
        }

        // Kuyruk: adres → [tür, kimlik, dil]; aynı adres yeniden yazılınca tekilleşir. Eşzamanlı yayınlar
        // birbirinin yazısını ezmesin diye okuma-yazma kilit altındadır.
        $this->locked(function () use ($url, $event): void {
            $pending = (array) Cache::get(self::PENDING, []);
            $pending[$url] = [$event->content->getMorphClass(), $event->content->getKey(), $event->locale];
            Cache::put(self::PENDING, $pending, now()->addHour());
        });

        if (Cache::add(self::SCHEDULED, true, now()->addSeconds((int) config('seo.indexnow.window_seconds')))) {
            SubmitIndexNowUrls::dispatch()->delay(now()->addSeconds((int) config('seo.indexnow.window_seconds')));
        }
    }

    /**
     * Biriken adresleri çıkarır ve kuyruğu boşaltır.
     *
     * @return array<string, array{0: string, 1: int|string, 2: string}>
     */
    public function drain(): array
    {
        return $this->locked(function (): array {
            $pending = (array) Cache::pull(self::PENDING, []);
            Cache::forget(self::SCHEDULED);

            return $pending;
        });
    }

    /**
     * Gönderilemeyen adresleri kuyruğa geri koyar (sonraki denemede yeniden gönderilir).
     *
     * @param  array<string, array{0: string, 1: int|string, 2: string}>  $items
     */
    public function requeue(array $items): void
    {
        $this->locked(fn () => Cache::put(self::PENDING, [...(array) Cache::get(self::PENDING, []), ...$items], now()->addHour()));
    }

    /**
     * Bildirilen içeriklerin SEO satırına bildirim anını yazar.
     *
     * @param  array<string, array{0: string, 1: int|string, 2: string}>  $items
     */
    public function markPinged(array $items): void
    {
        foreach ($items as [$type, $id, $locale]) {
            SeoMeta::query()->where('seoable_type', $type)->where('seoable_id', $id)->where('locale', $locale)->update(['index_now_pinged_at' => now()]);
        }
    }

    /**
     * Dizinlenebilir mi? Site haritasıyla aynı kural: SEO satırı varsa onun `robots_index` değeri, yoksa içeriğin
     * `noindex_default` varsayılanı; kanonik adresi başka bir sayfaya işaret eden sayfa bildirilmez.
     */
    private function isIndexable(ContentPublished $event, string $url): bool
    {
        $seo = method_exists($event->content, 'seoFor') ? $event->content->seoFor($event->locale) : null;

        if ($seo === null) {
            return ! (bool) $event->content->getAttribute('noindex_default');
        }

        if (! $seo->robots_index) {
            return false;
        }

        return blank($seo->canonical_url)
            || rtrim($this->identity->url((string) $seo->canonical_url), '/') === rtrim($url, '/');
    }

    /** Bekleyen kuyruğa erişimi kısa bir kilitle sıralar (kilit alınamazsa işlem yine de çalışır, veri kaybı olmaz). */
    private function locked(callable $callback): mixed
    {
        try {
            return Cache::lock(self::LOCK, 10)->block(5, $callback);
        } catch (LockTimeoutException) {
            return $callback();
        }
    }
}
