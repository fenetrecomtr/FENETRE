<?php

namespace App\Filament\Resources\Cms\NotFound;

use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\NotFound\Pages\ListNotFoundHits;
use App\Filament\Resources\Cms\Redirects\RedirectResource;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\NotFoundHit;
use App\Models\Cms\Redirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Bulunamayan adresler (404): en çok istenenler üstte; tek tıkla yönlendirme oluşturulur ya da kayıt temizlenir. */
class NotFoundHitResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = NotFoundHit::class;

    protected static string $labelGroup = 'not_found';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 85;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof NotFoundHit ? $record->path : '';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label(__('cms_panel.not_found.path'))->searchable()->fontFamily('mono')->limit(80),
                TextColumn::make('locale')->label(__('cms_panel.fields.language'))->formatStateUsing(fn (?string $state): string => $state === null ? '-' : strtoupper($state)),
                TextColumn::make('hits')->label(__('cms_panel.redirects.hits'))->numeric()->sortable(),
                TextColumn::make('last_seen_at')->label(__('cms_panel.not_found.last_seen'))->dateTime()->sortable(),
                TextColumn::make('referrer')->label(__('cms_panel.not_found.referrer'))->limit(50)->placeholder('-')->toggleable(),
            ])
            ->defaultSort('hits', 'desc')
            ->recordActions([
                Action::make('createRedirect')
                    ->label(__('cms_panel.not_found.create_redirect'))
                    ->icon(Heroicon::OutlinedArrowUturnRight)
                    ->visible(fn (): bool => Gate::allows('create', Redirect::class))
                    ->url(fn (NotFoundHit $record): string => RedirectResource::getUrl('create', [
                        'from_path' => $record->path,
                        'locale_scope' => $record->locale ?? '*',
                    ])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNotFoundHits::route('/')];
    }
}
