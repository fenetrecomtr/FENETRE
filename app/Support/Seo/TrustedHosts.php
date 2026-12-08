<?php

namespace App\Support\Seo;

use App\Settings\GeneralSettings;
use Illuminate\Database\QueryException;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/**
 * Güvenilir `Host` başlığı kalıpları. Yalnız TAM ana makine adları kabul edilir: uygulama adresi (APP_URL), panelden girilen
 * site adresi ve ortamdan açıkça verilen takma adlar (`TRUSTED_HOST_ALIASES`); alt alan adları kendiliğinden güvenilir
 * sayılmaz. localhost yalnız yerel/test ortamında açıktır. Bunlar dışındaki bir Host başlığı isteği reddedilir; böylece
 * yönlendirmeler ve mutlak adresler sahte Host ile yansıtılamaz.
 */
final class TrustedHosts
{
    /** @return list<string> */
    public function __invoke(): array
    {
        $hosts = [$this->host((string) config('app.url')), $this->host($this->siteUrl()), ...$this->aliases()];

        if (app()->environment('local', 'testing')) {
            array_push($hosts, 'localhost', '127.0.0.1', '[::1]');
        }

        return array_values(array_map(
            fn (string $host): string => '^'.preg_quote($host, '/').'$',
            array_unique(array_filter($hosts)),
        ));
    }

    /**
     * Açık takma ad listesi (virgülle); her öge ana makine adı ya da adres olabilir.
     *
     * @return list<string>
     */
    private function aliases(): array
    {
        return array_values(array_map(
            fn (string $alias): string => $this->host(str_contains($alias, '://') ? $alias : 'https://'.$alias),
            array_filter(array_map('trim', explode(',', (string) config('site.trusted_host_aliases')))),
        ));
    }

    private function siteUrl(): string
    {
        try {
            return (string) app(GeneralSettings::class)->site_url;
        } catch (QueryException|MissingSettings) {
            // Ayar tablosu henüz yoksa (kurulum öncesi) yalnızca APP_URL geçerlidir.
            return '';
        }
    }

    private function host(string $url): string
    {
        return strtolower((string) parse_url($url, PHP_URL_HOST));
    }
}
