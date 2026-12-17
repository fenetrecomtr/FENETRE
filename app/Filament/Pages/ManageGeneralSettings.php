<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Services\Panel\PanelPathManager;
use App\Services\Panel\PanelPathValidator;
use App\Settings\GeneralSettings;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Panel\PanelPath;
use App\Support\Security\SudoMode;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use UnitEnum;

/**
 * Marka, iletişim bilgileri ve çalışma saatleri gibi genel ayarlar. Varsayılan dil alanı bir ayar değildir: sitenin ana
 * dilini (URL'de önek taşımayan dil) kurulum yapılandırması belirler; alan yalnız bu değeri gösterir ve kaydedilmez.
 */
class ManageGeneralSettings extends SettingsPage
{
    use GuardsSettingsPage;

    private const E164_PATTERN = '/^\+[1-9]\d{6,14}$/';

    private const TIME_PATTERN = '/^([01]\d|2[0-3]):[0-5]\d$/';

    protected static string $settings = GeneralSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 90;

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsGeneralView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::SettingsGeneralManage;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.general.title');
    }

    public function getTitle(): string
    {
        return __('settings.general.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.general.section_brand'))
                ->icon(Heroicon::OutlinedTag)
                ->columns(2)
                ->schema([
                    TextInput::make('brand_name')
                        ->label(__('settings.general.brand_name'))
                        ->required()
                        ->maxLength(80),
                    TextInput::make('site_name')
                        ->label(__('settings.general.site_name'))
                        ->required()
                        ->maxLength(80),
                    TextInput::make('site_url')
                        ->label(__('settings.general.site_url'))
                        ->url()
                        ->maxLength(255),
                    $this->defaultLocaleInput(),
                ]),
            Section::make(__('settings.general.section_contact'))
                ->icon(Heroicon::OutlinedPhone)
                ->columns(2)
                ->schema([
                    $this->phoneInput('phone', 'settings.general.phone'),
                    $this->phoneInput('whatsapp', 'settings.general.whatsapp'),
                    TextInput::make('support_email')
                        ->label(__('settings.general.support_email'))
                        ->email()
                        ->maxLength(255),
                    TextInput::make('live_support_url')
                        ->label(__('settings.general.live_support_url'))
                        ->url()
                        ->maxLength(255),
                    Textarea::make('address')
                        ->label(__('settings.general.address'))
                        ->rows(2)
                        ->maxLength(500),
                ]),
            Section::make(__('settings.general.section_working_hours'))
                ->icon(Heroicon::OutlinedClock)
                ->schema([
                    Repeater::make('working_hours')
                        ->hiddenLabel()
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->itemLabel(fn (array $state): string => __('settings.days.'.($state['day'] ?? '')))
                        ->rule(fn (): Closure => $this->weekStructureRule())
                        ->columns(3)
                        ->schema([
                            Hidden::make('day'),
                            Toggle::make('is_open')
                                ->label(__('settings.general.is_open'))
                                ->live(),
                            TextInput::make('opens_at')
                                ->label(__('settings.general.opens_at'))
                                ->placeholder('HH:MM')
                                ->regex(self::TIME_PATTERN)
                                ->required(fn (Get $get): bool => (bool) $get('is_open'))
                                ->disabled(fn (Get $get): bool => ! $get('is_open')),
                            TextInput::make('closes_at')
                                ->label(__('settings.general.closes_at'))
                                ->placeholder('HH:MM')
                                ->regex(self::TIME_PATTERN)
                                ->required(fn (Get $get): bool => (bool) $get('is_open'))
                                ->disabled(fn (Get $get): bool => ! $get('is_open'))
                                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    $opensAt = $get('opens_at');

                                    if ($get('is_open') && is_string($opensAt) && is_string($value) && $value <= $opensAt) {
                                        $fail(__('settings.validation.closes_after_opens'));
                                    }
                                }),
                        ]),
                ]),
            $this->panelAddressSection(),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...$data,
            'default_locale' => app(SiteUrlPolicy::class)->defaultLocale(),
            'panel_path_display' => PanelPath::url(),
        ];
    }

    /**
     * Panel adresi: ayar formunun parçası değildir (kaydet düğmesi yazmaz); yalnız Sahip'e görünür ve uyarılı,
     * parola doğrulamalı ayrı bir eylemle değişir.
     */
    private function panelAddressSection(): Section
    {
        return Section::make(__('settings.panel_path.section'))
            ->icon(Heroicon::OutlinedLink)
            ->visible(fn (): bool => Gate::allows(Permission::SettingsPanelPathManage->value))
            ->schema([
                TextInput::make('panel_path_display')
                    ->label(__('settings.panel_path.current'))
                    ->helperText(__('settings.panel_path.helper'))
                    ->readOnly()
                    ->dehydrated(false)
                    ->suffixAction($this->changePanelPathAction()),
            ]);
    }

    private function changePanelPathAction(): Action
    {
        return Action::make('changePanelPath')
            ->label(__('settings.panel_path.change'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('danger')
            ->authorize(fn (): bool => Gate::allows(Permission::SettingsPanelPathManage->value))
            ->modalHeading(__('settings.panel_path.change'))
            ->modalDescription(__('settings.panel_path.warning'))
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalSubmitActionLabel(__('settings.panel_path.confirm'))
            ->fillForm(fn (): array => ['new_path' => PanelPath::current()])
            ->schema(fn (): array => [
                TextInput::make('new_path')
                    ->label(__('settings.panel_path.new'))
                    ->prefix(url('/').'/')
                    ->helperText(__('settings.panel_path.rules', ['min' => PanelPath::MIN_LENGTH, 'max' => PanelPath::MAX_LENGTH]))
                    ->required()
                    ->maxLength(PanelPath::MAX_LENGTH)
                    ->rule(fn (): Closure => $this->panelPathRule()),
                ...SudoMode::fields(),
            ])
            ->action(function (array $data, Action $action): void {
                abort_unless(Gate::allows(Permission::SettingsPanelPathManage->value), 403);

                if (! SudoMode::verify($data)) {
                    $action->halt();
                }

                $this->changePanelPath((string) $data['new_path'], $action);
            });
    }

    private function panelPathRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $error = $value === PanelPath::current()
                ? __('settings.panel_path.errors.unchanged')
                : app(PanelPathValidator::class)->errorFor((string) $value);

            if ($error !== null) {
                $fail($error);
            }
        };
    }

    /** Adresi değiştirir ve yönetimi yeni adreste açar (bu istek eski rotalarla çalıştığı için adres elle kurulur). */
    private function changePanelPath(string $path, Action $action): void
    {
        try {
            app(PanelPathManager::class)->change($path);
        } catch (ValidationException|RuntimeException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $action->halt();
        }

        Notification::make()->success()->persistent()
            ->title(__('settings.panel_path.changed'))
            ->body(PanelPath::url(path: $path))
            ->send();

        $this->redirect(PanelPath::url(static::getSlug(), $path));
    }

    /**
     * Ana dil: adres şeması, canonical, hreflang, site haritası ve `.md` ikizleri kurulum yapılandırmasından türediği
     * için panelden başka bir dil seçilemez.
     */
    private function defaultLocaleInput(): Select
    {
        $locale = app(SiteUrlPolicy::class)->defaultLocale();

        return Select::make('default_locale')
            ->label(__('settings.general.default_locale'))
            ->options([$locale => config('locales.supported.'.$locale, $locale)])
            ->selectablePlaceholder(false)
            ->required()
            ->in([$locale])
            ->dehydrated(false);
    }

    /** Telefon alanı: girilen biçimden bağımsız doğrulanır, E.164 olarak saklanır. */
    private function phoneInput(string $name, string $labelKey): TextInput
    {
        return TextInput::make($name)
            ->label(__($labelKey))
            ->inputMode('tel')
            ->autocomplete('tel')
            ->placeholder('+905000000000')
            ->maxLength(32)
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && ! preg_match(self::E164_PATTERN, self::stripPhoneFormatting($value))) {
                    $fail(__('settings.validation.phone_e164'));
                }
            })
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? self::stripPhoneFormatting($state) : null);
    }

    /** Çalışma saatleri tam olarak 7 satır ve haftanın günleriyle aynı sırada olmalıdır. */
    private function weekStructureRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $days = is_array($value) ? array_column(array_values($value), 'day') : [];

            if ($days !== GeneralSettings::WEEK_DAYS) {
                $fail(__('settings.validation.week_structure'));
            }
        };
    }

    private static function stripPhoneFormatting(string $value): string
    {
        return preg_replace('/[\s().-]/', '', $value) ?? $value;
    }
}
