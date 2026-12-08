<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Models\User;
use App\Services\Dashboard\DashboardLayoutResolver;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Services\Dashboard\WidgetPlacement;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Kontrol Paneli Düzeni: kullanıcı KENDİ bileşen sırasını, gizlenenleri ve sütun genişliklerini ayarlar.
 *
 * İstemci yalnız bileşen ANAHTARI, sıra, görünürlük ve genişlik gönderir; sınıf adı gelmez. Doğrulama
 * (kayıtlı anahtar, kullanıcının izni, izinli genişlik, gizlenemez bileşen, sürüm çakışması) `DashboardPreferenceRepository`
 * içindedir. Başka kullanıcının tercihine erişim yolu yoktur: kullanıcı oturumdan alınır.
 *
 * @property-read Schema $form
 */
class DashboardSettings extends Page
{
    use AuthorizesByPermission;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Form açıldığındaki tercih sürümü (iyimser kilit: başka sekmede değiştiyse kayıt reddedilir). */
    public ?int $version = null;

    protected static ?string $slug = 'dashboard-settings';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.dashboard.settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::DashboardCustomize;
    }

    public function getTitle(): string|Htmlable
    {
        return __('dashboard_widgets.settings.title');
    }

    public function mount(): void
    {
        $user = $this->user();
        $this->version = app(DashboardPreferenceRepository::class)->forUser($user)?->version;
        $this->form->fill(['items' => $this->currentItems($user)]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Repeater::make('items')
                    ->label(__('dashboard_widgets.settings.items'))
                    ->helperText(__('dashboard_widgets.settings.help'))
                    ->reorderable()
                    ->addable(false)
                    ->deletable(false)
                    ->collapsible(false)
                    ->itemLabel(fn (array $state): string => __('dashboard_widgets.widgets.'.($state['key'] ?? '')))
                    ->columns(2)
                    ->schema([
                        Hidden::make('key'),
                        Toggle::make('visible')
                            ->label(__('dashboard_widgets.settings.visible'))
                            ->disabled(fn (Get $get): bool => ! (DashboardWidgetRegistry::find((string) $get('key'))->hideable ?? true)),
                        Select::make('span')
                            ->label(__('dashboard_widgets.settings.width'))
                            ->options(fn (Get $get): array => collect(DashboardWidgetRegistry::find((string) $get('key'))->allowedSpans ?? [])
                                ->mapWithKeys(fn (int $span): array => [$span => __('dashboard_widgets.settings.spans.'.$span)])->all())
                            ->native(false)
                            ->selectablePlaceholder(false)
                            ->required(),
                    ]),
            ])
            ->statePath('data');
    }

    /** Sıra, görünürlük ve genişlikleri kaydeder; geçersiz seçim ya da sürüm çakışması bildirimle bildirilir. */
    public function save(): void
    {
        $items = array_values((array) ($this->form->getState()['items'] ?? []));
        $order = array_map(fn (array $item): string => (string) $item['key'], $items);
        $hidden = array_values(array_map(fn (array $item): string => (string) $item['key'], array_filter($items, fn (array $item): bool => ! ($item['visible'] ?? true))));
        $spans = [];

        foreach ($items as $item) {
            $spans[(string) $item['key']] = (int) $item['span'];
        }

        try {
            app(DashboardPreferenceRepository::class)->saveLayout($this->user(), $order, $hidden, $spans, $this->version);
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()->title(__('dashboard_widgets.settings.saved'))->send();

        $this->redirect(Dashboard::getUrl(), navigate: true);
    }

    /** Düzeni varsayılana döndürür. */
    public function resetLayout(): void
    {
        app(DashboardPreferenceRepository::class)->resetLayout($this->user());

        Notification::make()->success()->title(__('dashboard_widgets.settings.reset_done'))->send();

        $this->redirect(Dashboard::getUrl(), navigate: true);
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('dashboard_widgets.settings.back'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => Dashboard::getUrl()),
            Action::make('reset')
                ->label(__('dashboard_widgets.settings.reset'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->requiresConfirmation()
                ->action(fn () => $this->resetLayout()),
        ];
    }

    /**
     * Kullanıcının görebildiği bileşenler, mevcut yerleşim sırasıyla (gizlenenler dahil).
     *
     * @return list<array{key: string, visible: bool, span: int}>
     */
    private function currentItems(User $user): array
    {
        return array_map(
            fn (WidgetPlacement $placement): array => ['key' => $placement->key, 'visible' => ! $placement->hidden, 'span' => $placement->span],
            app(DashboardLayoutResolver::class)->resolve($user, includeHidden: true),
        );
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
