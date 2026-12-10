<?php

namespace App\Console\Commands\Billing;

use App\Models\Billing\LedgerEntry;
use App\Models\Customer;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Ledger\LedgerService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:reconcile-ledger')]
#[Description('Müşteri defteri bakiyelerini belgelerden hesaplanan beklenen alacakla karşılaştırır ve sapmayı yöneticiye bildirir')]
class ReconcileLedger extends Command
{
    /**
     * Defterde hareketi olan her (müşteri, para birimi) çiftini salt okunur uzlaştırır: bakiye kolon değil defter toplamıdır,
     * bu komut toplamın belgelerle (fatura, ödeme, iade, itiraz) tuttuğunu günlük doğrular. Sapma düzeltilmez, yalnız bildirilir.
     */
    public function handle(LedgerService $ledger, BillingNotifier $notifier): int
    {
        $checked = 0;
        $drifted = 0;

        LedgerEntry::query()->select(['customer_id', 'currency'])->distinct()->orderBy('customer_id')->orderBy('currency')
            ->get()
            ->each(function (LedgerEntry $pair) use ($ledger, $notifier, &$checked, &$drifted): void {
                $customer = Customer::query()->find($pair->customer_id);

                if ($customer === null) {
                    return;
                }

                $checked++;
                $result = $ledger->reconcile($customer, $pair->currency->value);

                if (! $result->isBalanced()) {
                    $drifted++;
                    $notifier->ledgerDrift($customer, $pair->currency->value, $result);
                }
            });

        $this->info(__('billing_gateways.commands.ledger_reconciled', ['checked' => $checked, 'drifted' => $drifted]));

        return self::SUCCESS;
    }
}
