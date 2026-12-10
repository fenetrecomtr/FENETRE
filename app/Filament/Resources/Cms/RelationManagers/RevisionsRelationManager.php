<?php

namespace App\Filament\Resources\Cms\RelationManagers;

use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\Revision;
use App\Site\Exceptions\PublishingException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Exceptions\StaleContentException;
use App\Site\Publishing\SnapshotRestorer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Sürüm geçmişi: içeriğin her dildeki kayıtlı sürümleri, değişiklik özeti ve geri yükleme. Sürümler salt
 * eklemelidir (düzenlenmez, silinmez); geri yükleme yeni bir sürüm olarak kaydedilir ve yayın durumunu değiştirmez.
 */
class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    /** Sürümler kendi izinlerini taşımaz; görünürlük, içeriği görme yetkisine bağlanır. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cms_panel.revisions.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('author:id,name'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label(__('cms_panel.revisions.number'))->prefix('#')->sortable(),
                TextColumn::make('locale')->label(__('cms_panel.fields.language'))->formatStateUsing(fn (string $state): string => config("locales.supported.{$state}", $state))->badge(),
                TextColumn::make('event')->label(__('cms_panel.revisions.event'))->formatStateUsing(fn (RevisionEvent $state): string => $state->label())->badge(),
                // Katalog profilleri başlığı `headline` alanında tutar; diğer içerikler `title`.
                TextColumn::make('snapshot.fields.title')->label(__('cms_panel.fields.title'))->limit(50)
                    ->state(fn (Revision $record): ?string => $record->snapshot['fields']['title'] ?? $record->snapshot['fields']['headline'] ?? null),
                TextColumn::make('note')->label(__('cms_panel.revisions.note'))->limit(60)->placeholder('-'),
                TextColumn::make('author.name')->label(__('cms_panel.revisions.author'))->placeholder('-'),
                TextColumn::make('created_at')->label(__('cms_panel.revisions.at'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('locale')->label(__('cms_panel.fields.language'))->options(config('locales.supported')),
            ])
            ->recordActions([
                $this->restoreAction(),
            ]);
    }

    private function restoreAction(): Action
    {
        return Action::make('restore')
            ->label(__('cms_panel.revisions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (Revision $record): bool => Gate::allows('restore', $record))
            ->requiresConfirmation()
            ->modalDescription(fn (Revision $record): string => __('cms_panel.revisions.restore_description', ['number' => $record->number]))
            ->action(function (Revision $record): void {
                abort_unless(Gate::allows('restore', $record), 403);

                try {
                    app(SnapshotRestorer::class)->restore($record);
                } catch (PublishingException|StaleContentException|SlugConflictException $exception) {
                    Notification::make()->danger()->title(__('cms_panel.revisions.restore_failed'))->body($exception instanceof PublishingException ? implode("\n", $exception->reasons) : $exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('cms_panel.revisions.restored', ['number' => $record->number]))->send();
                $this->redirect(url()->previous(), navigate: false);
            });
    }
}
