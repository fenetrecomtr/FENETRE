<?php

namespace App\Filament\Resources\Support\SlaPolicies;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\SlaPolicies\Pages\CreateSupportSlaPolicy;
use App\Filament\Resources\Support\SlaPolicies\Pages\EditSupportSlaPolicy;
use App\Filament\Resources\Support\SlaPolicies\Pages\ListSupportSlaPolicies;
use App\Filament\Resources\Support\SlaPolicies\Schemas\SupportSlaPolicyForm;
use App\Filament\Resources\Support\SlaPolicies\Tables\SupportSlaPoliciesTable;
use App\Models\Support\SupportSlaPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** SLA politikaları: önceliğe göre ilk yanıt ve çözüm hedefleri; tatiller ayrı kaynaktır. */
class SupportSlaPolicyResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportSlaPolicy::class;

    protected static ?string $slug = 'support/sla-policies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('support_panel.sla_policies.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.sla_policies.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportSlaPolicy ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return SupportSlaPolicyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupportSlaPoliciesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportSlaPolicies::route('/'),
            'create' => CreateSupportSlaPolicy::route('/create'),
            'edit' => EditSupportSlaPolicy::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
