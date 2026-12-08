<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Services\Users\UserProtection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Sistem: panel kullanıcıları. Kayıtlar dışa `public_id` (ULID) ile açılır; yetki politika + `UserProtection`
 * ile verilir. Kullanıcı arama sızıntısı olmaması için global aramada yer almaz.
 */
class UserResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = User::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 80;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getModelLabel(): string
    {
        return __('users.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('users.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof User ? $record->name : null;
    }

    /** Düzenleme: izin + rütbe kuralı + silinmemiş kayıt (kendi hesabı ve yüksek rütbeliler yalnızca görüntülenir; Sahip bypass'ı bunu atlayamaz). */
    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && static::mayManage($record) && ! ($record instanceof User && $record->trashed());
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && static::mayManage($record);
    }

    /** Oturumdaki kullanıcı bu kaydı yönetebilir mi? */
    public static function mayManage(Model $record): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && $record instanceof User && app(UserProtection::class)->mayManage($actor, $record);
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    /** Silinmiş hesaplar da çözümlenir (geri yükleme için); yetki yine politikadan geçer. */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
