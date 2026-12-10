<?php

namespace App\Filament\Forms\Cms;

use Closure;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Lang;

/**
 * Desteklenen her dil için bir sekme üretir. Sekme başlığındaki rozet, dilin içeriğinin henüz
 * girilmediğini gösterir; böylece editör hangi dillerin eksik olduğunu bütün sekmeleri gezmeden görür.
 */
final class LocaleTabs
{
    /**
     * @param  string  $name  Sekme grubunun benzersiz adı.
     * @param  Closure(string): array<int, mixed>  $schema  Dil kodunu alıp o dilin bileşenlerini döndürür.
     * @param  string|null  $filledPath  Dolu/boş ayrımı için bakılan alan yolu; `{locale}` yer tutucusu dil kodudur.
     */
    public static function make(string $name, Closure $schema, ?string $filledPath = null): Tabs
    {
        $tabs = [];

        foreach (config('locales.supported') as $locale => $language) {
            $tab = Tab::make($language)
                ->key("{$name}-{$locale}")
                ->schema($schema($locale));

            if ($filledPath !== null) {
                $path = str_replace('{locale}', $locale, $filledPath);

                $tab->badge(fn (Get $get): ?string => filled($get($path)) ? null : Lang::string('cms_panel.tabs.empty'))
                    ->badgeColor('gray');
            }

            $tabs[] = $tab;
        }

        return Tabs::make($name)->tabs($tabs)->persistTabInQueryString($name)->columnSpanFull();
    }

    /** Dilin varsayılan (zorunlu) dil olup olmadığı. */
    public static function isDefault(string $locale): bool
    {
        return $locale === config('locales.default');
    }
}
