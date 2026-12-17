<?php

namespace App\Filament\Pages\Cms;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Enums\Currency;
use App\Filament\Forms\Cms\BlockFieldComponents;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Site\Blocks\BlockField;
use App\Site\Blocks\Rules\SafeUrl;
use App\Site\Exceptions\InvalidSlugException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Routing\SiteRouteRegistrar;
use App\Site\Settings\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Genel site ayarları: sunum (para birimi, duyuru, çağrı düğmesi, alt bilgi, sosyal bağlantılar), blog, formlar ve
 * güvenlik, çerez/rıza, yasal kimlik, önbellek ve hız, arama. Marka adı, telefon, e-posta ve adres tek kaynaktan
 * (Genel Ayarlar) gelir; burada yalnızca özet gösterilir. Kritik alanlar (CAPTCHA, form alıcıları) ayrı izin ve
 * parola doğrulaması ister.
 */
class ManageSiteSettings extends SettingsPage
{
    use GuardsSettingsPage;

    /** Sosyal bağlantı ağları (anahtar `social_links` ayarının anahtarıdır). */
    private const SOCIAL_NETWORKS = ['linkedin', 'x', 'facebook', 'instagram', 'youtube', 'github'];

    private const LEGAL_FIELDS = ['company_name', 'representative', 'registry_number', 'mersis_number', 'tax_number', 'tax_office', 'kep_address', 'trade_registry_court'];

    protected static string $settings = SiteSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 100;

    protected static ?string $slug = 'cms/site-settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsSiteView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::SettingsSiteManage;
    }

    protected static function criticalPermission(): ?Permission
    {
        return Permission::SettingsSiteManageCritical;
    }

    /** @return list<string> */
    protected static function criticalFields(): array
    {
        return ['forms_captcha_enabled', 'contact_recipients'];
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('cms_panel.site_settings.title');
    }

    public function getTitle(): string
    {
        return __('cms_panel.site_settings.title');
    }

    /**
     * Adresleri yeniden oluştur: yol dizinini (`site_routes`) yayımlı içerikten güncel adres kuralıyla yeniden kurar.
     * Adres kuralı değişen bir sürüm yüklendiğinde (sunucuda komut satırı yokken) tek tıkla uygulanır; değişen eski adresler
     * tarihçeye geçer ve 301 ile yeni adrese yönlenir. Çakışma olursa hiçbir yol değişmez (tek işlem) ve neden bildirilir.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('rebuildRoutes')
                ->label(__('site_routes.actions.rebuild'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->authorize(Permission::SettingsSiteManage)
                ->requiresConfirmation()
                ->modalHeading(__('site_routes.actions.rebuild_heading'))
                ->modalDescription(__('site_routes.actions.rebuild_description'))
                ->action(function (SiteRouteRegistrar $routes): void {
                    abort_unless($this->canEdit(), 403);

                    try {
                        $count = $routes->rebuild();
                    } catch (SlugConflictException|InvalidSlugException $exception) {
                        Notification::make()->danger()->title(__('site_routes.actions.rebuild_failed', ['message' => $exception->getMessage()]))->send();

                        return;
                    }

                    Notification::make()->success()->title(trans_choice('site_routes.commands.routes_rebuilt', $count))->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('site-settings')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make(__('cms_panel.site_settings.tabs.general'))->icon(Heroicon::OutlinedGlobeAlt)->schema($this->generalTab()),
                Tab::make(__('cms_panel.site_settings.tabs.blog'))->icon(Heroicon::OutlinedNewspaper)->schema($this->blogTab()),
                Tab::make(__('cms_panel.site_settings.tabs.forms'))->icon(Heroicon::OutlinedShieldCheck)->schema($this->formsTab()),
                Tab::make(__('cms_panel.site_settings.tabs.consent'))->icon(Heroicon::OutlinedLockClosed)->schema($this->consentTab()),
                Tab::make(__('cms_panel.site_settings.tabs.legal'))->icon(Heroicon::OutlinedBuildingOffice)->schema($this->legalTab()),
                Tab::make(__('cms_panel.site_settings.tabs.performance'))->icon(Heroicon::OutlinedBolt)->schema($this->performanceTab()),
                Tab::make(__('cms_panel.site_settings.tabs.search'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema($this->searchTab()),
            ]),
        ]);
    }

    /**
     * Ağ => adres eşlemesini düzenlenebilir satırlara çevirir.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $links = [];

        foreach ((array) ($data['social_links'] ?? []) as $network => $value) {
            $link = is_array($value) ? $value : ['url' => $value];
            $links[] = ['network' => (string) $network, 'url' => (string) ($link['url'] ?? ''), 'icon' => $link['icon'] ?? null];
        }

        $groups = [];

        foreach ((array) ($data['search_synonyms'] ?? []) as $locale => $sets) {
            $groups[$locale] = array_map(fn (array $terms): array => ['terms' => $terms], (array) $sets);
        }

        $data['social_links'] = $links;
        $data['search_synonyms'] = $groups;

        return $data;
    }

    /**
     * Satırları ayar biçimine geri çevirir ve kritik izni olmayan kullanıcının kritik alanlarını atar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $links = [];

        foreach ((array) ($data['social_links'] ?? []) as $row) {
            if (filled($row['network'] ?? null) && filled($row['url'] ?? null)) {
                $url = trim((string) $row['url']);
                // İkonsuz bağlantı yalnız adres olarak saklanır.
                $links[(string) $row['network']] = filled($row['icon'] ?? null) ? ['url' => $url, 'icon' => (string) $row['icon']] : $url;
            }
        }

        $synonyms = [];

        foreach ((array) ($data['search_synonyms'] ?? []) as $locale => $rows) {
            $sets = [];

            foreach ((array) $rows as $row) {
                $terms = array_values(array_filter((array) ($row['terms'] ?? []), 'filled'));

                if (count($terms) >= 2) {
                    $sets[] = $terms;
                }
            }

            $synonyms[$locale] = $sets;
        }

        $data['social_links'] = $links;
        $data['search_synonyms'] = $synonyms;

        return $this->withoutUnauthorizedCriticalFields($data);
    }

    /** Başka bir ayar sayfasına bağlantı üretir; yetki yoksa adres `#` olur. Metin ve adres kaçışlanır, işaretleme çeviri dosyasında tutulmaz. */
    private function settingsLink(Permission $permission, string $url, string $labelKey): string
    {
        return trim(Blade::render('<x-filament::link :href="$href">{{ $label }}</x-filament::link>', [
            'href' => Gate::allows($permission->value) ? $url : '#',
            'label' => __($labelKey),
        ]));
    }

    /** @return list<mixed> */
    private function generalTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.brand'))
                ->description(__('cms_panel.site_settings.brand_description'))
                ->icon(Heroicon::OutlinedTag)
                ->schema([
                    Text::make(new HtmlString(__('cms_panel.site_settings.brand_links', [
                        'general' => $this->settingsLink(Permission::SettingsGeneralView, ManageGeneralSettings::getUrl(), 'cms_panel.site_settings.brand_link_general'),
                        'seo' => $this->settingsLink(Permission::SettingsSeoView, ManageSeoSettings::getUrl(), 'cms_panel.site_settings.brand_link_seo'),
                    ]))),
                    Repeater::make('social_links')
                        ->label(__('cms_panel.site_settings.social'))
                        ->columns(2)
                        ->schema([
                            Select::make('network')
                                ->label(__('cms_panel.site_settings.network'))
                                ->options(collect(self::SOCIAL_NETWORKS)->mapWithKeys(fn (string $network): array => [$network => __('cms_panel.site_settings.networks.'.$network)])->all())
                                ->required()
                                ->distinct()
                                ->native(false),
                            TextInput::make('url')->label(__('cms_panel.site_settings.url'))->url()->required()->maxLength(2048),
                            BlockFieldComponents::component(BlockField::icon('icon')),
                        ])
                        ->addActionLabel(__('cms_panel.site_settings.add_network'))
                        ->maxItems(count(self::SOCIAL_NETWORKS)),
                ]),
            Section::make(__('cms_panel.site_settings.pricing'))
                ->icon(Heroicon::OutlinedCurrencyDollar)
                ->schema([
                    LocaleTabs::make('pricing', fn (string $locale): array => [
                        Select::make("currency_by_locale.{$locale}")
                            ->label(__('cms_panel.site_settings.default_currency'))
                            ->options(collect(Currency::cases())->mapWithKeys(fn (Currency $currency): array => [$currency->value => $currency->value])->all())
                            ->required()
                            ->native(false),
                        Textarea::make("price_note.{$locale}")->label(__('cms_panel.site_settings.price_note'))->rows(2)->maxLength(300),
                    ]),
                    Toggle::make('show_currency_switcher')->label(__('cms_panel.site_settings.show_currency_switcher')),
                    Toggle::make('show_period_switcher')->label(__('cms_panel.site_settings.show_period_switcher')),
                ]),
            Section::make(__('cms_panel.site_settings.announcement'))
                ->icon(Heroicon::OutlinedMegaphone)
                ->columns(2)
                ->collapsed()
                ->schema([
                    Toggle::make('announcement.enabled')->label(__('cms_panel.site_settings.announcement_enabled'))->live(),
                    Toggle::make('announcement.dismissible')->label(__('cms_panel.site_settings.announcement_dismissible')),
                    TextInput::make('announcement.url')->label(__('cms_panel.site_settings.announcement_url'))->maxLength(2048)->rules([new SafeUrl]),
                    DateTimePicker::make('announcement.starts_at')->label(__('cms_panel.site_settings.starts_at'))->seconds(false)->native(false),
                    DateTimePicker::make('announcement.ends_at')->label(__('cms_panel.site_settings.ends_at'))->seconds(false)->native(false)->after('announcement.starts_at'),
                    LocaleTabs::make('announcement-text', fn (string $locale): array => [
                        TextInput::make("announcement.text.{$locale}")->label(__('cms_panel.site_settings.announcement_text'))->maxLength(200),
                    ]),
                ]),
            Section::make(__('cms_panel.site_settings.chrome'))
                ->icon(Heroicon::OutlinedRectangleGroup)
                ->collapsed()
                ->schema([
                    TextInput::make('header_cta.target')->label(__('cms_panel.site_settings.cta_target'))->helperText(__('cms_panel.site_settings.cta_target_hint'))->maxLength(2048)->rules([new SafeUrl]),
                    TextInput::make('customer_area_url')->label(__('cms_panel.site_settings.customer_area_url'))->helperText(__('cms_panel.site_settings.customer_area_hint'))->url()->maxLength(2048),
                    LocaleTabs::make('chrome', fn (string $locale): array => [
                        TextInput::make("header_cta.label.{$locale}")->label(__('cms_panel.site_settings.cta_label'))->maxLength(60),
                        Textarea::make("footer_text.{$locale}")->label(__('cms_panel.site_settings.footer_text'))->rows(2)->maxLength(500),
                        TextInput::make("copyright_text.{$locale}")->label(__('cms_panel.site_settings.copyright_text'))->helperText(__('cms_panel.site_settings.copyright_hint'))->maxLength(200),
                    ]),
                ]),
        ];
    }

    /** @return list<mixed> */
    private function blogTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.blog'))->columns(2)->schema([
                TextInput::make('posts_per_page')->label(__('cms_panel.site_settings.posts_per_page'))->numeric()->integer()->minValue(1)->maxValue(100)->required(),
                TextInput::make('tag_min_posts_for_index')->label(__('cms_panel.site_settings.tag_min_posts'))->helperText(__('cms_panel.site_settings.tag_min_posts_hint'))->numeric()->integer()->minValue(0)->maxValue(100)->required(),
                Toggle::make('feed_full_content')->label(__('cms_panel.site_settings.feed_full_content')),
            ]),
        ];
    }

    /** @return list<mixed> */
    private function formsTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.forms'))->columns(2)->schema([
                Toggle::make('forms_captcha_enabled')
                    ->label(__('cms_panel.site_settings.captcha'))
                    ->helperText(__('cms_panel.site_settings.captcha_hint'))
                    ->disabled(fn (): bool => ! $this->canManageCritical()),
                TagsInput::make('contact_recipients')
                    ->label(__('cms_panel.site_settings.recipients'))
                    ->helperText(__('cms_panel.site_settings.recipients_hint'))
                    ->nestedRecursiveRules(['email', 'max:255'])
                    ->disabled(fn (): bool => ! $this->canManageCritical()),
                TextInput::make('forms_retention_days')->label(__('cms_panel.site_settings.retention_days'))->helperText(__('cms_panel.site_settings.retention_hint'))->numeric()->integer()->minValue(30)->maxValue(3650)->required(),
                TextInput::make('forms_rate_limit')->label(__('cms_panel.site_settings.rate_limit'))->helperText(__('cms_panel.site_settings.rate_limit_hint'))->numeric()->integer()->minValue(1)->maxValue(120)->required(),
            ]),
        ];
    }

    /** @return list<mixed> */
    private function consentTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.consent'))->schema([
                Select::make('consent_mode')
                    ->label(__('cms_panel.site_settings.consent_mode'))
                    ->helperText(__('cms_panel.site_settings.consent_hint'))
                    ->options([
                        'off' => __('cms_panel.site_settings.consent_off'),
                        'banner' => __('cms_panel.site_settings.consent_banner'),
                    ])
                    ->required()
                    ->native(false),
            ]),
        ];
    }

    /** @return list<mixed> */
    private function legalTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.legal'))
                ->description(__('cms_panel.site_settings.legal_description'))
                ->columns(2)
                ->schema(array_map(
                    fn (string $field): TextInput => TextInput::make("legal_entity.{$field}")
                        ->label(__('cms_panel.site_settings.legal.'.$field))
                        ->maxLength(255),
                    self::LEGAL_FIELDS,
                )),
        ];
    }

    /** @return list<mixed> */
    private function performanceTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.performance'))->columns(2)->schema([
                TextInput::make('cache_max_age')->label(__('cms_panel.site_settings.cache_max_age'))->helperText(__('cms_panel.site_settings.seconds'))->numeric()->integer()->minValue(0)->maxValue(86400)->required(),
                TextInput::make('cache_swr')->label(__('cms_panel.site_settings.cache_swr'))->helperText(__('cms_panel.site_settings.seconds'))->numeric()->integer()->minValue(0)->maxValue(2592000)->required(),
                Select::make('speculation_rules')
                    ->label(__('cms_panel.site_settings.speculation_rules'))
                    ->helperText(__('cms_panel.site_settings.speculation_hint'))
                    ->options(['off' => __('cms_panel.site_settings.consent_off'), 'moderate' => __('cms_panel.site_settings.speculation_moderate'), 'instant' => __('cms_panel.site_settings.speculation_instant')])
                    ->required()
                    ->native(false),
                TextInput::make('image_quality')->label(__('cms_panel.site_settings.image_quality'))->numeric()->integer()->minValue(40)->maxValue(100)->required(),
                Toggle::make('avif_enabled')->label(__('cms_panel.site_settings.avif_enabled')),
            ]),
        ];
    }

    /** @return list<mixed> */
    private function searchTab(): array
    {
        return [
            Section::make(__('cms_panel.site_settings.tabs.search'))
                ->description(__('cms_panel.site_settings.search_description'))
                ->schema([
                    LocaleTabs::make('search', fn (string $locale): array => [
                        Repeater::make("search_synonyms.{$locale}")
                            ->label(__('cms_panel.site_settings.synonyms'))
                            ->schema([
                                TagsInput::make('terms')->label(__('cms_panel.site_settings.synonym_terms'))->helperText(__('cms_panel.site_settings.synonym_hint'))->required(),
                            ])
                            ->addActionLabel(__('cms_panel.site_settings.add_synonym_group'))
                            ->collapsible(),
                        TagsInput::make("search_stopwords.{$locale}")->label(__('cms_panel.site_settings.stopwords')),
                    ]),
                ]),
        ];
    }
}
