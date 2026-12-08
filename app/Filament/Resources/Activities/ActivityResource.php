<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Filament\Resources\Activities\Schemas\ActivityInfolist;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Sistem: Etkinlik Günlüğü. Salt okunurdur: oluşturma, düzenleme ve silme sayfası/eylemi yoktur
 * (politika da bunları Sahip dahil herkese kapatır). Kayıtlar yalnızca saklama süresi dolunca `activity:prune` ile kalkar.
 */
class ActivityResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Activity::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 85;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getModelLabel(): string
    {
        return __('activity.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('activity.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivitiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view' => ViewActivity::route('/{record}'),
        ];
    }
}
