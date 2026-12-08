<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Support\BillingCustomerTab;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\LedgerEntry;
use App\Models\Customer;
use App\Services\Billing\Ledger\LedgerService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Müşteri / Faturalama: cari hesap. Üstte para birimi başına bakiye (defter toplamı), altta defter satırları.
 * Bakiye kolon değildir; her görüntülemede kayıtların toplamından hesaplanır.
 */
class BillingLedgerRelationManager extends BillingCustomerTab
{
    protected static string $relationship = 'ledgerEntries';

    protected static function tabKey(): string
    {
        return 'ledger';
    }

    protected static function recordUrl(Model $record): string
    {
        return '#';
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', LedgerEntry::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->description(fn (): string => $this->balanceSummary())
            ->columns([
                TextColumn::make('occurred_at')->label(__('billing_panel.fields.occurred_at'))->dateTime()->sortable(),
                TextColumn::make('entry_type')->label(__('billing_panel.fields.type'))->badge(),
                TextColumn::make('direction')->label(__('billing_panel.fields.direction'))->badge()
                    ->color(fn (LedgerDirection $state): string => $state === LedgerDirection::Debit ? 'warning' : 'success'),
                MoneyDisplay::column('amount', __('billing_panel.fields.amount')),
                TextColumn::make('memo')->label(__('billing_panel.fields.memo'))->limit(50)->placeholder('—'),
            ])
            ->defaultSort('occurred_at', 'desc');
    }

    /** "Alacak bakiyesi: 1.200,00 ₺ · 0,00 €" biçiminde para birimi başına özet (pozitif = müşteri borçlu). */
    private function balanceSummary(): string
    {
        $customer = $this->getOwnerRecord();

        if (! $customer instanceof Customer) {
            return '';
        }

        $ledger = app(LedgerService::class);
        $parts = [];

        foreach (Currency::cases() as $currency) {
            $balance = $ledger->balance($customer, $currency->value, LedgerAccount::Receivable);
            $parts[] = MoneyDisplay::format($balance, $currency);
        }

        return __('billing_panel.customer_tab.balance', ['amounts' => implode(' · ', $parts)]);
    }
}
