<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Tables;

use App\Enums\Licensing\ReleaseStatus;
use App\Filament\Actions\Licensing\ReleaseActions;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseChannel;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/** Sürüm listesi. Yayın ve geri çekme satır menüsündedir; toplu silme yoktur (paket dosyası servis üzerinden silinir). */
class LicenseReleasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->label(__('license_panel.fields.version'))->fontFamily(FontFamily::Mono)->searchable()->sortable(),
                TextColumn::make('channel')
                    ->label(__('license_panel.fields.channel'))
                    ->badge()
                    ->state(fn (LicenseRelease $record): string => ReleaseAttributes::channel($record)->value)
                    ->formatStateUsing(fn (string $state): string => ReleaseChannel::from($state)->getLabel())
                    ->color(fn (string $state): string => ReleaseChannel::from($state)->getColor()),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('package_size')
                    ->label(__('license_panel.fields.package_size'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Number::fileSize($state))
                    ->sortable(),
                TextColumn::make('sha256')->label(__('license_panel.fields.sha256'))->fontFamily(FontFamily::Mono)->limit(12)->copyable()->tooltip(fn (LicenseRelease $record): ?string => $record->sha256),
                TextColumn::make('min_from_version')->label(__('license_panel.fields.min_from_version'))->fontFamily(FontFamily::Mono)->placeholder('—')->toggleable(),
                TextColumn::make('published_at')->label(__('license_panel.fields.published_at'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('created_at')->label(__('license_panel.fields.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('license_panel.fields.status'))->options(ReleaseStatus::class)->multiple(),
                SelectFilter::make('channel')
                    ->label(__('license_panel.fields.channel'))
                    ->options(ReleaseChannel::class)
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, fn (Builder $q, string $channel): Builder => $q->where('channel', $channel))),
                TrashedFilter::make(),
            ])
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make(ReleaseActions::all()),
            ])
            ->toolbarActions([]);
    }
}
