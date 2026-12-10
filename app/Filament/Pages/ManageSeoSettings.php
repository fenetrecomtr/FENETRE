<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Models\SeoTextFile;
use App\Settings\SeoSettings;
use App\Site\Seo\IndexNow\IndexNowKey;
use App\Support\Lang\Locales;
use App\Support\Seo\Data\AiCrawler;
use App\Support\Seo\Enums\CrawlerPurpose;
use App\Support\Seo\Enums\CrawlerRule;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\AiCrawlerRegistry;
use App\Support\Seo\Geo\Sources\ContentSourceRegistry;
use App\Support\Seo\Geo\Validation\SecurityContactRule;
use App\Support\Seo\Geo\Validation\SecurityTxtValidator;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** SEO varsayılanları, yapısal veri, yapay zekâ tarayıcı izinleri, llms özetleri ve security.txt alanları. */
class ManageSeoSettings extends SettingsPage
{
    use GuardsSettingsPage;

    /** Başlık şablonu tanımlanabilen içerik türleri. */
    private const TEMPLATE_TYPES = ['page', 'post', 'plan', 'module', 'category'];

    // \z ve D: sondaki satır sonu kabul edilmez.
    private const HEX_COLOR = '/\A#[0-9a-fA-F]{6}\z/D';

    protected static string $settings = SeoSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 91;

    protected static ?string $slug = 'seo-settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsSeoView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::SettingsSeoManage;
    }

    protected static function criticalPermission(): ?Permission
    {
        return Permission::SettingsSeoManageCritical;
    }

    /** @return list<string> */
    protected static function criticalFields(): array
    {
        return ['noindex_site', 'security_contacts', 'security_expires', 'security_encryption', 'security_acknowledgments', 'security_policy', 'security_hiring', 'security_csaf', 'security_preferred_languages'];
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('seo.settings.title');
    }

    public function getTitle(): string
    {
        return __('seo.settings.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('seo')->persistTabInQueryString()->tabs([
                $this->generalTab(),
                $this->organizationTab(),
                $this->socialTab(),
                $this->crawlersTab(),
                $this->llmsTab(),
                $this->securityTab(),
            ]),
        ]);
    }

    /** Özel tarayıcı belirteçleri ayarda ai_crawlers anahtarları olarak saklanır; formda ayrı alanla yönetilir. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $registry = app(AiCrawlerRegistry::class);
        $custom = $registry->customTokens(app(SeoSettings::class))->all();

        $data['custom_ai_tokens'] = $custom;
        $data['custom_ai_rule'] = $custom !== [] ? ($data['ai_crawlers'][$custom[0]] ?? CrawlerRule::Disallow->value) : CrawlerRule::Disallow->value;
        $data['ai_crawlers'] = array_diff_key($data['ai_crawlers'], array_flip($custom));

        return $data;
    }

    /** IndexNow anahtarı ve anahtar dosyası, kayıttan sonra ayarla uyumlu hale getirilir. */
    protected function afterSave(): void
    {
        app(IndexNowKey::class)->sync();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rule = $data['custom_ai_rule'] ?? CrawlerRule::Disallow->value;

        foreach ($data['custom_ai_tokens'] ?? [] as $token) {
            $data['ai_crawlers'][$token] = $rule;
        }

        unset($data['custom_ai_tokens'], $data['custom_ai_rule']);

        $data['same_as'] = array_values($data['same_as'] ?? []);

        return $this->withoutUnauthorizedCriticalFields($data);
    }

    private function generalTab(): Tab
    {
        return Tab::make(__('seo.settings.tabs.general'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
            Section::make(__('seo.settings.sections.titles'))->columns(2)->schema([
                TextInput::make('title_separator')
                    ->label(__('seo.settings.fields.title_separator'))
                    ->required()
                    ->maxLength(3),
                TextInput::make('theme_color')
                    ->label(__('seo.settings.fields.theme_color'))
                    ->placeholder('#000000')
                    ->regex(self::HEX_COLOR)
                    ->validationMessages(['regex' => __('seo.settings.validation.hex_color')]),
                Fieldset::make(__('seo.settings.fields.title_templates'))->columnSpanFull()->columns(2)->schema(
                    collect(self::TEMPLATE_TYPES)->flatMap(fn (string $type): array => [
                        TextInput::make("title_templates.{$type}.title")
                            ->label(__('seo.settings.types.'.$type).' - '.__('seo.settings.fields.template_title'))
                            ->placeholder('%title% %sep% %site_name%')
                            ->maxLength(255),
                        TextInput::make("title_templates.{$type}.description")
                            ->label(__('seo.settings.types.'.$type).' - '.__('seo.settings.fields.template_description'))
                            ->placeholder('%excerpt%')
                            ->maxLength(500),
                    ])->all()
                ),
            ])->description(__('seo.settings.hints.variables', ['variables' => '%site_name%, %brand_name%, %title%, %excerpt%, %category%, %author%, %date%, %year%, %sep%, %page%'])),
            Section::make(__('seo.settings.sections.defaults'))->columns(1)->schema([
                ...collect(Locales::codes())->map(
                    fn (string $locale): Textarea => Textarea::make("default_description.{$locale}")
                        ->label(__('seo.settings.fields.default_description').' ('.strtoupper($locale).')')
                        ->rows(2)
                        ->maxLength(500)
                )->all(),
                TextInput::make('default_og_image')
                    ->label(__('seo.settings.fields.default_og_image'))
                    ->helperText(__('seo.settings.hints.og_image'))
                    ->maxLength(2048),
                TextInput::make('default_robots')
                    ->label(__('seo.settings.fields.default_robots'))
                    ->required()
                    ->maxLength(255),
                Toggle::make('noindex_site')
                    ->disabled(fn (): bool => ! $this->canManageCritical())
                    ->label(__('seo.settings.fields.noindex_site'))
                    ->helperText(__('seo.settings.hints.noindex_site')),
                Toggle::make('indexnow_enabled')
                    ->label(__('seo.settings.fields.indexnow_enabled'))
                    ->helperText(__('seo.settings.hints.indexnow')),
            ]),
        ]);
    }

    private function organizationTab(): Tab
    {
        return Tab::make(__('seo.settings.tabs.organization'))->icon(Heroicon::OutlinedBuildingOffice2)->schema([
            Section::make(__('seo.settings.sections.organization'))->columns(2)->schema([
                Select::make('organization_type')
                    ->label(__('seo.settings.fields.organization_type'))
                    ->options(array_combine(['Organization', 'LocalBusiness', 'Corporation', 'SoftwareCompany'], ['Organization', 'LocalBusiness', 'Corporation', 'SoftwareCompany']))
                    ->required(),
                TextInput::make('organization_legal_name')->label(__('seo.settings.fields.legal_name'))->maxLength(255),
                TextInput::make('organization_logo')->label(__('seo.settings.fields.logo'))->maxLength(2048),
                DatePicker::make('founding_date')->label(__('seo.settings.fields.founding_date'))->native(false),
                TagsInput::make('same_as')
                    ->label(__('seo.settings.fields.same_as'))
                    ->nestedRecursiveRules(['url:http,https'])
                    ->columnSpanFull(),
            ]),
            Section::make(__('seo.settings.sections.local_business'))->columns(2)->schema([
                TextInput::make('address.street')->label(__('seo.settings.fields.street'))->maxLength(255)->columnSpanFull(),
                TextInput::make('address.postal_code')->label(__('seo.settings.fields.postal_code'))->maxLength(20),
                TextInput::make('address.city')->label(__('seo.settings.fields.city'))->maxLength(120),
                TextInput::make('address.region')->label(__('seo.settings.fields.region'))->maxLength(120),
                TextInput::make('address.country')->label(__('seo.settings.fields.country'))->maxLength(2)->placeholder('TR'),
                TextInput::make('geo.lat')->label(__('seo.settings.fields.latitude'))->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('geo.lng')->label(__('seo.settings.fields.longitude'))->numeric()->minValue(-180)->maxValue(180),
                TextInput::make('price_range')->label(__('seo.settings.fields.price_range'))->maxLength(40),
                TagsInput::make('area_served')->label(__('seo.settings.fields.area_served')),
            ])->description(__('seo.settings.hints.working_hours')),
        ]);
    }

    private function socialTab(): Tab
    {
        return Tab::make(__('seo.settings.tabs.social'))->icon(Heroicon::OutlinedShare)->schema([
            Section::make(__('seo.settings.sections.social'))->columns(2)->schema([
                TextInput::make('twitter_site')->label(__('seo.settings.fields.twitter_site'))->prefix('@')->maxLength(50),
                TextInput::make('twitter_creator')->label(__('seo.settings.fields.twitter_creator'))->prefix('@')->maxLength(50),
                TextInput::make('facebook_app_id')->label(__('seo.settings.fields.facebook_app_id'))->maxLength(50),
            ]),
            Section::make(__('seo.settings.sections.verification'))->columns(2)->schema([
                TextInput::make('google_site_verification')->label('Google')->maxLength(255),
                TextInput::make('bing_site_verification')->label('Bing')->maxLength(255),
                TextInput::make('yandex_verification')->label('Yandex')->maxLength(255),
                TextInput::make('pinterest_verification')->label('Pinterest')->maxLength(255),
            ]),
        ]);
    }

    private function crawlersTab(): Tab
    {
        $registry = app(AiCrawlerRegistry::class);

        $sections = collect(CrawlerPurpose::cases())->map(function (CrawlerPurpose $purpose) use ($registry): Section {
            return Section::make($purpose->label())
                ->description(__('seo.crawlers.purpose_hints.'.$purpose->value))
                ->collapsible()
                ->columns(2)
                ->schema($registry->all()->where('purpose', $purpose)->map(fn (AiCrawler $crawler): ToggleButtons => ToggleButtons::make("ai_crawlers.{$crawler->token}")
                    ->label($crawler->token.' ('.$crawler->owner.')')
                    ->options(collect(CrawlerRule::cases())->mapWithKeys(fn (CrawlerRule $rule): array => [$rule->value => $rule->label()])->all())
                    ->default(CrawlerRule::Inherit->value)
                    ->inline()
                    ->grouped()
                )->values()->all());
        })->all();

        return Tab::make(__('seo.settings.tabs.crawlers'))->icon(Heroicon::OutlinedCpuChip)->schema([
            Section::make(__('seo.crawlers.title'))->description(__('seo.crawlers.description'))->columns(2)->schema([
                ToggleButtons::make('ai_crawler_default')
                    ->label(__('seo.crawlers.default_for_training'))
                    ->options([CrawlerRule::Allow->value => CrawlerRule::Allow->label(), CrawlerRule::Disallow->value => CrawlerRule::Disallow->label()])
                    ->inline()
                    ->grouped()
                    ->required(),
                Actions::make([
                    Action::make('blockTraining')
                        ->label(__('seo.crawlers.block_training'))
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('gray')
                        ->action(fn (Set $set) => $this->setTrainingRule($set, CrawlerRule::Disallow)),
                    Action::make('allowTraining')
                        ->label(__('seo.crawlers.allow_training'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('gray')
                        ->action(fn (Set $set) => $this->setTrainingRule($set, CrawlerRule::Allow)),
                ]),
            ]),
            ...$sections,
            Section::make(__('seo.crawlers.custom_title'))->columns(2)->schema([
                TagsInput::make('custom_ai_tokens')
                    ->label(__('seo.crawlers.custom_tokens'))
                    ->helperText(__('seo.crawlers.custom_hint'))
                    ->nestedRecursiveRules(['regex:/^[A-Za-z0-9._-]{2,60}$/']),
                ToggleButtons::make('custom_ai_rule')
                    ->label(__('seo.crawlers.custom_rule'))
                    ->options([CrawlerRule::Allow->value => CrawlerRule::Allow->label(), CrawlerRule::Disallow->value => CrawlerRule::Disallow->label()])
                    ->inline()
                    ->grouped(),
            ]),
        ]);
    }

    /** Tüm eğitim tarayıcılarının kuralını toplu değiştirir. */
    private function setTrainingRule(Set $set, CrawlerRule $rule): void
    {
        $registry = app(AiCrawlerRegistry::class);

        foreach ($registry->all()->where('purpose', CrawlerPurpose::Training) as $crawler) {
            $set("ai_crawlers.{$crawler->token}", $rule->value);
        }
    }

    private function llmsTab(): Tab
    {
        $sources = app(ContentSourceRegistry::class)->all()->map(fn ($source): string => $source->label(app()->getLocale()));

        return Tab::make(__('seo.settings.tabs.llms'))->icon(Heroicon::OutlinedDocumentText)->schema([
            Section::make(__('seo.settings.sections.llms'))->columns(1)->schema([
                ...collect(Locales::codes())->map(
                    fn (string $locale): Textarea => Textarea::make("llms_summary.{$locale}")
                        ->label(__('seo.settings.fields.llms_summary').' ('.strtoupper($locale).')')
                        ->rows(2)
                        ->maxLength(600)
                )->all(),
                CheckboxList::make('llms_include_sections')
                    ->label(__('seo.settings.fields.llms_sections'))
                    ->options($sources->all())
                    ->columns(3),
                TagsInput::make('robots_extra_sitemaps')
                    ->label(__('seo.settings.fields.extra_sitemaps'))
                    ->nestedRecursiveRules(['url:http,https']),
            ]),
        ]);
    }

    private function securityTab(): Tab
    {
        return Tab::make('security.txt')->icon(Heroicon::OutlinedShieldCheck)->disabled(fn (): bool => ! $this->canManageCritical())->schema([
            Section::make(__('seo.settings.sections.security'))->description(__('seo.settings.hints.security'))->columns(2)->schema([
                TagsInput::make('security_contacts')
                    ->label(__('seo.settings.fields.security_contacts'))
                    ->helperText(__('seo.settings.hints.security_contacts'))
                    ->nestedRecursiveRules([new SecurityContactRule])
                    ->rule(fn (): Closure => $this->securityRule()),
                DatePicker::make('security_expires')
                    ->label(__('seo.settings.fields.security_expires'))
                    ->native(false)
                    ->helperText(__('seo.settings.hints.security_expires')),
                TextInput::make('security_encryption')->label(__('seo.settings.fields.security_encryption'))->url()->maxLength(2048),
                TextInput::make('security_acknowledgments')->label(__('seo.settings.fields.security_acknowledgments'))->url()->maxLength(2048),
                TextInput::make('security_policy')->label(__('seo.settings.fields.security_policy'))->url()->maxLength(2048),
                TextInput::make('security_hiring')->label(__('seo.settings.fields.security_hiring'))->url()->maxLength(2048),
                TextInput::make('security_csaf')->label(__('seo.settings.fields.security_csaf'))->url()->maxLength(2048),
                CheckboxList::make('security_preferred_languages')
                    ->label(__('seo.settings.fields.security_languages'))
                    ->options(config('locales.supported'))
                    ->columns(['default' => 2, 'xl' => 3])
                    ->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * security.txt dosyası etkinse Contact ve Expires (RFC 9116) zorunludur; devre dışıyken serbesttir.
     * Kural Contact alanına bağlıdır ancak Expires değerini de sayfadan okur.
     */
    private function securityRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $enabled = SeoTextFile::query()->where('key', TextFileKey::Security->value)->where('is_enabled', true)->exists();

            if (! $enabled) {
                return;
            }

            $result = (new SecurityTxtValidator)->validate(array_values(array_filter((array) $value, is_string(...))), data_get($this->data, 'security_expires'));

            foreach ($result->errors as $message) {
                $fail($message);
            }
        };
    }
}
