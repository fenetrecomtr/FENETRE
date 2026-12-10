<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Models\PwaAsset;
use App\Settings\PwaSettings;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\HealthReport;
use App\Support\Pwa\IconStore;
use App\Support\Pwa\ShortcutCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Uygulama (PWA) ayarları: durum, görünüm, ikonlar, kısayollar ve mağaza (TWA) bilgileri. */
class ManagePwaSettings extends SettingsPage
{
    use GuardsSettingsPage;

    private const HEX_COLOR = '/^#[0-9a-fA-F]{6}\z/D';

    private const PACKAGE_NAME = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+\z/D';

    private const SHA256_FINGERPRINT = '/^([0-9A-F]{2}:){31}[0-9A-F]{2}\z/iD';

    protected static string $settings = PwaSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 92;

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsPwaView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::SettingsPwaManage;
    }

    protected static function criticalPermission(): ?Permission
    {
        return Permission::SettingsPwaManageCritical;
    }

    /** @return list<string> */
    protected static function criticalFields(): array
    {
        return ['admin_enabled', 'site_enabled', 'twa_package_name', 'twa_sha256_fingerprints'];
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('pwa.page.title');
    }

    public function getTitle(): string
    {
        return __('pwa.page.title');
    }

    public function getSubheading(): ?string
    {
        return __('pwa.page.description');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model(PwaAsset::instance())
            ->components([
                $this->statusSection(),
                $this->appearanceSection(),
                $this->iconsSection(),
                $this->shortcutsSection(),
                $this->storeSection(),
                $this->healthSection(),
            ]);
    }

    /** Yedek ikonları yeniden üretme ve eski sürümleri budama eylemi. */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('regenerate')
                ->label(__('pwa.actions.regenerate'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->authorize(Permission::SettingsPwaManage)
                ->action(function (IconStore $store): void {
                    abort_unless($this->canEdit(), 403);

                    $store->regenerate();
                    $store->prune();

                    Notification::make()->success()->title(__('pwa.actions.regenerated'))->send();
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->withoutUnauthorizedCriticalFields($data);
    }

    /** Ayarlar kaydedildikten sonra medya (ikon kaynağı, ekran görüntüleri) ilişkileri de kaydedilir. */
    protected function afterSave(): void
    {
        $this->form->saveRelationships();
    }

    /**
     * Seçenek listesi: anahtar => çevrilmiş etiket (pwa.options.{grup}.{anahtar}).
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private function labelled(array $keys, string $group): array
    {
        return array_combine($keys, array_map(fn (string $key): string => __('pwa.options.'.$group.'.'.$key), $keys));
    }

    private function statusSection(): Section
    {
        return Section::make(__('pwa.sections.status'))
            ->icon(Heroicon::OutlinedPower)
            ->columns(2)
            ->schema([
                Toggle::make('admin_enabled')->disabled(fn (): bool => ! $this->canManageCritical())->label(__('pwa.fields.admin_enabled'))->helperText(__('pwa.helpers.admin_enabled')),
                Toggle::make('site_enabled')->disabled(fn (): bool => ! $this->canManageCritical())->label(__('pwa.fields.site_enabled'))->helperText(__('pwa.helpers.site_enabled')),
            ]);
    }

    private function appearanceSection(): Section
    {
        return Section::make(__('pwa.sections.appearance'))
            ->icon(Heroicon::OutlinedSwatch)
            ->columns(2)
            ->schema([
                TextInput::make('short_name')
                    ->label(__('pwa.fields.short_name'))
                    ->helperText(__('pwa.helpers.short_name'))
                    ->maxLength(12),
                Select::make('display')
                    ->label(__('pwa.fields.display'))
                    ->options($this->labelled(PwaSettings::DISPLAY_MODES, 'display'))
                    ->required()
                    ->in(PwaSettings::DISPLAY_MODES),
                Textarea::make('description')
                    ->label(__('pwa.fields.description'))
                    ->rows(2)
                    ->maxLength(160)
                    ->columnSpanFull(),
                ColorPicker::make('theme_color')->label(__('pwa.fields.theme_color'))->required()->regex(self::HEX_COLOR),
                ColorPicker::make('theme_color_dark')
                    ->label(__('pwa.fields.theme_color_dark'))
                    ->helperText(__('pwa.helpers.theme_color_dark'))
                    ->required()
                    ->regex(self::HEX_COLOR),
                ColorPicker::make('background_color')->label(__('pwa.fields.background_color'))->required()->regex(self::HEX_COLOR),
                ColorPicker::make('icon_background_color')
                    ->label(__('pwa.fields.icon_background_color'))
                    ->helperText(__('pwa.helpers.icon_background_color'))
                    ->regex(self::HEX_COLOR),
                Select::make('categories')
                    ->label(__('pwa.fields.categories'))
                    ->multiple()
                    ->options($this->labelled(config('pwa.categories'), 'categories'))
                    ->in(config('pwa.categories')),
                Select::make('tv_mode')
                    ->label(__('pwa.fields.tv_mode'))
                    ->helperText(__('pwa.helpers.tv_mode'))
                    ->options($this->labelled(PwaSettings::TV_MODES, 'tv_mode'))
                    ->required()
                    ->in(PwaSettings::TV_MODES),
                Toggle::make('window_controls_overlay')
                    ->label(__('pwa.fields.window_controls_overlay'))
                    ->helperText(__('pwa.helpers.window_controls_overlay')),
            ]);
    }

    private function iconsSection(): Section
    {
        return Section::make(__('pwa.sections.icons'))
            ->icon(Heroicon::OutlinedPhoto)
            ->columns(2)
            ->schema([
                SpatieMediaLibraryFileUpload::make('icon_source')
                    ->label(__('pwa.fields.icon_source'))
                    ->helperText(__('pwa.helpers.icon_source'))
                    ->collection(PwaAsset::COLLECTION_ICON)
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(4096)
                    ->preserveFilenames()
                    ->imageResizeMode('contain'),
                SpatieMediaLibraryFileUpload::make('icon_source_maskable')
                    ->label(__('pwa.fields.icon_source_maskable'))
                    ->helperText(__('pwa.helpers.icon_source_maskable'))
                    ->collection(PwaAsset::COLLECTION_ICON_MASKABLE)
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(4096)
                    ->preserveFilenames(),
                TextInput::make('monogram_text')
                    ->label(__('pwa.fields.monogram_text'))
                    ->helperText(__('pwa.helpers.monogram_text'))
                    ->maxLength(2),
                Toggle::make('ios_splash_enabled')
                    ->label(__('pwa.fields.ios_splash_enabled'))
                    ->helperText(__('pwa.helpers.ios_splash_enabled')),
                SpatieMediaLibraryFileUpload::make('screenshots')
                    ->label(__('pwa.fields.screenshots'))
                    ->helperText(__('pwa.helpers.screenshots'))
                    ->collection(PwaAsset::COLLECTION_SCREENSHOTS)
                    ->multiple()
                    ->maxFiles(8)
                    ->reorderable()
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                    ->maxSize(4096)
                    ->preserveFilenames()
                    ->columnSpanFull(),
                View::make('pwa.settings-preview')
                    ->viewData(fn (): array => ['icons' => $this->previewIcons()])
                    ->columnSpanFull(),
            ]);
    }

    private function shortcutsSection(): Section
    {
        return Section::make(__('pwa.sections.shortcuts'))
            ->icon(Heroicon::OutlinedBolt)
            ->schema([
                Select::make('shortcuts')
                    ->label(__('pwa.fields.shortcuts'))
                    ->helperText(__('pwa.helpers.shortcuts'))
                    ->multiple()
                    ->options(ShortcutCatalog::options())
                    ->maxItems((int) config('pwa.shortcuts_max'))
                    ->in(ShortcutCatalog::keys()),
            ]);
    }

    private function storeSection(): Section
    {
        return Section::make(__('pwa.sections.store'))
            ->icon(Heroicon::OutlinedBuildingStorefront)
            ->description(__('pwa.helpers.store'))
            ->disabled(fn (): bool => ! $this->canManageCritical())
            ->columns(2)
            ->schema([
                TextInput::make('twa_package_name')
                    ->label(__('pwa.fields.twa_package_name'))
                    ->helperText(__('pwa.helpers.twa_package_name'))
                    ->regex(self::PACKAGE_NAME)
                    ->maxLength(255),
                TagsInput::make('twa_sha256_fingerprints')
                    ->label(__('pwa.fields.twa_sha256_fingerprints'))
                    ->helperText(__('pwa.helpers.twa_sha256_fingerprints'))
                    ->nestedRecursiveRules(['regex:'.self::SHA256_FINGERPRINT])
                    ->dehydrateStateUsing(fn (?array $state): array => array_map('strtoupper', $state ?? [])),
            ]);
    }

    private function healthSection(): Section
    {
        return Section::make(__('pwa.sections.health'))
            ->icon(Heroicon::OutlinedHeart)
            ->collapsible()
            ->schema([
                View::make('pwa.settings-health')
                    ->viewData(fn (): array => [
                        'details' => app(HealthReport::class)->details(),
                        'checks' => app(HealthReport::class)->checks(),
                    ]),
            ]);
    }

    /**
     * Önizleme ikonları: 192 (any), 192 (maskable, yuvarlak maskeli), Apple dokunma ikonu.
     *
     * @return array<string, array{url: string, size: int, masked: bool}>
     */
    private function previewIcons(): array
    {
        $version = app(BuildFingerprint::class)->iconVersion();
        $url = fn (string $name): string => route('pwa.icon', ['version' => $version, 'name' => $name], false);

        return [
            'icon' => ['url' => $url('icon-192.png'), 'size' => 96, 'masked' => false],
            'maskable' => ['url' => $url('maskable-192.png'), 'size' => 96, 'masked' => true],
            'apple' => ['url' => $url('apple-touch-icon.png'), 'size' => 96, 'masked' => false],
        ];
    }
}
