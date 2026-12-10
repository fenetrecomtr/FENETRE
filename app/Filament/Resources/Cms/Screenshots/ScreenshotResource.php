<?php

namespace App\Filament\Resources\Cms\Screenshots;

use App\Enums\Cms\ScreenshotArea;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Screenshots\Pages\CreateScreenshot;
use App\Filament\Resources\Cms\Screenshots\Pages\EditScreenshot;
use App\Filament\Resources\Cms\Screenshots\Pages\ListScreenshots;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Screenshot;
use App\Models\Module;
use App\Support\Media\MediaUploader;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Ürün ekran görüntüleri (ERP, CRM, modül): görsel özgün adıyla saklanır; yazı ve alternatif metin beş dilde girilir. */
class ScreenshotResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Screenshot::class;

    protected static string $labelGroup = 'screenshots';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 72;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Screenshot ? $record->key : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            SpatieMediaLibraryFileUpload::make('image')
                ->label(__('cms_panel.screenshots.image'))
                ->collection(Screenshot::MEDIA_COLLECTION)
                ->image()
                ->acceptedFileTypes(MediaUploader::IMAGE_TYPES)
                ->maxSize(MediaUploader::MAX_KILOBYTES)
                ->preserveFilenames()
                ->required()
                ->columnSpanFull(),
            TextInput::make('key')
                ->label(__('cms_panel.fields.key'))
                ->helperText(__('cms_panel.helpers.key'))
                ->required()
                ->maxLength(60)
                ->regex('/^[a-z0-9_]+$/')
                ->unique(table: Screenshot::class, ignoreRecord: true),
            Select::make('area')
                ->label(__('cms_panel.screenshots.area'))
                ->options(collect(ScreenshotArea::cases())->mapWithKeys(fn (ScreenshotArea $area): array => [$area->value => $area->label()])->all())
                ->required()
                ->live()
                ->native(false),
            Select::make('module_id')
                ->label(__('cms_panel.screenshots.module'))
                ->options(fn (): array => Module::query()->get()->mapWithKeys(fn (Module $module): array => [$module->getKey() => (string) $module->name])->all())
                ->visible(fn (Get $get): bool => $get('area') === ScreenshotArea::Module->value)
                ->required(fn (Get $get): bool => $get('area') === ScreenshotArea::Module->value)
                ->searchable()
                ->native(false),
            TextInput::make('sort_order')->label(__('cms_panel.fields.sort_order'))->numeric()->integer()->minValue(0)->maxValue(32000)->default(0),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
            LocaleTabs::make('texts', fn (string $locale): array => [
                TextInput::make("caption.{$locale}")->label(__('cms_panel.screenshots.caption'))->maxLength(200),
                Textarea::make("alt.{$locale}")
                    ->label(__('cms_panel.screenshots.alt'))
                    ->helperText(__('cms_panel.screenshots.alt_hint'))
                    ->rows(2)
                    ->maxLength(200)
                    ->required(),
            ], 'alt.{locale}'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')->label(__('cms_panel.screenshots.image'))->collection(Screenshot::MEDIA_COLLECTION)->height(48),
                TextColumn::make('key')->label(__('cms_panel.fields.key'))->fontFamily('mono')->searchable(),
                TextColumn::make('area')->label(__('cms_panel.screenshots.area'))->badge()->formatStateUsing(fn (ScreenshotArea $state): string => $state->label()),
                TextColumn::make('caption')->label(__('cms_panel.screenshots.caption'))->state(fn (Screenshot $record): string => (string) $record->getTranslation('caption', config('locales.default')))->limit(60),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                SelectFilter::make('area')->label(__('cms_panel.screenshots.area'))->options(collect(ScreenshotArea::cases())->mapWithKeys(fn (ScreenshotArea $area): array => [$area->value => $area->label()])->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScreenshots::route('/'),
            'create' => CreateScreenshot::route('/create'),
            'edit' => EditScreenshot::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
