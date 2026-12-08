<?php

namespace App\Services\Accounts;

use App\Support\Panel\PanelPath;
use Illuminate\Http\Request;

/**
 * Girişten sonra dönülecek adres. Oturumda saklanan değer ancak bu uygulamanın ilgili alanının altındaysa kullanılır:
 * yönetici yalnız panele, müşteri yalnız müşteri alanına döner (açık yönlendirme olmaz).
 */
final class IntendedDestination
{
    private const KEY = 'url.intended';

    public function __construct(
        private readonly CustomerAreaUrls $area,
        private readonly CustomerSession $sessions,
        private readonly AccountUrls $accounts,
    ) {}

    public function remember(Request $request): void
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $request->session()->put(self::KEY, $request->fullUrl());
        }
    }

    public function forAdministrator(Request $request): string
    {
        return $this->within($request, [PanelPath::url()]) ?? PanelPath::url();
    }

    public function forCustomer(Request $request): string
    {
        $locale = $this->accounts->locale($this->sessions->current($request)->locale ?? $this->accounts->preferredLocale($request));
        $roots = array_map(
            fn (string $candidate): string => rtrim(url('/'), '/').rtrim($this->area->rootPath($candidate), '/'),
            $this->accounts->locales(),
        );

        // Başka dilin adresi de kabul edilir: alanın kapısı onu hesabın dilindeki karşılığına yönlendirir.
        return $this->within($request, $roots) ?? $this->area->url('home', $locale);
    }

    /**
     * Saklı adres yalnız verilen köklerden birinin altındaysa döner (açık yönlendirme olmaz); her durumda oturumdan silinir.
     *
     * @param  list<string>  $areas
     */
    private function within(Request $request, array $areas): ?string
    {
        $url = $request->session()->pull(self::KEY);

        if (! is_string($url) || str_contains($url, '\\') || str_contains($url, '..')) {
            return null;
        }

        foreach ($areas as $area) {
            if (! str_starts_with($url, $area)) {
                continue;
            }

            $rest = substr($url, strlen($area));

            if ($rest === '' || $rest[0] === '/' || $rest[0] === '?') {
                return $url;
            }
        }

        return null;
    }
}
