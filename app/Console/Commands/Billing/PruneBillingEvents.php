<?php

namespace App\Console\Commands\Billing;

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

        $count = DB::table('payment_events')->whereNotNull('payload')->where('received_at', '<', $cutoff)->update(['payload' => null, 'updated_at' => now()]);

        $this->info(__('billing_gateways.commands.pruned', ['count' => $count]));

        return self::SUCCESS;
    }
}
