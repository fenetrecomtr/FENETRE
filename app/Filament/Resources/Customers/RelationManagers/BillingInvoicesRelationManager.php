<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Support\BillingCustomerTab;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Invoice;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Müşteri / Faturalama: faturalar ve kredi notları. Müşteri modelinde fatura ilişkisi bulunmadığından (model başka
 * görevin sahipliğindedir) sorgu doğrudan `customer_id` ile kurulur.
 */
class BillingInvoicesRelationManager extends BillingCustomerTab
{
    protected static string $relationship = 'invoices';

    protected static function tabKey(): string
    {
        return 'invoices';
    }

    protected static function recordUrl(Model $record): string
    {
        return InvoiceResource::getUrl('view', ['record' => $record]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', Invoice::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('series')->label(__('billing_panel.fields.series'))->badge()->color('gray'),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge(),
                MoneyDisplay::column('total', __('billing_panel.fields.total')),
                TextColumn::make('issued_at')->label(__('billing_panel.fields.issued_at'))->dateTime()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([$this->openAction()])
            ->recordUrl(fn (Model $record): string => static::recordUrl($record));
    }
}
