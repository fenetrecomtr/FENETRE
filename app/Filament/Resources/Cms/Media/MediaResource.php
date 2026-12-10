<?php

namespace App\Filament\Resources\Cms\Media;

use App\Auth\Permission;
use App\Filament\Forms\Cms\MediaPicker;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Media\Pages\ListMedia;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Support\Media\MediaFolders;
use App\Support\Media\MediaUploader;
use App\Support\Media\MediaUsage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Site medya kütüphanesi: özgün dosya adıyla saklanan görseller, koleksiyon (klasör) bazlı düzen, beş dilde zorunlu
 * alternatif metin ve kullanım sayısı. Kullanımdaki dosya silinemez.
 */
class MediaResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Media::class;

    protected static string $labelGroup = 'media';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 77;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Media ? $record->file_name : '';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('collection_name', MediaUploader::COLLECTIONS);
    }

    public static function table(Table $table): Table
    {
        // Liste isteği başına tek nesne: kullanım taraması bir kez yapılır, satırlar aynı sonucu paylaşır.
        $usage = new MediaUsage;

        return $table
            ->columns([
                ImageColumn::make('preview')->label(__('cms_panel.media.preview'))->state(fn (Media $record): ?string => str_starts_with((string) $record->mime_type, 'image/') ? $record->getUrl() : null)->height(44),
                TextColumn::make('file_name')->label(__('cms_panel.media.file'))->searchable()->sortable(),
                TextColumn::make('collection_name')->label(__('cms_panel.media.collection'))->badge()->formatStateUsing(fn (string $state): string => __('cms_panel.media.collections.'.$state)),
                TextColumn::make('size')->label(__('cms_panel.media.size'))->formatStateUsing(fn (int $state): string => Number::fileSize($state))->sortable(),
                TextColumn::make('dimensions')->label(__('cms_panel.media.dimensions'))->state(fn (Media $record): ?string => $record->getCustomProperty('width') ? $record->getCustomProperty('width').' x '.$record->getCustomProperty('height') : null)->placeholder('-'),
                TextColumn::make('usage')->label(__('cms_panel.media.usage'))->state(fn (Media $record): int => $usage->countFromSnapshot($record))->badge()->color(fn (int $state): string => $state > 0 ? 'success' : 'gray'),
                TextColumn::make('created_at')->label(__('cms_panel.fields.created_at'))->dateTime()->sortable()->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('collection_name')->label(__('cms_panel.media.collection'))->options(MediaPicker::collectionOptions()),
                Filter::make('unused')
                    ->label(__('cms_panel.media.unused_only'))
                    ->query(fn (Builder $query): Builder => $query->whereIn('id', $usage->unusedIds())),
            ])
            ->recordActions([
                self::editAltAction(),
                Action::make('open')
                    ->label(__('cms_panel.media.open'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Media $record): string => $record->getUrl(), shouldOpenInNewTab: true),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Media $record): void {
                        if (app(MediaUsage::class)->isUsed($record)) {
                            Notification::make()->danger()->title(__('cms_panel.media.in_use'))->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    private static function editAltAction(): Action
    {
        return Action::make('editAlt')
            ->label(__('cms_panel.media.edit_alt'))
            ->icon(Heroicon::OutlinedLanguage)
            ->visible(fn (Media $record): bool => $record->collection_name !== MediaFolders::DOCUMENT_COLLECTION && Gate::allows(Permission::CmsMediaManage->value))
            ->fillForm(fn (Media $record): array => ['alt' => (array) $record->getCustomProperty('alt')])
            ->schema(MediaPicker::altFields())
            ->action(function (array $data, Media $record): void {
                abort_unless(Gate::allows('update', $record), 403);

                try {
                    app(MediaUploader::class)->updateAlt($record, (array) $data['alt']);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('cms_panel.media.alt_saved'))->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListMedia::route('/')];
    }
}
