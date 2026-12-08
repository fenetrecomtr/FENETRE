<?php

namespace App\Support\Pwa;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use Closure;

/**
 * Manifest kısayollarının sabit kataloğu. Serbest URL kabul edilmez (çeviri ve güvenlik sorunu yok);
 * adresler panel yapılandırmasından türer. Yeni kaynak eklenince buraya bir satır eklenir.
 */
final class ShortcutCatalog
{
    /** @return array<string, Closure(): string> anahtar => kök-göreli adres üreticisi */
    private static function resolvers(): array
    {
        return [
            'dashboard' => fn (): string => Dashboard::getUrl(isAbsolute: false),
            'customers' => fn (): string => CustomerResource::getUrl('index', isAbsolute: false),
            'plans' => fn (): string => PlanResource::getUrl('index', isAbsolute: false),
            'modules' => fn (): string => ModuleResource::getUrl('index', isAbsolute: false),
            'settings' => fn (): string => ManageGeneralSettings::getUrl(isAbsolute: false),
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::resolvers());
    }

    /**
     * Anahtar => çevrilmiş etiket (form seçenekleri).
     *
     * @return array<string, string>
     */
    public static function options(?string $locale = null): array
    {
        return collect(self::keys())
            ->mapWithKeys(fn (string $key): array => [$key => self::label($key, $locale)])
            ->all();
    }

    public static function label(string $key, ?string $locale = null): string
    {
        return __('pwa.shortcuts.'.$key, [], $locale);
    }

    /**
     * Seçilen anahtarlardan kısayol öğeleri üretir; bilinmeyen anahtarlar atlanır, üst sınır uygulanır.
     *
     * @param  list<string>  $selected
     * @return list<array{key: string, url: string}>
     */
    public static function resolve(array $selected): array
    {
        $resolvers = self::resolvers();

        return collect($selected)
            ->filter(fn (string $key): bool => isset($resolvers[$key]))
            ->unique()
            ->take((int) config('pwa.shortcuts_max'))
            ->map(fn (string $key): array => ['key' => $key, 'url' => $resolvers[$key]()])
            ->values()
            ->all();
    }
}
