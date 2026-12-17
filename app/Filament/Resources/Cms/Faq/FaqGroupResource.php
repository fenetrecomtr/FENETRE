<?php

namespace App\Filament\Resources\Cms\Faq;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Faq\Pages\CreateFaqGroup;
use App\Filament\Resources\Cms\Faq\Pages\EditFaqGroup;
use App\Filament\Resources\Cms\Faq\Pages\ListFaqGroups;
use App\Filament\Resources\Cms\Faq\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\FaqGroup;
use App\Site\Blocks\Rules\SafeUrl;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Sık sorulan soru grupları: bloklar ve SSS sayfası grubu anahtarıyla seçer; sorular grubun alt kayıtlarıdır. */
class FaqGroupResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = FaqGroup::class;

    protected static string $labelGroup = 'faq';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 60;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof FaqGroup ? (string) $record->getTranslation('name', config('locales.default')) : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->label(__('cms_panel.fields.key'))
                ->helperText(__('cms_panel.helpers.key'))
                ->required()
                ->maxLength(60)
                ->regex('/^[a-z0-9_]+$/')
                ->unique(table: FaqGroup::class, ignoreRecord: true),
            TextInput::make('sort_order')->label(__('cms_panel.fields.sort_order'))->numeric()->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
            LocaleTabs::make('names', fn (string $locale): array => [
                TextInput::make("name.{$locale}")
                    ->label(__('cms_panel.fields.name'))
                    ->maxLength(120)
                    ->required(LocaleTabs::isDefault($locale)),
            ], 'name.{locale}'),
            // Başlığın altında görünen açıklama ve eylem düğmesi; her dilde ayrı girilir, boş dilde gösterilmez.
            LocaleTabs::make('under_heading', fn (string $locale): array => [
                Textarea::make("description.{$locale}")
                    ->label(__('cms_panel.faq.description'))
                    ->helperText(__('cms_panel.faq.description_hint'))
                    ->rows(3)
                    ->maxLength(600),
                TextInput::make("action_label.{$locale}")
                    ->label(__('cms_panel.faq.action_label'))
                    ->maxLength(60),
                TextInput::make("action_url.{$locale}")
                    ->label(__('cms_panel.faq.action_url'))
                    ->helperText(__('cms_panel.faq.action_hint'))
                    ->maxLength(500)
                    ->rule(new SafeUrl),
            ], 'description.{locale}'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('cms_panel.fields.name'))->state(fn (FaqGroup $record): string => self::recordTitle($record))->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $inner) => $inner->where('key', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))),
                TextColumn::make('key')->label(__('cms_panel.fields.key'))->fontFamily('mono'),
                TextColumn::make('items_count')->label(__('cms_panel.faq.questions'))->counts('items'),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [ItemsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqGroups::route('/'),
            'create' => CreateFaqGroup::route('/create'),
            'edit' => EditFaqGroup::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
