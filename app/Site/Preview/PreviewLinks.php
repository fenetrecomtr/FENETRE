<?php

namespace App\Site\Preview;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * Taslak içerik önizleme bağlantıları. Bağlantı imzalıdır ve kısa ömürlüdür (`site.preview_ttl_minutes`);
 * ayrıca açan kişinin panel oturumu ve içeriği düzenleme yetkisi gerekir (`PreviewController`).
 * Yalnız adres izinli içerik türleri için üretilir: sayfa, yazı, katalog profili.
 */
final class PreviewLinks
{
    /** URL türü => model sınıfı. */
    public const TYPES = [
        'page' => Page::class,
        'post' => Post::class,
        'profile' => CatalogProfile::class,
    ];

    /** İçeriğin dildeki imzalı önizleme adresi. */
    public function url(Model $content, string $locale): string
    {
        return URL::temporarySignedRoute('site.preview', now()->addMinutes((int) config('site.preview_ttl_minutes')), [
            'type' => (string) array_search($content::class, self::TYPES, true),
            'publicId' => (string) $content->getAttribute('public_id'),
            'locale' => $locale,
        ]);
    }

    /** Adresteki tür ve herkese açık kimlikten içeriği bulur; yoksa null. */
    public function resolve(string $type, string $publicId): ?Model
    {
        $class = self::TYPES[$type] ?? null;

        return $class === null ? null : $class::query()->where('public_id', $publicId)->first();
    }
}
