<?php

namespace App\Site\Blocks;

use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Site\Search\SearchIndexer;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;

/**
 * Zamanlanmış blokların panelde kayıt değişmeden açılıp kapanmasını kalıcı çıktılara bildirir: son denetimden bu yana
 * penceresi değişen yayımlı içerik varsa `SeoEpoch` artırılır (sayfa önbelleği, besleme, site haritası, metin dosyaları)
 * ve o içeriğin arama belgesi yeniden yazılır. Zamanlayıcı dakikada bir çağırır (`routes/console/site.php`).
 */
final class BlockWindowWatcher
{
    private const STATE_KEY = 'site:blocks:window-checked-at';

    /** @var list<class-string<ContentTranslation>> */
    private const TRANSLATIONS = [PageTranslation::class, PostTranslation::class, CatalogProfileTranslation::class];

    public function __construct(
        private readonly BlockWindow $window,
        private readonly SearchIndexer $indexer,
    ) {}

    /** @return int Penceresi değiştiği için yeniden dizinlenen dil satırı sayısı. */
    public function sync(): int
    {
        $now = now()->getTimestamp();
        // Durum kaydı yoksa (boş önbellek) geçmişteki tüm değişimler bir kez işlenir.
        $since = (int) Cache::get(self::STATE_KEY, 0);
        $changed = [];

        foreach (self::TRANSLATIONS as $class) {
            foreach ($class::query()->with($class::contentRelation())->published()->whereLike('blocks', '%visible\_%')->lazyById() as $translation) {
                $crossed = array_filter(
                    $this->window->transitions((array) $translation->blocks),
                    fn (int $moment): bool => $moment > $since && $moment <= $now,
                );

                if ($crossed !== []) {
                    $changed[] = $translation;
                }
            }
        }

        if ($changed !== []) {
            SeoEpoch::bump();

            foreach ($changed as $translation) {
                $this->indexer->sync($translation->content(), $translation->locale);
            }
        }

        Cache::forever(self::STATE_KEY, $now);

        return count($changed);
    }
}
