<?php

namespace App\Filament\Resources\Support\CannedResponses;

use App\Auth\Permission;
use App\Enums\Support\CannedResponseScope;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\CannedResponses\Pages\CreateCannedResponse;
use App\Filament\Resources\Support\CannedResponses\Pages\EditCannedResponse;
use App\Filament\Resources\Support\CannedResponses\Pages\ListCannedResponses;
use App\Filament\Resources\Support\CannedResponses\Schemas\CannedResponseForm;
use App\Filament\Resources\Support\CannedResponses\Tables\CannedResponsesTable;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Support\PanelUser;
use App\Models\Support\CannedResponse;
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
 * Hazır yanıtlar: paylaşılan (ekibin ortak kitaplığı) ve kişisel (yalnız sahibine görünür) yanıtlar.
 * Başkasının kişisel yanıtı kimseye, sahip rolü dahil, listelenmez.
 */
class CannedResponseResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = CannedResponse::class;

    protected static ?string $slug = 'support/canned-responses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 7;

    public static function getModelLabel(): string
    {
        return __('support_panel.canned.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.canned.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof CannedResponse ? $record->title : null;
    }

    /** Paylaşılan yanıtların yönetimi `support_canned.manage` ister; yoksa yalnız kişisel yanıt oluşturulabilir. */
    public static function canManageShared(): bool
    {
        return PanelUser::find()?->hasPermission(Permission::SupportCannedManage) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return CannedResponseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CannedResponsesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(fn (Builder $query): Builder => $query
            ->where('scope', CannedResponseScope::Shared->value)
            ->orWhere('owner_id', PanelUser::id()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCannedResponses::route('/'),
            'create' => CreateCannedResponse::route('/create'),
            'edit' => EditCannedResponse::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
