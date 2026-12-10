<?php

namespace App\Support\Media;

use App\Models\Cms\Screenshot;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Bir medya kaydının içerikte kullanım sayısı: blok verisinde başvuru, SEO sosyal görseli ve ekran görüntüsü sahipliği.
 * Blok başvuruları JSON metninde kimlik değeri aranarak bulunur; ilgisiz bir sayı eşleşirse "kullanımda" sayılması
 * güvenli yöndür (kullanımdaki dosya silinemez), yanlış negatif oluşmaz.
 */
final class MediaUsage
{
    /** @var array<int, int>|null `referenceCounts()` sonucu (nesne ömrü boyunca). */
    private ?array $references = null;

    /** Bloklarında medya kimliği tutabilen dil satırı tabloları. */
    private const BLOCK_TABLES = ['cms_page_translations', 'cms_post_translations', 'cms_catalog_profile_translations'];

    public function count(Media $media): int
    {
        $pattern = '[:,\\[] ?'.(int) $media->getKey().'[,}\\]]';
        $count = DB::table('seo_meta')->where('og_image_media_id', $media->getKey())->count();

        foreach (self::BLOCK_TABLES as $table) {
            $count += DB::table($table)->whereRaw('CAST(blocks AS CHAR) REGEXP ?', [$pattern])->count();
        }

        return $count + $this->ownedByScreenshot($media);
    }

    /**
     * Tüm medya için kullanım sayılarını tek taramada çıkarır (liste ekranı için; `count()` her medyada ayrı sorgu
     * çalıştırır). Sayılar `count()` ile aynı kurala uyar: blok başvurusu satır başına bir kez sayılır, SEO görseli ve
     * ekran görüntüsü sahipliği eklenir. Sonuç bu nesnenin ömrü boyunca bellekte tutulur; liste isteği başına
     * yeni bir nesne kullanın.
     */
    public function countFromSnapshot(Media $media): int
    {
        return ($this->referenceCounts()[$media->getKey()] ?? 0) + $this->ownedByScreenshot($media);
    }

    /**
     * Hiçbir yerde kullanılmayan, site koleksiyonlarındaki medya kimlikleri.
     *
     * @return list<int>
     */
    public function unusedIds(): array
    {
        return array_values(Media::query()->whereIn('collection_name', MediaUploader::COLLECTIONS)->get()
            ->reject(fn (Media $media): bool => $this->countFromSnapshot($media) > 0)
            ->map(fn (Media $media): int => (int) $media->getKey())
            ->all());
    }

    public function isUsed(Media $media): bool
    {
        return $this->count($media) > 0;
    }

    /** Medya bir ekran görüntüsü kaydına aitse 1, değilse 0. */
    private function ownedByScreenshot(Media $media): int
    {
        return (int) ($media->model_type === (new Screenshot)->getMorphClass() || $media->model_type === Screenshot::class);
    }

    /**
     * Medya kimliği => blok ve SEO başvuru sayısı. Bloklardaki kimlikler `count()` ile aynı kalıpla (`:12,` `[12]` ...)
     * ayıklanır (kapanış ayracı yalnız bakılır, tüketilmez; böylece `[1,2,3]` içindeki her kimlik bulunur).
     *
     * @return array<int, int>
     */
    private function referenceCounts(): array
    {
        if ($this->references !== null) {
            return $this->references;
        }

        $counts = [];

        foreach (DB::table('seo_meta')->whereNotNull('og_image_media_id')->pluck('og_image_media_id') as $id) {
            $counts[(int) $id] = ($counts[(int) $id] ?? 0) + 1;
        }

        foreach (self::BLOCK_TABLES as $table) {
            foreach (DB::table($table)->whereNotNull('blocks')->pluck('blocks') as $blocks) {
                preg_match_all('/[:,\[] ?(\d+)(?=[,}\]])/', (string) $blocks, $matches);

                foreach (array_unique($matches[1]) as $id) {
                    $counts[(int) $id] = ($counts[(int) $id] ?? 0) + 1;
                }
            }
        }

        return $this->references = $counts;
    }
}
