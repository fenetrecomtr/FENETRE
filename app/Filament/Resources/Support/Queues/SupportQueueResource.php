<?php

namespace App\Filament\Resources\Support\Queues;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\Queues\Pages\CreateSupportQueue;
use App\Filament\Resources\Support\Queues\Pages\EditSupportQueue;
use App\Filament\Resources\Support\Queues\Pages\ListSupportQueues;
use App\Filament\Resources\Support\Queues\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Support\Queues\Schemas\SupportQueueForm;
use App\Filament\Resources\Support\Queues\Tables\SupportQueuesTable;
use App\Models\Support\SupportQueue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Destek kuyrukları: talep havuzları, atama stratejisi, SLA politikası ve üyeler. */
class SupportQueueResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportQueue::class;

    protected static ?string $slug = 'support/queues';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('support_panel.queues.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.queues.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportQueue ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return SupportQueueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupportQueuesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [MembersRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportQueues::route('/'),
            'create' => CreateSupportQueue::route('/create'),
            'edit' => EditSupportQueue::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
