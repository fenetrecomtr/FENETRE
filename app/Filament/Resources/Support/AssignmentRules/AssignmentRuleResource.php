<?php

namespace App\Filament\Resources\Support\AssignmentRules;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\AssignmentRules\Pages\CreateAssignmentRule;
use App\Filament\Resources\Support\AssignmentRules\Pages\EditAssignmentRule;
use App\Filament\Resources\Support\AssignmentRules\Pages\ListAssignmentRules;
use App\Filament\Resources\Support\AssignmentRules\Schemas\AssignmentRuleForm;
use App\Filament\Resources\Support\AssignmentRules\Tables\AssignmentRulesTable;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Models\Support\AssignmentRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Atama kuralları: yeni veya yanıtlanan taleplere koşul/eylem listesiyle sıralı, kod çalıştırmayan kurallar uygular. */
class AssignmentRuleResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = AssignmentRule::class;

    protected static ?string $slug = 'support/assignment-rules';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 8;

    public static function getModelLabel(): string
    {
        return __('support_panel.rules.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.rules.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof AssignmentRule ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return AssignmentRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssignmentRulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssignmentRules::route('/'),
            'create' => CreateAssignmentRule::route('/create'),
            'edit' => EditAssignmentRule::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
