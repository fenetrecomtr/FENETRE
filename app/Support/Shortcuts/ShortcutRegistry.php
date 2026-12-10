<?php

namespace App\Support\Shortcuts;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use Closure;
use Illuminate\Support\Collection;

/**
 * Panel klavye kısayollarının tek kaynağı.
 *
 * Tanımlar PHP'de tutulur, sayfaya JSON olarak gömülür (`resources/views/panel/shortcuts.blade.php`)
 * ve `resources/js/panel/shortcuts.js` tarafından uygulanır. Yeni bir sayfa kendi kısayolunu
 * `ShortcutRegistry::extend()` ile ekler; betikte değişiklik gerekmez.
 */
final class ShortcutRegistry
{
    /** Bir kayıt listesi sayfasındaki "yeni" ve kayıt sayfasındaki "düzenle" bağlantıları. */
    private const CREATE_SELECTOR = '.fi-header a[href$="/create"]';

    private const EDIT_SELECTOR = '.fi-header a[href$="/edit"]';

    /** @var list<Closure(): iterable<Shortcut>> */
    private static array $extensions = [];

    /** @param  Closure(): iterable<Shortcut>  $extension */
    public static function extend(Closure $extension): void
    {
        self::$extensions[] = $extension;
    }

    /** Kayıtlı eklentileri temizler (testler için). */
    public static function flush(): void
    {
        self::$extensions = [];
    }

    /** @return Collection<int, Shortcut> */
    public static function all(): Collection
    {
        $shortcuts = collect(self::defaults());

        foreach (self::$extensions as $extension) {
            $shortcuts->push(...$extension());
        }

        return $shortcuts->values();
    }

    /**
     * Yardım penceresi için kategorilere ayrılmış liste.
     *
     * @param  Collection<int, Shortcut>|null  $shortcuts  Önceden hesaplanmış liste; verilmezse hesaplanır.
     * @return Collection<string, Collection<int, Shortcut>>
     */
    public static function grouped(?Collection $shortcuts = null): Collection
    {
        $shortcuts ??= self::all();

        return collect(ShortcutCategory::cases())
            ->mapWithKeys(fn (ShortcutCategory $category): array => [
                $category->value => $shortcuts->filter(fn (Shortcut $shortcut): bool => $shortcut->category === $category)->values(),
            ])
            ->filter(fn (Collection $items): bool => $items->isNotEmpty());
    }

    /**
     * Tarayıcı betiği için JSON'a çevrilebilir liste.
     *
     * @param  Collection<int, Shortcut>|null  $shortcuts  Önceden hesaplanmış liste; verilmezse hesaplanır.
     * @return list<array<string, mixed>>
     */
    public static function payload(?Collection $shortcuts = null): array
    {
        return array_values(($shortcuts ?? self::all())->map(fn (Shortcut $shortcut): array => $shortcut->toArray())->all());
    }

    /** @return list<Shortcut> */
    private static function defaults(): array
    {
        $shortcuts = [
            new Shortcut('search', ShortcutCategory::General, ['mod+k'], 'search', ShortcutAction::FocusSearch),
            new Shortcut('focus-search', ShortcutCategory::General, ['/'], 'focus_search', ShortcutAction::FocusSearch),
            new Shortcut('help', ShortcutCategory::General, ['?'], 'help', ShortcutAction::OpenHelp),
            new Shortcut('close', ShortcutCategory::General, ['escape'], 'close', ShortcutAction::Dismiss),
            new Shortcut('create', ShortcutCategory::Records, ['n'], 'create', ShortcutAction::Click, self::CREATE_SELECTOR),
            new Shortcut('edit', ShortcutCategory::Records, ['e'], 'edit', ShortcutAction::Click, self::EDIT_SELECTOR),
        ];

        return [...$shortcuts, ...self::navigationShortcuts()];
    }

    /**
     * "g" + harf ile gidilen sayfalar; yalnızca oturum sahibinin erişebildikleri eklenir.
     *
     * @return list<Shortcut>
     */
    private static function navigationShortcuts(): array
    {
        $targets = [
            ['dashboard', 'd', Dashboard::canAccess(), fn (): string => Dashboard::getUrl()],
            ['customers', 'c', CustomerResource::canViewAny(), fn (): string => CustomerResource::getUrl('index')],
            ['plans', 'p', PlanResource::canViewAny(), fn (): string => PlanResource::getUrl('index')],
            ['modules', 'm', ModuleResource::canViewAny(), fn (): string => ModuleResource::getUrl('index')],
            ['settings', 's', ManageGeneralSettings::canAccess(), fn (): string => ManageGeneralSettings::getUrl()],
        ];

        $shortcuts = [];

        foreach ($targets as [$name, $letter, $accessible, $url]) {
            if ($accessible) {
                $shortcuts[] = new Shortcut("go-{$name}", ShortcutCategory::Navigation, ['g', $letter], "go_{$name}", ShortcutAction::Navigate, $url());
            }
        }

        return $shortcuts;
    }
}
