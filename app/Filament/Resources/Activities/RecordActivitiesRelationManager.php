<?php

namespace App\Filament\Resources\Activities;

use App\Auth\Permission;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

/**
 * Kayıt sayfalarındaki salt okunur "Etkinlikler" sekmesi: kaydın (konu olarak) etkinlik günlüğü geçmişi.
 * Görünürlük `activity_log.view` iznine bağlıdır; satırdan yazma/silme eylemi yoktur, ayrıntı etkinlik günlüğü sayfasındadır.
 * Her kaynak (Müşteri, Plan, Modül, Kullanıcı) bu sınıfı genişleten boş bir alt sınıf bildirir.
 */
abstract class RecordActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activitiesAsSubject';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('activity.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows(Permission::ActivityLogView->value);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('causer'))
            ->columns([
                TextColumn::make('created_at')->label(__('activity.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('log_name')->label(__('activity.fields.log_name'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::logName($state)),
                TextColumn::make('description')->label(__('activity.fields.event'))
                    ->formatStateUsing(fn (string $state): string => ActivityPresenter::event($state)),
                TextColumn::make('causer.name')->label(__('activity.fields.causer'))
                    ->placeholder(__('activity.system')),
                TextColumn::make('changes_count')->label(__('activity.fields.changes_count'))
                    ->state(fn (Activity $record): int => ActivityPresenter::changedFields($record)->count()),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
