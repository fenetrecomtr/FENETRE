<?php

namespace App\Filament\Resources\Concerns;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Yönetim adreslerinde ULID yerine okunur anahtar kullanılır: `/admin/blog/posts/yeni-surum-duyurusu-12/edit`.
 * Anahtar = kaydın başlığının slug'ı + `-` + kayıt numarası; numara adresi benzersiz kılar, ad değişse de eski adres çalışır.
 * Eski ULID adresleri de çözülmeye devam eder (Livewire kayıt yenilemesi için).
 * Slug'ı kendi sayfa ağacından türeyen kaynaklar (`Sayfalar`, `Hizmetler`) `UsesSlugRouteKey` kullanır.
 */
trait UsesReadableRouteKey
{
    /**
     * @param  array<mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        if (($parameters['record'] ?? null) instanceof Model) {
            $parameters['record'] = static::readableRouteKey($parameters['record']);
        }

        return parent::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }

    /** `{başlık-slug}-{numara}`; başlık yoksa yalnız numara. */
    public static function readableRouteKey(Model $record): string
    {
        $title = static::getRecordTitle($record);
        $slug = Str::slug(Str::limit(strip_tags($title instanceof Htmlable ? $title->toHtml() : (string) $title), 80, ''));

        return $slug === '' ? (string) $record->getKey() : $slug.'-'.$record->getKey();
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        if (preg_match('/(?:^|-)(\d+)$/', (string) $key, $found) !== 1) {
            return parent::resolveRecordRouteBinding($key, $modifyQuery);
        }

        $query = static::getRecordRouteBindingEloquentQuery();

        if ($modifyQuery) {
            $query = $modifyQuery($query) ?? $query;
        }

        return $query->whereKey((int) $found[1])->first();
    }
}
