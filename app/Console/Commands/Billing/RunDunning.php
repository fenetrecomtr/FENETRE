<?php

namespace App\Console\Commands\Billing;

use App\Services\Billing\Subscriptions\DunningService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:run-dunning')]
#[Description('Başarısız yenilemeler için yeniden deneme, son uyarı, askı ve iptal adımlarını yürütür')]
class RunDunning extends Command
{
    public function handle(DunningService $dunning): int
    {
        $this->info(__('billing_gateways.commands.dunning', $dunning->run()));

        return self::SUCCESS;
    }
}
