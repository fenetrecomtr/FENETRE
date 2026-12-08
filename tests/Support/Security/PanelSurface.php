<?php

namespace Tests\Support\Security;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Yönetim panelinin rota yüzeyini çıkarır: parametresiz GET sayfaları (liste/oluştur/ayar sayfaları) ve
 * kayıt parametreli sayfalar ayrı verilir. Yeni bir Resource veya sayfa eklendiğinde matris otomatik genişler.
 */
final class PanelSurface
{
    /** Panel girişi ve kimliksiz erişilebilen kimlik doğrulama sayfaları (matris dışı). */
    private const OPEN_NAMES = ['filament.admin.auth.login', 'filament.admin.auth.password-reset.reset', 'filament.admin.auth.password-reset.request'];

    /** @return array<string, string> rota adı => GET yolu (parametresiz sayfalar) */
    public static function staticPages(): array
    {
        $pages = [];

        foreach (self::panelRoutes() as $route) {
            if ($route->parameterNames() === [] && ! in_array($route->getName(), self::OPEN_NAMES, true)) {
                $pages[(string) $route->getName()] = '/'.ltrim($route->uri(), '/');
            }
        }

        ksort($pages);

        return $pages;
    }

    /** @return list<Route> */
    private static function panelRoutes(): array
    {
        return array_values(array_filter(
            RouteFacade::getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with((string) $route->getName(), 'filament.admin.') && in_array('GET', $route->methods(), true),
        ));
    }
}
