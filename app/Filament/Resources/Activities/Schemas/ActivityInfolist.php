<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Resources\Activities\ActivityPresenter;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Spatie\Activitylog\Models\Activity;

/** Etkinlik kaydı detayı: meta bilgiler ve "Önce / Sonra" değişiklik tablosu. */
class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('activity.sections.meta'))->columns(3)->schema([
                TextEntry::make('created_at')->label(__('activity.fields.created_at'))->dateTime(),
                TextEntry::make('log_name')->label(__('activity.fields.log_name'))->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::logName($state)),
                TextEntry::make('description')->label(__('activity.fields.description'))
                    ->formatStateUsing(fn (string $state): string => ActivityPresenter::event($state)),
                TextEntry::make('subject_type')->label(__('activity.fields.subject'))
                    ->state(fn (Activity $record): string => ActivityPresenter::subject($record))
                    ->placeholder('—'),
                TextEntry::make('causer.name')->label(__('activity.fields.causer'))->placeholder(__('activity.system')),
                TextEntry::make('ip')->label(__('activity.fields.ip'))
                    ->state(fn (Activity $record): ?string => $record->getProperty('ip'))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
            ]),
            Section::make(__('activity.sections.changes'))->schema([
                ViewEntry::make('changes')
                    ->hiddenLabel()
                    ->view('filament.activity.changes')
                    ->state(fn (Activity $record): array => ActivityPresenter::diff($record)),
            ]),
        ]);
    }
}
