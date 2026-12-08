<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserPresenter;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Kullanıcı detayı (salt okunur): kimlik, erişim ve güvenlik durumu. */
class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('users.sections.identity'))->columns(3)->schema([
                TextEntry::make('name')->label(__('users.fields.name')),
                TextEntry::make('email')->label(__('users.fields.email'))->copyable(),
                TextEntry::make('locale')->label(__('users.fields.locale'))
                    ->formatStateUsing(fn (string $state): string => config('locales.supported')[$state] ?? $state),
                TextEntry::make('public_id')->label(__('users.fields.public_id'))->fontFamily(FontFamily::Mono)->copyable(),
            ]),
            Section::make(__('users.sections.access'))->columns(3)->schema([
                TextEntry::make('role')->label(__('users.fields.role'))
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => UserPresenter::role($state)),
                TextEntry::make('status')->label(__('users.fields.status'))
                    ->state(fn (User $record): string => UserPresenter::status($record))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('users.status.'.$state))
                    ->color(fn (string $state): string => UserPresenter::statusColor($state)),
                IconEntry::make('mfa')->label(__('users.fields.mfa'))->boolean()->state(fn (User $record): bool => $record->hasMfaEnabled()),
                TextEntry::make('invited_at')->label(__('users.fields.invited_at'))->dateTime()->placeholder('—'),
                TextEntry::make('inviter.name')->label(__('users.fields.invited_by'))->placeholder('—'),
                TextEntry::make('password_changed_at')->label(__('users.fields.password_changed_at'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('users.sections.activity'))->columns(3)->schema([
                TextEntry::make('last_login_at')->label(__('users.fields.last_login_at'))->dateTime()->placeholder('—'),
                TextEntry::make('last_login_ip')->label(__('users.fields.last_login_ip'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('last_active_at')->label(__('users.fields.last_active_at'))->since()->placeholder('—'),
                TextEntry::make('locked_until')->label(__('users.fields.locked_until'))->dateTime()->placeholder('—'),
                TextEntry::make('failed_login_count')->label(__('users.fields.failed_login_count')),
                TextEntry::make('created_at')->label(__('users.fields.created_at'))->dateTime(),
            ]),
        ]);
    }
}
