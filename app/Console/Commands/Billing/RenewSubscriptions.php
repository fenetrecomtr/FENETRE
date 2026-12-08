<?php

namespace App\Console\Commands\Billing;

use App\Services\Billing\Subscriptions\RenewalService;
use App\Services\Billing\Subscriptions\TrialService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:renew-subscriptions')]
#[Description('Yenileme faturalarını keser, dönem sonu çekimleri başlatır, iptal edilenleri ve biten denemeleri sonlandırır')]
class RenewSubscriptions extends Command
{
    public function handle(RenewalService $renewals, TrialService $trials): int
    {
        $result = $renewals->run();
        $expiredTrials = $trials->expireEnded();

        $this->info(__('billing_gateways.commands.renewed', [...$result, 'trials' => $expiredTrials]));

        return self::SUCCESS;
    }
}
