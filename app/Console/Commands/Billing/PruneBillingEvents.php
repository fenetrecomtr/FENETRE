<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\PaymentEventStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('billing:prune-events')]
#[Description('Saklama süresi dolan ödeme olaylarının yükünü boşaltır (satır ve özet kalır)')]
class PruneBillingEvents extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subMonths((int) config('billing.events.payload_retention_months'));

        // Yalnız sonuçlanmış olaylar boşaltılır: başarısız, bekleyen ve incelemedeki olaylar panelden yeniden işlenebilsin diye yükünü korur.
        $count = DB::table('payment_events')
            ->whereNotNull('payload')
            ->whereIn('status', [PaymentEventStatus::Processed->value, PaymentEventStatus::Ignored->value])
            ->where('received_at', '<', $cutoff)
            ->update(['payload' => null, 'updated_at' => now()]);

        $this->info(trans_choice('billing_gateways.commands.pruned', $count));

        return self::SUCCESS;
    }
}
