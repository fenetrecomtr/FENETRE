<?php

namespace App\Console\Commands\Billing;

use App\Services\Billing\Subscriptions\TrialService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:send-reminders')]
#[Description('Deneme bitişi gibi zamanlı hatırlatmaları (bir kez) gönderir')]
class SendReminders extends Command
{
    public function handle(TrialService $trials): int
    {
        $this->info(trans_choice('billing_gateways.commands.reminders', $trials->remindEnding()));

        return self::SUCCESS;
    }
}
