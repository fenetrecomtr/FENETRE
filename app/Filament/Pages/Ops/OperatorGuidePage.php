<?php

namespace App\Filament\Pages\Ops;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Support\Ops\Guide\OperatorGuide;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Sistem: operatör kurulum rehberi. İçerik `OperatorGuide` sınıfından gelir (terminaldeki `ops:guide` ile aynı kaynak);
 * sayfa yalnız salt okunur çizim yapar, hiçbir ortam değeri göstermez. Yetki sistem sağlığı görüntüleme iznidir.
 */
class OperatorGuidePage extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 80;

    protected static ?string $slug = 'system/setup-guide';

    protected string $view = 'filament.ops.guide.page';

    protected static function requiredPermission(): Permission
    {
        return Permission::SystemHealthView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('ops_guide.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ops_guide.title');
    }

    /**
     * Rehber bölümleri.
     *
     * @return list<array<string, mixed>>
     */
    public function sections(): array
    {
        return app(OperatorGuide::class)->sections();
    }
}
