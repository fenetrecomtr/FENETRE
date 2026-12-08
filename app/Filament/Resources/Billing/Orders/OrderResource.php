<?php

namespace App\Filament\Resources\Billing\Orders;

use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Orders\Pages\ListOrders;
use App\Filament\Resources\Billing\Orders\Pages\ViewOrder;
use App\Filament\Resources\Billing\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Billing\Orders\Tables\OrdersTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Siparişler. Sipariş kayıtları servislerce yazılır; panelde oluşturma ve iptal/onay eylemleri sunulur,
 * tutar ve durum alanları elle düzenlenemez.
 */
class OrderResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = Order::class;

    protected static ?string $recordTitleAttribute = 'number';

    protected static int $globalSearchResultsLimit = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('billing_panel.orders.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.orders.plural');
    }

    /** Ödemesi inceleme bekleyen sipariş sayısı. */
    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()->whereHas('payments', fn (Builder $payments) => $payments->where('needs_review', true))->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'bill_name', 'bill_email', 'bill_tax_id'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('customer');
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
