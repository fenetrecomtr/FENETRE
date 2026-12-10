<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Filament\Resources\Activities\ActivityPresenter;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/** Etkinlik günlüğü listesi: yeniden eskiye, son 7 gün varsayılan, salt okunur. */
class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['causer', 'subject']))
            ->columns([
                TextColumn::make('created_at')->label(__('activity.fields.created_at'))
                    ->dateTime()
                    ->description(fn (Activity $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('log_name')->label(__('activity.fields.log_name'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::logName($state)),
                TextColumn::make('event')->label(__('activity.fields.event'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::event($state)),
                TextColumn::make('description')->label(__('activity.fields.description'))
                    ->formatStateUsing(fn (string $state): string => ActivityPresenter::event($state))
                    // Hücrede çevrilmiş etiket görünür; arama hem ham anahtarda hem çevrilmiş etikette eşleşir.
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(
                        fn (Builder $inner): Builder => $inner
                            ->where('description', 'like', "%{$search}%")
                            ->orWhereIn('description', ActivityPresenter::eventKeysMatching($search))
                    )),
                TextColumn::make('subject_type')->label(__('activity.fields.subject'))
                    ->state(fn (Activity $record): string => ActivityPresenter::subject($record))
                    ->placeholder('—'),
                TextColumn::make('causer.name')->label(__('activity.fields.causer'))
                    ->placeholder(__('activity.system')),
                TextColumn::make('ip')->label(__('activity.fields.ip'))
                    ->state(fn (Activity $record): ?string => $record->getProperty('ip'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('changes_count')->label(__('activity.fields.changes_count'))
                    ->state(fn (Activity $record): int => ActivityPresenter::changedFields($record)->count()),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->filters([
                SelectFilter::make('log_name')
                    ->label(__('activity.fields.log_name'))
                    ->multiple()
                    ->options(fn (): array => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name')->filter()
                        ->mapWithKeys(fn (string $name): array => [$name => ActivityPresenter::logName($name)])->all()),
                SelectFilter::make('event')
                    ->label(__('activity.fields.event'))
                    ->options(fn (): array => Activity::query()->distinct()->orderBy('event')->pluck('event')->filter()
                        ->mapWithKeys(fn (string $name): array => [$name => ActivityPresenter::event($name)])->all()),
                SelectFilter::make('causer_id')
                    ->label(__('activity.fields.causer'))
                    ->options(fn (): array => User::withTrashed()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', $data['value'])
                        : $query),
                SelectFilter::make('subject_type')
                    ->label(__('activity.fields.subject_type'))
                    ->options(fn (): array => Activity::query()->distinct()->whereNotNull('subject_type')->pluck('subject_type')
                        ->mapWithKeys(fn (string $type): array => [$type => ActivityPresenter::subjectType($type)])->all()),
                Filter::make('period')
                    ->label(__('activity.filters.period'))
                    ->schema([
                        DatePicker::make('from')->label(__('activity.filters.from'))->default(now()->subDays(7)),
                        DatePicker::make('until')->label(__('activity.filters.until')),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->where('created_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->where('created_at', '<=', $until.' 23:59:59')))
                    ->indicateUsing(fn (array $data): array => array_filter([
                        ($data['from'] ?? null) ? __('activity.filters.from').': '.$data['from'] : null,
                        ($data['until'] ?? null) ? __('activity.filters.until').': '.$data['until'] : null,
                    ])),
                Filter::make('security_only')
                    ->label(__('activity.filters.security_only'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereIn('log_name', (array) config('security.activity.security_logs'))),
                Filter::make('settings_only')
                    ->label(__('activity.filters.settings_only'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('log_name', 'settings')),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
