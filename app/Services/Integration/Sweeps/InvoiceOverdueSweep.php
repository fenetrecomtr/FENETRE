<?php

namespace App\Services\Integration\Sweeps;

use App\Enums\Billing\InvoiceStatus;
use App\Models\Billing\Invoice;
use App\Services\Integration\Signals\BillingSignals;
use Carbon\CarbonImmutable;

/**
 * Vadesi geçmiş, ödenmemiş faturalar: vade günü ve ardından her hafta bir kez (en çok dört hatırlatma) bildirilir.
 */
final class InvoiceOverdueSweep implements Sweep
{
    /** Vade geçtikten sonra hatırlatma gönderilen en fazla hafta sayısı. */
    private const MAX_STAGES = 4;

    public function __construct(private readonly BillingSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Daily;
    }

    public function name(): string
    {
        return 'invoice-overdue';
    }

    public function run(CarbonImmutable $now): int
    {
        $sent = 0;

        Invoice::query()
            ->with('customer')
            ->where('status', InvoiceStatus::Issued)
            ->whereNotNull('due_at')
            ->where('due_at', '<', $now)
            ->where('due_at', '>=', $now->subWeeks(self::MAX_STAGES))
            ->each(function (Invoice $invoice) use ($now, &$sent): void {
                $this->signals->invoiceOverdue($invoice, intdiv((int) $invoice->due_at->diffInDays($now, true), 7));
                $sent++;
            });

        return $sent;
    }
}
