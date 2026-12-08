<?php

namespace App\Filament\Pages\Ops;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Services\Ops\Logs\LogReader;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Sistem: günlük görüntüleyici (salt okunur). Yalnız `security` ve `ops` kanalları, son 500 satır, maskelenmiş;
 * dosya indirme, arama veya silme yoktur. Uygulama hata günlüğü (`laravel.log`) bilerek dahil değildir: istisna
 * izleri yol ve değer sızdırabilir.
 *
 * Yetki: ayrı bir `logs.view` izni tanımlanana dek sağlık görüntüleme izni kullanılır (tek değişim noktası).
 */
class LogViewer extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 70;

    protected static ?string $slug = 'system/logs';

    protected string $view = 'filament.ops.logs.page';

    /** Görüntülenen kanal. */
    public string $channel = 'security';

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
        return __('ops_panel.logs.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ops_panel.logs.title');
    }

    /** @return list<string> */
    public function channels(): array
    {
        return app(LogReader::class)->channels();
    }

    /** @return list<string> */
    public function lines(): array
    {
        return app(LogReader::class)->tail($this->channel);
    }
}
