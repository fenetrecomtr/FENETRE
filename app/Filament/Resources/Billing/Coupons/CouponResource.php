<?php

namespace App\Filament\Resources\Billing\Coupons;

use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Billing\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Billing\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Billing\Coupons\RelationManagers\RedemptionsRelationManager;
use App\Filament\Resources\Billing\Coupons\Schemas\CouponForm;
use App\Filament\Resources\Billing\Coupons\Tables\CouponsTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Coupon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Faturalama: Kuponlar. Kullanılmış kupon silinemez (kullanım kaydı korunur); pasife alınır. */
class CouponResource extends Resource
{
    use InBillingNavigationGroup, UsesReadableRouteKey;

    protected static ?string $model = Coupon::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 50;

    public static function getModelLabel(): string
    {
        return __('billing_panel.coupons.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.coupons.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return CouponForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CouponsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [RedemptionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
