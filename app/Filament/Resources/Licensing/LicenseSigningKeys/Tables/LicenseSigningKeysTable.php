<?php

namespace App\Filament\Resources\Licensing\LicenseSigningKeys\Tables;

use App\Filament\Actions\Licensing\SigningKeyActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** İmza anahtarı listesi (salt okunur). */
class LicenseSigningKeysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kid')->label(__('license_panel.fields.kid'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('fingerprint')->label(__('license_panel.fields.fingerprint'))->fontFamily(FontFamily::Mono)->limit(16)->copyable()->tooltip(fn ($record): string => $record->fingerprint),
                TextColumn::make('min_client_version')->label(__('license_panel.fields.min_client_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('activated_at')->label(__('license_panel.fields.activated_at'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('licenses_count')->label(__('license_panel.fields.pinned_licenses'))->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make(SigningKeyActions::all()),
            ])
            ->recordAction(ViewAction::class)
            ->toolbarActions([]);
    }
}
