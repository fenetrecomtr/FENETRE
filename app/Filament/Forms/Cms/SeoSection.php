<?php

namespace App\Filament\Forms\Cms;

use App\Support\Seo\JsonLd\JsonLdValidator;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

/**
 * Her içerik formunda yer alan SEO bölümü: dil başına arama sonucu, robots, sosyal kartlar, site haritası ve
 * yapısal veri alanları (`seo_meta`). Durum `seo.{dil}.{alan}` anahtarlarında tutulur; okuma/yazma `SeoState` ile yapılır.
 */
final class SeoSection
{
    private const OG_TYPES = ['website', 'article', 'product'];

    private const TWITTER_CARDS = ['summary', 'summary_large_image'];

    private const CHANGE_FREQUENCIES = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

    private const SCHEMA_TYPES = ['WebPage', 'Article', 'BlogPosting', 'Product', 'SoftwareApplication', 'FAQPage', 'ContactPage', 'AboutPage', 'CollectionPage'];

    private const ROBOTS_EXTRA = ['noarchive', 'nosnippet', 'noimageindex', 'notranslate'];

    /**
     * @param  string  $titlePath  Önizlemede yedek başlık olarak kullanılan içerik alanının yolu; `{locale}` dil kodudur.
     */
    public static function make(string $titlePath = 'translations.{locale}.title'): Section
    {
        return Section::make(__('cms_panel.seo.section'))
            ->description(__('cms_panel.seo.description'))
            ->icon(Heroicon::OutlinedMagnifyingGlassCircle)
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->schema([
                LocaleTabs::make('seo', fn (string $locale): array => self::localeFields($locale, str_replace('{locale}', $locale, $titlePath)), 'seo.{locale}.title'),
            ]);
    }

    /** @return list<mixed> */
    private static function localeFields(string $locale, string $titlePath): array
    {
        $prefix = "seo.{$locale}.";

        return [
            View::make('filament.cms.serp-preview')->viewData(['locale' => $locale, 'titlePath' => $titlePath])->columnSpanFull(),
            Section::make(__('cms_panel.seo.search_result'))->columns(2)->compact()->schema([
                TextInput::make($prefix.'title')->label(__('cms_panel.seo.title'))->maxLength(255)->helperText(__('cms_panel.seo.title_hint')),
                TextInput::make($prefix.'focus_keyword')->label(__('cms_panel.seo.focus_keyword'))->maxLength(120),
                Textarea::make($prefix.'description')->label(__('cms_panel.seo.meta_description'))->rows(3)->maxLength(500)->helperText(__('cms_panel.seo.description_hint'))->columnSpanFull(),
                TagsInput::make($prefix.'secondary_keywords')->label(__('cms_panel.seo.secondary_keywords')),
                TextInput::make($prefix.'canonical_url')->label(__('cms_panel.seo.canonical_url'))->url()->maxLength(2048)->helperText(__('cms_panel.seo.canonical_hint')),
                TextInput::make($prefix.'breadcrumb_title')->label(__('cms_panel.seo.breadcrumb_title'))->maxLength(120),
            ]),
            Section::make(__('cms_panel.seo.robots'))->columns(2)->compact()->collapsed()->schema([
                Toggle::make($prefix.'robots_index')->label(__('cms_panel.seo.robots_index')),
                Toggle::make($prefix.'robots_follow')->label(__('cms_panel.seo.robots_follow')),
                CheckboxList::make($prefix.'robots_extra')->label(__('cms_panel.seo.robots_extra'))->options(self::labelled(self::ROBOTS_EXTRA, 'robots_extra'))->columns(2)->columnSpanFull(),
            ]),
            Section::make(__('cms_panel.seo.social'))->columns(2)->compact()->collapsed()->schema([
                TextInput::make($prefix.'og_title')->label(__('cms_panel.seo.og_title'))->maxLength(255),
                Select::make($prefix.'og_type')->label(__('cms_panel.seo.og_type'))->options(self::labelled(self::OG_TYPES, 'og_type'))->native(false),
                Textarea::make($prefix.'og_description')->label(__('cms_panel.seo.og_description'))->rows(2)->maxLength(255)->columnSpanFull(),
                MediaPicker::make($prefix.'og_image_media_id')->label(__('cms_panel.seo.og_image'))->helperText(__('cms_panel.seo.og_image_hint')),
                TextInput::make($prefix.'og_image_alt')->label(__('cms_panel.seo.og_image_alt'))->maxLength(255),
                Select::make($prefix.'twitter_card')->label(__('cms_panel.seo.twitter_card'))->options(self::labelled(self::TWITTER_CARDS, 'twitter_card'))->native(false),
                TextInput::make($prefix.'twitter_title')->label(__('cms_panel.seo.twitter_title'))->maxLength(255),
                Textarea::make($prefix.'twitter_description')->label(__('cms_panel.seo.twitter_description'))->rows(2)->maxLength(255)->columnSpanFull(),
            ]),
            Section::make(__('cms_panel.seo.sitemap_schema'))->columns(2)->compact()->collapsed()->schema([
                Toggle::make($prefix.'sitemap_include')->label(__('cms_panel.seo.sitemap_include')),
                Toggle::make($prefix.'hreflang_exclude')->label(__('cms_panel.seo.hreflang_exclude'))->helperText(__('cms_panel.seo.hreflang_hint')),
                Select::make($prefix.'sitemap_priority')->label(__('cms_panel.seo.sitemap_priority'))->options(self::priorities())->native(false),
                Select::make($prefix.'sitemap_changefreq')->label(__('cms_panel.seo.sitemap_changefreq'))->options(self::labelled(self::CHANGE_FREQUENCIES, 'changefreq'))->native(false),
                Select::make($prefix.'schema_type')->label(__('cms_panel.seo.schema_type'))->options(array_combine(self::SCHEMA_TYPES, self::SCHEMA_TYPES))->native(false),
                Textarea::make($prefix.'schema_custom_jsonld')
                    ->label(__('cms_panel.seo.custom_jsonld'))
                    ->helperText(__('cms_panel.seo.custom_jsonld_hint'))
                    ->rows(6)
                    ->maxLength(20000)
                    ->rule(fn (): Closure => self::validJsonLd())
                    ->columnSpanFull(),
            ]),
        ];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function labelled(array $values, string $group): array
    {
        return collect($values)->mapWithKeys(fn (string $value): array => [$value => __("cms_panel.seo_options.{$group}.{$value}")])->all();
    }

    /** @return array<int|string, string> Değer anahtarı da kendisidir (`0.0`..`1.0`). */
    private static function priorities(): array
    {
        $options = [];

        for ($step = 0; $step <= 10; $step++) {
            $value = number_format($step / 10, 1, '.', '');
            $options[$value] = $value;
        }

        return $options;
    }

    /** @return Closure(string, mixed, Closure): void */
    private static function validJsonLd(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! filled($value)) {
                return;
            }

            $error = app(JsonLdValidator::class)->validateCustom((string) $value);

            if ($error !== null) {
                $fail($error);
            }
        };
    }
}
