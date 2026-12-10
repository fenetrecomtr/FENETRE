<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\ResetPassword;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\Licensing\LicenseOverviewWidget;
use App\Filament\Widgets\Monitoring\FleetUptimeWidget;
use App\Filament\Widgets\Monitoring\OpenIncidentsWidget;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsurePrivilegedMfa;
use App\Http\Middleware\SetUserLocale;
use App\Http\Middleware\TrackLastActivity;
use App\Models\User;
use App\Support\Dashboard\Realtime\RealtimeClientConfig;
use App\Support\Panel\BlackPalette;
use App\Support\Panel\Brand;
use App\Support\Panel\InitialsAvatarProvider;
use App\Support\Panel\PanelPath;
use App\Support\Shortcuts\ShortcutsView;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\CompactTheme\CompactThemePlugin;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\SharpTheme\SharpThemePlugin;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Menü gruplarının sabit sırası (anahtarlar `lang/{tr,en,de,fr,nl}/navigation.php` içindedir). Kaynaklar/sayfalar
     * kendi grubunu `__('navigation.<anahtar>')` ile bildirir; yeni grup yalnızca buraya ve dil dosyasına eklenir.
     *
     * @var list<string>
     */
    public const NAVIGATION_GROUPS = [
        'sales',
        'catalog',
        'licensing',
        'billing',
        'support',
        'monitoring',
        'content',
        'services',
        'communications',
        'developer',
        'system',
    ];

    /** Panel adresi kayıttan önce çözülür (ayar aynası; rota önbelleği dosyası adrese göre seçilir). */
    public function register(): void
    {
        PanelPath::boot($this->app);

        parent::register();
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id(PanelPath::PANEL_ID)
            ->path(PanelPath::booted())
            ->login(Login::class)
            ->profile(EditProfile::class, isSimple: false)
            // Yeni e-posta adresi, adrese giden bağlantıyla doğrulanana kadar etkinleşmez (eski adrese iptal bağlantısı gider).
            ->emailChangeVerification()
            ->passwordReset(resetAction: ResetPassword::class)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: true)
            // Zorunluluğun kimde geçerli olduğuna (rol bazlı) bu ara katman karar verir; bkz. `EnsurePrivilegedMfa`.
            ->multiFactorAuthenticationRequiredMiddlewareName(EnsurePrivilegedMfa::class)
            ->brandName(fn (): string => Brand::name())
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('panel.head'))
            // Gerçek zamanlı istemci yapılandırması (yalnız genel değerler): bkz. `resources/js/panel/modules/realtime.js`.
            ->renderHook(PanelsRenderHook::HEAD_END, function (): HtmlString {
                $user = Filament::auth()->user();

                return RealtimeClientConfig::metaTag($user instanceof User ? $user : null);
            })
            // Komut paleti: kenar çubuğunda tetikleyici düğme, sayfa sonunda (yalnız oturum açıkken) palet penceresi.
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn (): View|HtmlString => Filament::auth()->check() ? view('livewire.search.palette-button') : new HtmlString(''))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): HtmlString => new HtmlString(Filament::auth()->check() ? Blade::render('@livewire(\'search.command-palette\')') : ''))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): HtmlString => new HtmlString(Vite::useBuildDirectory('build')->withEntryPoints(['resources/js/panel.js'])->toHtml()))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): View|HtmlString => ShortcutsView::render())
            ->userMenuItems([
                Action::make('shortcuts')
                    ->label(fn (): string => __('shortcuts.open'))
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->url('#')
                    ->extraAttributes(['x-on:click.prevent' => "\$dispatch('open-modal', { id: 'shortcuts-help' })"]),
            ])
            ->plugins([
                SharpThemePlugin::make(),
                CompactThemePlugin::make(),
            ])
            ->colors([
                'primary' => BlackPalette::shades(),
                'gray' => Color::Neutral,
            ])
            ->topbar(false)
            // Canlı akış açıkken yoklama yalnız güvenlik ağıdır (Reverb kesilirse bildirimler yine gelir).
            ->databaseNotifications()
            ->databaseNotificationsPolling(config('panel.realtime.enabled') ? '60s' : '30s')
            ->broadcasting(fn (): bool => (bool) config('panel.realtime.enabled'))
            // Filament'in kenar çubuğu arama kutusu yerine komut paleti (Ctrl/Cmd+K) kullanılır: `search.command-palette`.
            ->globalSearch(false)
            ->navigationGroups(array_map(
                fn (string $group): NavigationGroup => NavigationGroup::make(fn (): string => __("navigation.{$group}")),
                self::NAVIGATION_GROUPS,
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            // Önceki dalgaların yazdığı, otomatik keşfi kapalı bileşenler: kontrol paneline kayıt (sıra ve yetki
            // `DashboardWidgetRegistry` + `DashboardLayoutResolver` ile belirlenir).
            ->widgets([
                LicenseOverviewWidget::class,
                OpenIncidentsWidget::class,
                FleetUptimeWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([
                SetUserLocale::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                EnforceIdleTimeout::class,
                TrackLastActivity::class,
            ], isPersistent: true);
    }
}
