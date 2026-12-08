<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Enums\Currency;
use App\Livewire\Dashboard\FilterState;
use App\Models\User;
use App\Services\Dashboard\DashboardLayoutResolver;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Services\Dashboard\WidgetPlacement;
use App\Support\Dashboard\DashboardRangePreset;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Panelin açılış sayfası: dönem ve para birimi süzgeç çubuğu + kullanıcıya özel bileşen yerleşimi.
 *
 * Süzgeç seçimi oturumda ve kullanıcı tercihinde (`dashboard_preferences`) kalıcıdır; bileşenler süzgeci sayfadan
 * `pageFilters` olarak alır. Hangi bileşenin hangi sırayla çizileceğine `DashboardLayoutResolver` karar verir: izni
 * olmayan bileşen hiç oluşturulmaz (verisi hesaplanmaz bile).
 */
class Dashboard extends BaseDashboard
{
    use AuthorizesByPermission;
    use HasFiltersForm {
        mountHasFilters as private mountFilamentFilters;
        updatedFilters as private persistFilamentFilters;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 1;

    protected static function requiredPermission(): Permission
    {
        return Permission::DashboardView;
    }

    public static function getNavigationLabel(): string
    {
        return __('dashboard.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('dashboard.title');
    }

    public function getHeading(): string|Htmlable
    {
        return __('dashboard.greeting', ['name' => auth()->user()?->name]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('dashboard.subheading');
    }

    /** Geniş ekranda 12 sütunlu ızgara. */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 6, 'xl' => 12];
    }

    /**
     * Adreste ve oturumda süzgeç yoksa kullanıcının kayıtlı varsayılan dönemi ve para birimiyle başlanır; Filament'in
     * kendi bağlama adımı (form doldurma, oturuma yazma) bu başlangıç değeriyle çalışır.
     */
    public function mountHasFilters(): void
    {
        $user = auth()->user();

        if (! count($this->filters ?? []) && ! session()->has($this->getFiltersSessionKey()) && $user instanceof User) {
            $this->filters = FilterState::toArray(app(DashboardPreferenceRepository::class)->defaultFilter($user));
        }

        $this->mountFilamentFilters();
    }

    /** Süzgeç değişince geçerliyse bir sonraki açılış için kullanıcı tercihine de yazılır. */
    public function updatedFilters(): void
    {
        $this->persistFilamentFilters();

        $user = auth()->user();

        if ($user instanceof User && FilterState::error($this->filters) === null) {
            $filter = FilterState::resolve($this->filters, app(DashboardPreferenceRepository::class)->defaultFilter($user));
            app(DashboardPreferenceRepository::class)->rememberFilters($user, $filter->preset, $filter->currency);
        }
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('preset')
                    ->label(__('dashboard_widgets.filters.range'))
                    ->options(collect(DashboardRangePreset::cases())->mapWithKeys(fn (DashboardRangePreset $preset): array => [$preset->value => __('dashboard_widgets.filters.presets.'.$preset->value)])->all())
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->live(),
                DatePicker::make('from')
                    ->label(__('dashboard_widgets.filters.from'))
                    ->native(false)
                    ->maxDate(now())
                    ->live()
                    ->visible(fn (Get $get): bool => $get('preset') === DashboardRangePreset::Custom->value),
                DatePicker::make('to')
                    ->label(__('dashboard_widgets.filters.to'))
                    ->native(false)
                    ->maxDate(now())
                    ->live()
                    ->visible(fn (Get $get): bool => $get('preset') === DashboardRangePreset::Custom->value),
                Select::make('currency')
                    ->label(__('dashboard_widgets.filters.currency'))
                    ->options(['' => __('dashboard_widgets.filters.all_currencies')] + collect(Currency::cases())->mapWithKeys(fn (Currency $currency): array => [$currency->value => $currency->value])->all())
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->live(),
                Text::make(fn (): string => __('dashboard_widgets.filters.errors.'.FilterState::error($this->filters)))
                    ->color('danger')
                    ->extraAttributes(['role' => 'alert'])
                    ->columnSpanFull()
                    ->visible(fn (): bool => FilterState::error($this->filters) !== null),
            ]);
    }

    /** Başlık eylemleri: yerleşimi düzenle (kişiselleştirme izni gerekir) ve tüm bileşenleri yenile. */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label(__('dashboard_widgets.actions.refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(fn () => $this->dispatch('dashboard-domain-changed', domain: '*')),
            Action::make('customize')
                ->label(__('dashboard_widgets.actions.customize'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('gray')
                ->visible(fn (): bool => DashboardSettings::canAccess())
                ->url(fn (): string => DashboardSettings::getUrl()),
        ];
    }

    /** Izgara: kullanıcının yerleşimindeki her bileşen, seçtiği genişlikle ve geçerli süzgeçle çizilir. */
    public function getWidgetsContentComponent(): Component
    {
        return Grid::make($this->getColumns())
            ->schema(fn (): array => $this->placementComponents());
    }

    /** @return list<Livewire> */
    private function placementComponents(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        return collect(app(DashboardLayoutResolver::class)->resolve($user))
            ->filter(fn (WidgetPlacement $placement): bool => $placement->class::canView())
            ->map(fn (WidgetPlacement $placement): Livewire => Livewire::make($placement->class, fn (): array => [
                ...$this->getWidgetData(),
                'span' => $placement->span,
                'pageFilters' => $this->filters,
            ])->key($placement->key)->liberatedFromContainerGrid())
            ->values()
            ->all();
    }
}
