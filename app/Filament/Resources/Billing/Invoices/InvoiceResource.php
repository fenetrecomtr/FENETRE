<?php

namespace App\Filament\Resources\Billing\Invoices;

use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Billing\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Billing\Invoices\Schemas\InvoiceInfolist;
use App\Filament\Resources\Billing\Invoices\Tables\InvoicesTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Faturalar ve kredi notları. Kesilmiş belge değişmez; düzeltme yalnız `void` (ödemesiz) veya kredi
 * notuyla yapılır. Belge önizleme/yazdırma ayrıntı sayfasındadır.
 */
class InvoiceResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = Invoice::class;

    protected static ?string $recordTitleAttribute = 'number';

    protected static int $globalSearchResultsLimit = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('billing_panel.invoices.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.invoices.plural');
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'bill_name', 'bill_email', 'bill_tax_id', 'e_document_no'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('customer');
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
