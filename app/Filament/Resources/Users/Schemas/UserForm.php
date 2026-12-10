<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Filament\Support\PanelUser;
use App\Models\User;
use App\Services\Users\UserAdministration;
use App\Support\Security\SudoMode;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Kullanıcı formu. Parola alanı yoktur: hesap davetle açılır, parolayı kullanıcı kendisi belirler.
 * Rol yalnızca oluşturmada seçilir (Sahip ataması burada yoktur); sonradan değişiklik sudo korumalı "Rolü Değiştir" eylemidir.
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('users.sections.identity'))->columns(2)->schema([
                TextInput::make('name')
                    ->label(__('users.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('users.fields.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(table: User::class, ignoreRecord: true)
                    // Mevcut hesapta e-posta yalnızca sudo korumalı "E-postayı Değiştir" eylemiyle değişir.
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtolower(trim($state))),
                Select::make('locale')
                    ->label(__('users.fields.locale'))
                    ->options(config('locales.supported'))
                    ->default(config('locales.default'))
                    ->required()
                    ->in(array_keys(config('locales.supported')))
                    ->native(false),
                Select::make('role')
                    ->label(__('users.fields.role'))
                    ->helperText(__('users.helpers.role'))
                    ->options(fn (): array => self::creatableRoles())
                    ->required()
                    ->native(false)
                    ->visibleOn('create'),
                ...self::sudoFields(),
            ]),
        ]);
    }

    /**
     * Davet de kimlik/yetki üretir (özellikle yönetici hesabı), bu yüzden oluşturmada parola doğrulaması istenir.
     *
     * @return list<Component>
     */
    private static function sudoFields(): array
    {
        return array_map(
            fn (Component $field): Component => $field->visibleOn('create')->columnSpanFull(),
            SudoMode::fields(),
        );
    }

    /**
     * Oluşturmada seçilebilir roller: oturumdaki kullanıcının atayabildikleri, Sahip hariç.
     *
     * @return array<string, string>
     */
    private static function creatableRoles(): array
    {
        $roles = array_filter(
            app(UserAdministration::class)->assignableRoles(PanelUser::find()),
            fn (UserRole $role): bool => $role !== UserRole::Owner,
        );

        return collect($roles)->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])->all();
    }
}
