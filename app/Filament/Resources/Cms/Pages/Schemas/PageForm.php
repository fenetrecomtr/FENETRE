<?php

namespace App\Filament\Resources\Cms\Pages\Schemas;

use App\Enums\Cms\BlockSet;
use App\Enums\Cms\PageKind;
use App\Filament\Forms\Cms\BlockBuilder;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Filament\Resources\Cms\Pages\Tables\PagesTable;
use App\Models\Cms\Page;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Sayfa formu: solda dil sekmeleri (başlık, adres, özet, bloklar) ve SEO bölümü; sağda sayfa ayarları ile
 * dil başına yayın durumu. Dil içeriği `translations.{dil}.*` anahtarlarında tutulur (bkz. `SavesLocaleRows`).
 */
class PageForm
{
    /** Elle oluşturulabilen türler; sistem sayfaları tohumlanır. */
    private const CREATABLE_KINDS = [PageKind::Standard, PageKind::Feature];

    /** @param  bool  $services  Hizmetler ekranı: tür sabit `service`, üst sayfa yalnız hizmet sayfalarından seçilir. */
    public static function configure(Schema $schema, bool $services = false): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make([
                    LocaleTabs::make('content', fn (string $locale): array => self::localeFields($locale), 'translations.{locale}.title'),
                    SeoSection::make(),
                ])->columnSpan(['lg' => 2]),
                Group::make([self::settingsSection($services), self::statusSection()])->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /** @return list<mixed> */
    private static function localeFields(string $locale): array
    {
        $prefix = "translations.{$locale}.";
        $default = LocaleTabs::isDefault($locale);

        return [
            Hidden::make($prefix.'lock_version'),
            SlugInput::deriveFrom(
                TextInput::make($prefix.'title')
                    ->label(__('cms_panel.fields.title'))
                    ->maxLength(180)
                    ->required(fn (Get $get): bool => $default || filled($get($prefix.'lock_version'))),
                $prefix.'slug',
                $locale,
            ),
            SlugInput::make($prefix.'slug', $prefix.'title', $locale),
            Textarea::make($prefix.'summary')
                ->label(__('cms_panel.fields.summary'))
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
            // Editör, yayın kapısının doğruladığı kümeyi sunar: sayfa türüne göre (fiyat, hukuki, karşılaştırma ...) değişir.
            BlockBuilder::for($prefix.'blocks', fn (?Model $record): BlockSet => $record instanceof Page ? $record->blockSet() : BlockSet::Page)
                ->label(__('cms_panel.fields.blocks')),
        ];
    }

    private static function settingsSection(bool $services): Section
    {
        return Section::make(__('cms_panel.pages.settings'))
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->schema([
                $services
                    // Tür istemciden alınmaz: hizmet ekranında her zaman sunucuda `service` olarak yazılır.
                    ? Hidden::make('kind')->default(PageKind::Service->value)->dehydrateStateUsing(fn (): string => PageKind::Service->value)
                    : Select::make('kind')
                        ->label(__('cms_panel.fields.kind'))
                        ->options(fn (?Page $record): array => $record?->is_system
                            ? [$record->kind->value => $record->kind->label()]
                            : collect(self::CREATABLE_KINDS)->mapWithKeys(fn (PageKind $kind): array => [$kind->value => $kind->label()])->all())
                        ->default(PageKind::Standard->value)
                        ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)
                        ->required()
                        ->native(false),
                Select::make('parent_id')
                    ->label(__('cms_panel.fields.parent'))
                    ->helperText(__('cms_panel.helpers.parent', ['max' => config('site.max_page_depth')]))
                    ->options(fn (?Page $record): array => PagesTable::parentOptions($record, $services))
                    ->searchable()
                    ->native(false)
                    ->disabled(fn (?Page $record): bool => (bool) $record?->is_system),
                TextInput::make('sort_order')
                    ->label(__('cms_panel.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(32000)
                    ->default(0),
                Toggle::make('noindex_default')
                    ->label(__('cms_panel.pages.noindex_default'))
                    ->helperText(__('cms_panel.helpers.noindex_default')),
            ]);
    }

    private static function statusSection(): Section
    {
        return Section::make(__('cms_panel.pages.publication'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->visible(fn (?Page $record): bool => $record !== null)
            ->schema([
                View::make('filament.cms.status-panel')
                    ->viewData(fn (?Page $record): array => ['record' => $record]),
            ]);
    }
}
