<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Support\BillingCustomerTab;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Müşteri / Faturalama: siparişler. */
class BillingOrdersRelationManager extends BillingCustomerTab
{
    protected static string $relationship = 'orders';

    protected static function tabKey(): string
    {
        return 'orders';
    }

    protected static function recordUrl(Model $record): string
    {
        return OrderResource::getUrl('view', ['record' => $record]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('type')->label(__('billing_panel.fields.type'))->badge()->color('gray'),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge(),
                MoneyDisplay::column('total', __('billing_panel.fields.total')),
                TextColumn::make('placed_at')->label(__('billing_panel.fields.placed_at'))->dateTime()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([$this->openAction()])
            ->recordUrl(fn (Model $record): string => static::recordUrl($record));
    }
}
