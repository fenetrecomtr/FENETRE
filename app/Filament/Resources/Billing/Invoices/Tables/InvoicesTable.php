<?php

namespace App\Filament\Resources\Billing\Invoices\Tables;

use App\Enums\Billing\EDocumentStatus;
use App\Enums\Billing\InvoiceLegalKind;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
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

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->searchable()->sortable()->placeholder('—'),
                TextColumn::make('series')->label(__('billing_panel.fields.series'))->badge()->color('gray'),
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->searchable(),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                MoneyDisplay::column('total', __('billing_panel.fields.total')),
                TextColumn::make('issued_at')->label(__('billing_panel.fields.issued_at'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('due_at')->label(__('billing_panel.fields.due_at'))->date()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('legal_kind')->label(__('billing_panel.fields.legal_kind'))->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('e_document_status')->label(__('billing_panel.fields.e_document_status'))->badge()->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(InvoiceStatus::class)->multiple(),
                SelectFilter::make('series')->label(__('billing_panel.fields.series'))->options(InvoiceSeries::class),
                SelectFilter::make('legal_kind')->label(__('billing_panel.fields.legal_kind'))->options(InvoiceLegalKind::class),
                SelectFilter::make('e_document_status')->label(__('billing_panel.fields.e_document_status'))->options(EDocumentStatus::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
                Filter::make('overdue')
                    ->label(__('billing_panel.filters.overdue'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('status', InvoiceStatus::Issued->value)->where('due_at', '<', now())),
                Filter::make('issued_between')
                    ->label(__('billing_panel.filters.issued_between'))
                    ->schema([
                        DatePicker::make('from')->label(__('billing_panel.filters.from')),
                        DatePicker::make('until')->label(__('billing_panel.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('issued_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->whereDate('issued_at', '<=', $until))),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->recordActions([ViewAction::make()->iconButton()]);
    }
}
