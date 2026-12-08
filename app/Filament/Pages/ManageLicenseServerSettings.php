<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Settings\LicenseServerSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Lisans sunucusu iş kuralı ayarları: tolerans, azami alan adı bağı, satın alma adresi, indirme bağı ömrü,
 * paylaşım eşiği/otomatik askı ve istek günlüğü saklama süresi. Boş alan "sistem varsayılanı" demektir
 * (`config/licensing.php`). Satın alma adresi ve otomatik askı kritik alandır: iptal yetkisi ve parola yeniden
 * doğrulaması ister (yetkisiz kullanıcıda kilitli).
 */
class ManageLicenseServerSettings extends SettingsPage
{
    use GuardsSettingsPage;

    protected static string $settings = LicenseServerSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 9;

    protected static function requiredPermission(): Permission
    {
        return Permission::LicensesView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::LicensesUpdate;
    }

    protected static function criticalPermission(): ?Permission
    {
        return Permission::LicensesRevoke;
    }

    /** @return list<string> */
    protected static function criticalFields(): array
    {
        return ['purchase_url', 'auto_suspend_on_sharing'];
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getNavigationLabel(): string
    {
        return __('license_panel.settings.title');
    }

    public function getTitle(): string
    {
        return __('license_panel.settings.title');
    }

    public function getSubheading(): ?string
    {
        return __('license_panel.settings.description');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('license_panel.settings.sections.licensing'))->icon(Heroicon::OutlinedKey)->columns(2)->schema([
                $this->number('default_grace_days', 0, 60),
                $this->number('default_max_activations', 1, 20),
                $this->number('renewal_courtesy_days', 0, 30),
            ]),
            Section::make(__('license_panel.settings.sections.sales'))->icon(Heroicon::OutlinedShoppingCart)->columns(2)->schema([
                TextInput::make('purchase_url')
                    ->label(__('license_panel.settings.fields.purchase_url'))
                    ->helperText(__('license_panel.settings.help.purchase_url'))
                    ->url()
                    ->regex('/^https:\/\/[^#@]*$/i')
                    ->maxLength(255)
                    ->disabled(fn (): bool => ! $this->canManageCritical())
                    ->columnSpanFull(),
            ]),
            Section::make(__('license_panel.settings.sections.protection'))->icon(Heroicon::OutlinedShieldCheck)->columns(2)->schema([
                $this->number('sharing_alert_threshold', 2, 50),
                Toggle::make('auto_suspend_on_sharing')
                    ->label(__('license_panel.settings.fields.auto_suspend_on_sharing'))
                    ->helperText(__('license_panel.settings.help.auto_suspend_on_sharing'))
                    ->disabled(fn (): bool => ! $this->canManageCritical()),
                $this->number('download_link_ttl_minutes', 5, 60),
                $this->number('check_log_retention_days', 30, 730),
            ]),
        ]);
    }

    /** Aralığı sınırlı, boş bırakılabilen sayı alanı (boş = sistem varsayılanı). */
    private function number(string $name, int $min, int $max): TextInput
    {
        return TextInput::make($name)
            ->label(__('license_panel.settings.fields.'.$name))
            ->helperText(__('license_panel.settings.help.range', ['min' => $min, 'max' => $max, 'default' => $this->defaultOf($name)]))
            ->numeric()
            ->integer()
            ->minValue($min)
            ->maxValue($max)
            ->placeholder((string) $this->defaultOf($name));
    }

    /** Sistem varsayılanı (yapılandırma) değeri. */
    private function defaultOf(string $name): string
    {
        $value = $name === 'check_log_retention_days'
            ? config('licensing.check_log_retention_days')
            : config('licensing.defaults.'.str_replace('default_', '', $name));

        return (string) $value;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->withoutUnauthorizedCriticalFields($data);
    }
}
