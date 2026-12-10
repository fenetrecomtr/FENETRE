<?php

namespace App\Site\Search;

use App\Models\Cms\SiteSearchQuery;
use Illuminate\Support\Facades\Cache;

/**
 * Site araması sorgu günlüğü. Yalnız normalleştirilmiş sorgu ve sayaçlar yazılır: e-posta, adres ve uzun rakam
 * dizileri (telefon, numara) sorgudan ayıklanır, geriye anlamlı sözcük kalmazsa hiçbir şey yazılmaz.
 * Ham sorgu, IP ve kullanıcı bilgisi saklanmaz.
 */
final class SearchQueryLog
{
    /** Günlüğe giren en çok sözcük sayısı. */
    private const MAX_WORDS = 8;

    /** Sütun uzunluğu. */
    private const MAX_LENGTH = 120;

    /** Bu uzunlukta ya da daha uzun rakam dizileri kişisel veri sayılır. */
    private const DIGIT_RUN = 5;

    public function __construct(private readonly QueryNormalizer $normalizer) {}

    /** Aramayı sayar; sorgu maskelendikten sonra boşalırsa kaydetmez. */
    public function record(string $locale, string $query, int $resultCount): void
    {
        $normalized = $this->mask($query);

        if ($normalized === '') {
            return;
        }

        if ($this->isFull() && ! SiteSearchQuery::query()->where('locale', $locale)->where('query_normalized', $normalized)->exists()) {
            return;
        }

        SiteSearchQuery::record($locale, $normalized, $resultCount === 0);
    }

    /**
     * Günlük satır üst sınırına ulaştı mı? Anonim istekle sınırsız büyümeyi önler; sayım her aramada değil kısa süreli
     * önbellekten okunur, sınır bu yüzden birkaç satır aşılabilir.
     */
    private function isFull(): bool
    {
        return Cache::remember('site:search:query-log-full', 60, fn (): bool => SiteSearchQuery::query()->count() >= (int) config('site.search.query_log.max_rows'));
    }

    /** Kişisel veri çıkarılmış, katlanmış sorgu; boş olabilir. */
    public function mask(string $query): string
    {
        $query = (string) preg_replace(['/\S+@\S+/u', '#(?:https?://|www\.)\S+#iu', '/\d{'.self::DIGIT_RUN.',}/u'], ' ', $query);
        $words = array_slice(array_filter(explode(' ', $this->normalizer->fold($query))), 0, self::MAX_WORDS);

        return mb_substr(implode(' ', $words), 0, self::MAX_LENGTH);
    }
}
