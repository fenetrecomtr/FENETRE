<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * PWA görsellerinin tekil sahibi (medya kütüphanesi bağlantı noktası): ikon kaynağı ve ekran görüntüleri.
 */
#[Fillable(['key'])]
class PwaAsset extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const KEY = 'pwa';

    public const COLLECTION_ICON = 'icon_source';

    public const COLLECTION_ICON_MASKABLE = 'icon_source_maskable';

    public const COLLECTION_SCREENSHOTS = 'screenshots';

    /** Tekil kaydı döndürür; yoksa oluşturur. */
    public static function instance(): self
    {
        return static::query()->firstOrCreate(['key' => self::KEY]);
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/png', 'image/webp', 'image/jpeg'];

        $this->addMediaCollection(self::COLLECTION_ICON)->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection(self::COLLECTION_ICON_MASKABLE)->singleFile()->acceptsMimeTypes($images);
        // Ekran görüntülerine herkese açık manifest bağlantı verir: panelin özel varsayılan diskinde kalamazlar.
        // (İkon kaynakları yalnız sunucuda okunur.)
        $this->addMediaCollection(self::COLLECTION_SCREENSHOTS)
            ->acceptsMimeTypes($images)
            ->useDisk(config('media-library.disk_name'));
    }
}
