<?php

namespace App\Services\Search\Panel\Commands;

use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Closure;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;

/**
 * Komut paletinin EYLEM listesi (Yeni müşteri, Yeni lisans...). Her eylem kullanıcının yetkisine göre süzülür:
 * "oluştur" eylemleri kaynağın kendi `canCreate()` kararına bağlıdır, yetkisiz eylem listelenmez. Durum değiştiren
 * eylemler paletten DOĞRUDAN çalışmaz; ilgili oluşturma sayfasını açar (tehlikeli iş paletten yapılmaz).
 *
 * Başka alanlar `extend()` ile kendi eylemlerini ekler.
 */
final class PaletteCommandRegistry
{
    /** Paletin tanıdığı komut adları. */
    public const COMMAND_SHORTCUTS = 'shortcuts';

    public const COMMAND_NOTIFICATIONS_READ = 'notifications-read';

    /** @var list<Closure(User): iterable<PaletteEntry>> */
    private static array $extensions = [];

    /** @param  Closure(User): iterable<PaletteEntry>  $extension */
    public static function extend(Closure $extension): void
    {
        self::$extensions[] = $extension;
    }

    /** Kayıtlı eklentileri temizler (testler için). */
    public static function flush(): void
    {
        self::$extensions = [];
    }

    /** @return list<PaletteEntry> */
    public function for(User $user): array
    {
        $entries = [
            ...$this->creates(),
            new PaletteEntry('shortcuts', __('search_panel.actions.shortcuts'), Heroicon::OutlinedCommandLine, command: self::COMMAND_SHORTCUTS, keywords: __('search_panel.keywords.shortcuts')),
            new PaletteEntry('notifications-read', __('search_panel.actions.notifications_read'), Heroicon::OutlinedBellSlash, command: self::COMMAND_NOTIFICATIONS_READ, keywords: __('search_panel.keywords.notifications_read')),
        ];

        foreach (self::$extensions as $extension) {
            array_push($entries, ...$extension($user));
        }

        return $entries;
    }

    /** @return list<PaletteEntry> */
    private function creates(): array
    {
        /** @var list<array{0: class-string<resource>, 1: string, 2: Heroicon}> $targets */
        $targets = [
            [CustomerResource::class, 'new_customer', Heroicon::OutlinedUserPlus],
            [LicenseResource::class, 'new_license', Heroicon::OutlinedKey],
            [PlanResource::class, 'new_plan', Heroicon::OutlinedRectangleStack],
            [ModuleResource::class, 'new_module', Heroicon::OutlinedPuzzlePiece],
            [PageResource::class, 'new_page', Heroicon::OutlinedDocumentText],
            [PostResource::class, 'new_post', Heroicon::OutlinedNewspaper],
            [UserResource::class, 'new_user', Heroicon::OutlinedUserPlus],
        ];
        $entries = [];

        foreach ($targets as [$resource, $key, $icon]) {
            if ($resource::canCreate() && array_key_exists('create', $resource::getPages())) {
                $entries[] = new PaletteEntry("create-{$key}", __('search_panel.actions.'.$key), $icon, url: $resource::getUrl('create'), keywords: __('search_panel.keywords.'.$key));
            }
        }

        return $entries;
    }
}
