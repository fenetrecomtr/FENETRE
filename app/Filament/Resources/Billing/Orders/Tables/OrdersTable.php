<?php

namespace App\Filament\Resources\Billing\Orders\Tables;

use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->searchable()->sortable()->placeholder('—'),
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->searchable()->sortable(),
                TextColumn::make('type')->label(__('billing_panel.fields.type'))->badge()->toggleable(),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                MoneyDisplay::column('total', __('billing_panel.fields.total')),
                TextColumn::make('currency')->label(__('billing_panel.fields.currency'))->badge()->color('gray')->formatStateUsing(fn (Currency $state): string => $state->value)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')->label(__('billing_panel.fields.source'))->badge()->color('gray')->toggleable(),
                TextColumn::make('placed_at')->label(__('billing_panel.fields.placed_at'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('paid_at')->label(__('billing_panel.fields.paid_at'))->dateTime()->sortable()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(OrderStatus::class)->multiple(),
                SelectFilter::make('type')->label(__('billing_panel.fields.type'))->options(OrderType::class),
                SelectFilter::make('source')->label(__('billing_panel.fields.source'))->options(OrderSource::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
                Filter::make('needs_review')
                    ->label(__('billing_panel.filters.needs_review'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('payments', fn (Builder $payments) => $payments->where('needs_review', true))),
                Filter::make('placed_between')
                    ->label(__('billing_panel.filters.placed_between'))
                    ->schema([
                        DatePicker::make('from')->label(__('billing_panel.filters.from')),
                        DatePicker::make('until')->label(__('billing_panel.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('placed_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->whereDate('placed_at', '<=', $until))),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->recordActions([ViewAction::make()->iconButton()]);
    }
}
