<?php

namespace App\Filament\Resources\Billing\Coupons\RelationManagers;

use App\Filament\Resources\Billing\Support\MoneyDisplay;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Kuponun kullanım listesi (salt okunur): hangi müşteri, hangi sipariş, ne kadar indirim. */
class RedemptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'redemptions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('billing_panel.coupons.redemptions');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with(['customer', 'order']))
            ->columns([
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer')),
                TextColumn::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono),
                MoneyDisplay::column('discount_amount', __('billing_panel.fields.discount_total')),
                TextColumn::make('redeemed_at')->label(__('billing_panel.coupons.fields.redeemed_at'))->dateTime()->sortable(),
                TextColumn::make('released_at')->label(__('billing_panel.coupons.fields.released_at'))->dateTime()->placeholder('—'),
            ])
            ->defaultSort('redeemed_at', 'desc');
    }
}
