<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Actions\UserActions;
use App\Filament\Resources\Users\UserPresenter;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Kullanıcı listesi. Toplu eylem yoktur: kimlik işlemleri tek tek yapılır (son Sahip ve rütbe kuralları). */
class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('users.fields.name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('users.fields.email'))->searchable()->copyable(),
                TextColumn::make('role')->label(__('users.fields.role'))
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => UserPresenter::role($state)),
                TextColumn::make('status')->label(__('users.fields.status'))
                    ->state(fn (User $record): string => UserPresenter::status($record))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('users.status.'.$state))
                    ->color(fn (string $state): string => UserPresenter::statusColor($state)),
                IconColumn::make('mfa')->label(__('users.fields.mfa'))
                    ->state(fn (User $record): bool => $record->hasMfaEnabled())
                    ->boolean()
                    ->falseColor(fn (User $record): string => $record->role->isPrivileged() ? 'warning' : 'gray'),
                TextColumn::make('last_login_at')->label(__('users.fields.last_login_at'))->since()->sortable()->placeholder('—'),
                TextColumn::make('last_active_at')->label(__('users.fields.last_active_at'))->since()->sortable()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('role')
                    ->label(__('users.fields.role'))
                    ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])->all()),
                TernaryFilter::make('is_active')->label(__('users.fields.is_active')),
                TernaryFilter::make('mfa')
                    ->label(__('users.fields.mfa'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('app_authentication_secret'),
                        false: fn (Builder $query): Builder => $query->whereNull('app_authentication_secret'),
                    ),
                Filter::make('invited')
                    ->label(__('users.filters.invited'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('invited_at')->whereNull('password_changed_at')),
                Filter::make('locked')
                    ->label(__('users.filters.locked'))
                    ->query(fn (Builder $query): Builder => $query->where('locked_until', '>', now())),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make(UserActions::all()),
            ]);
    }
}
