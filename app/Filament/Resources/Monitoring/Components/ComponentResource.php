<?php

namespace App\Filament\Resources\Monitoring\Components;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Monitoring\Components\Pages\CreateComponent;
use App\Filament\Resources\Monitoring\Components\Pages\EditComponent;
use App\Filament\Resources\Monitoring\Components\Pages\ListComponents;
use App\Filament\Resources\Monitoring\Components\Schemas\ComponentForm;
use App\Filament\Resources\Monitoring\Components\Tables\ComponentsTable;
use App\Models\Monitoring\Component;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Halka açık durum sayfasının bileşenleri (lisans API'si, güncelleme dağıtımı, web sitesi, destek). Müşteri
 * kurulumları burada YÖNETİLMEZ ve sayfada görünmez; bileşenler ürünün kendi hizmetleridir.
 */
class ComponentResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Component::class;

    protected static ?string $slug = 'status-components';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'key';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getModelLabel(): string
    {
        return __('monitoring_status.panel.components.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('monitoring_status.panel.components.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return ComponentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComponentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComponents::route('/'),
            'create' => CreateComponent::route('/create'),
            'edit' => EditComponent::route('/{record}/edit'),
        ];
    }
}
