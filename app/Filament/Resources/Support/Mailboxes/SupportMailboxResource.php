<?php

namespace App\Filament\Resources\Support\Mailboxes;

use App\Auth\Permission;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\Mailboxes\Pages\CreateSupportMailbox;
use App\Filament\Resources\Support\Mailboxes\Pages\EditSupportMailbox;
use App\Filament\Resources\Support\Mailboxes\Pages\ListSupportMailboxes;
use App\Filament\Resources\Support\Mailboxes\Schemas\SupportMailboxForm;
use App\Filament\Resources\Support\Mailboxes\Tables\SupportMailboxesTable;
use App\Models\Support\SupportMailbox;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Destek posta kutuları (gelen e-posta). Kimlik bilgisi içerdiği için hem görüntüleme hem yönetim hassastır:
 * izinler bu sınıfta doğrudan denetlenir (kutu için ayrı politika yoktur) ve yazma işlemleri sudo ister.
 */
class SupportMailboxResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportMailbox::class;

    protected static ?string $slug = 'support/mailboxes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('support_panel.mailboxes.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.mailboxes.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportMailbox ? $record->name : null;
    }

    public static function canViewAny(): bool
    {
        return self::allows(Permission::SupportMailboxesView);
    }

    public static function canCreate(): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canEdit(Model $record): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canDelete(Model $record): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canDeleteAny(): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canRestore(Model $record): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canRestoreAny(): bool
    {
        return self::allows(Permission::SupportMailboxesManage);
    }

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    private static function allows(Permission $permission): bool
    {
        return auth()->user()?->hasPermission($permission) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return SupportMailboxForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupportMailboxesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportMailboxes::route('/'),
            'create' => CreateSupportMailbox::route('/create'),
            'edit' => EditSupportMailbox::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
