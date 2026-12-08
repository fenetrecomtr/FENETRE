<?php

namespace App\Filament\Resources\Cms\Media;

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
    /** Bloklarında medya kimliği tutabilen dil satırı tabloları. */
    private const BLOCK_TABLES = ['cms_page_translations', 'cms_post_translations', 'cms_catalog_profile_translations'];

    public function count(Media $media): int
    {
        $pattern = '[:,\\[] ?'.(int) $media->getKey().'[,}\\]]';
        $count = DB::table('seo_meta')->where('og_image_media_id', $media->getKey())->count();

        foreach (self::BLOCK_TABLES as $table) {
            $count += DB::table($table)->whereRaw('CAST(blocks AS CHAR) REGEXP ?', [$pattern])->count();
        }

        return $count + (int) ($media->model_type === (new Screenshot)->getMorphClass() || $media->model_type === Screenshot::class);
    }

    public function isUsed(Media $media): bool
    {
        return $this->count($media) > 0;
    }
}
