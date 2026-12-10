<?php

namespace App\Services\Panel;

use App\Models\Cms\PageTranslation;
use App\Models\Cms\Redirect;
use App\Models\Cms\SiteRoute;
use App\Support\Panel\PanelPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Lang;

/**
 * Yeni panel adresinin kuralları: küçük harfli tek yol parçası, uzunluk sınırı ve hiçbir şeyle çakışmama
 * (ayrılmış adlar, dil kodları, teknik uçlar, kayıtlı rotalar, herkese açık dosyalar, site içeriği ve yönlendirmeler).
 * Varsayılan adres her zaman geri dönüş yoludur ve kabul edilir.
 */
final class PanelPathValidator
{
    public function __construct(private readonly Router $router) {}

    /** Adres kullanılamıyorsa arayüz dilinde nedeni; kullanılabiliyorsa null. */
    public function errorFor(string $path): ?string
    {
        if ($path === PanelPath::DEFAULT) {
            return null;
        }

        $reason = match (true) {
            strlen($path) < PanelPath::MIN_LENGTH, strlen($path) > PanelPath::MAX_LENGTH => 'length',
            preg_match(PanelPath::PATTERN, $path) !== 1 => 'format',
            ! PanelPath::isUsable($path), file_exists(public_path($path)) => 'reserved',
            $this->isUsedByRoute($path) => 'route',
            $this->isUsedByContent($path) => 'content',
            default => null,
        };

        return $reason === null ? null : Lang::string('settings.panel_path.errors.'.$reason, ['min' => PanelPath::MIN_LENGTH, 'max' => PanelPath::MAX_LENGTH]);
    }

    /** Panelin kendi rotaları dışında kayıtlı bir rotanın ilk parçası mı? */
    private function isUsedByRoute(string $path): bool
    {
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $name = (string) $route->getName();

            if (str_starts_with($name, 'filament.'.PanelPath::PANEL_ID.'.') || str_starts_with($name, 'pwa.admin.')) {
                continue;
            }

            if (explode('/', trim($route->uri(), '/'))[0] === $path) {
                return true;
            }
        }

        return false;
    }

    /** Site sayfası, yayımlanmış (ya da eski) içerik yolu veya yönlendirme kaynağı bu adresi kullanıyor mu? */
    private function isUsedByContent(string $path): bool
    {
        $startsWith = fn (string $column): \Closure => fn (Builder $query): Builder => $query
            ->where($column, $path)
            ->orWhere($column, 'like', $path.'/%');

        return PageTranslation::query()->where('slug', $path)->whereHas('page', fn (Builder $query): Builder => $query->whereNull('parent_id'))->exists()
            || SiteRoute::query()->where($startsWith('path'))->exists()
            || Redirect::query()->where($startsWith('from_path'))->exists();
    }
}
