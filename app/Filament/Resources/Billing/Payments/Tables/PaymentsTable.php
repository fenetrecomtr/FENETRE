<?php

namespace App\Filament\Resources\Billing\Payments\Tables;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Payment;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_id')->label(__('billing_panel.fields.reference'))->fontFamily(FontFamily::Mono)->limit(10)->searchable(),
                TextColumn::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono)->searchable()->placeholder('—'),
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->searchable(),
                MoneyDisplay::column('amount', __('billing_panel.fields.amount')),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                TextColumn::make('card')->label(__('billing_panel.fields.card'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->state(fn (Payment $record): ?string => $record->card_last4 === null ? null : trim(($record->card_brand ?? '').' •••• '.$record->card_last4)),
                IconColumn::make('three_ds')->label(__('billing_panel.fields.three_ds'))->boolean()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('needs_review')->label(__('billing_panel.fields.needs_review'))->boolean()->trueColor('danger')->falseColor('gray'),
                TextColumn::make('paid_at')->label(__('billing_panel.fields.paid_at'))->dateTime()->sortable()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(PaymentStatus::class)->multiple(),
                SelectFilter::make('gateway')->label(__('billing_panel.fields.gateway'))->options(GatewayKey::class),
                SelectFilter::make('kind')->label(__('billing_panel.fields.type'))->options(PaymentKind::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
                Filter::make('needs_review')->label(__('billing_panel.filters.needs_review'))->toggle()->query(fn (Builder $query): Builder => $query->where('needs_review', true)),
                Filter::make('created_between')
                    ->label(__('billing_panel.filters.created_between'))
                    ->schema([
                        DatePicker::make('from')->label(__('billing_panel.filters.from')),
                        DatePicker::make('until')->label(__('billing_panel.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('created_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->whereDate('created_at', '<=', $until))),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 3])
            ->persistFiltersInSession()
            ->recordActions([ViewAction::make()->iconButton()]);
    }
}
