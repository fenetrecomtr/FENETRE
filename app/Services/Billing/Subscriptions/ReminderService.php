<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\ReminderKind;
use App\Models\Billing\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Hatırlatma tekilliği: (abonelik, tür, dönem, deneme) birleşimi `billing_reminders` UNIQUE ile bir kez alınır;
 * aynı hatırlatma yeniden çalışmalarda ve yarış durumunda iki kez gitmez.
 */
final class ReminderService
{
    /** Hatırlatmayı bu kez gönderme hakkını alır; daha önce alınmışsa false. Dönem anahtarı ödenmekte olan dönem sonudur. */
    public function claim(Subscription $subscription, ReminderKind $kind, int $attempt = 0, ?int $invoiceId = null): bool
    {
        $now = now();

        return DB::table('billing_reminders')->insertOrIgnore([
            'subscription_id' => $subscription->id,
            'invoice_id' => $invoiceId,
            'kind' => $kind->value,
            'attempt' => $attempt,
            'period_start' => $subscription->current_period_end->toDateString(),
            'scheduled_for' => $now,
            'sent_at' => $now,
            'channel' => 'mail',
            'created_at' => $now,
            'updated_at' => $now,
        ]) === 1;
    }

    public function sent(Subscription $subscription, ReminderKind $kind, ?int $attempt = null): bool
    {
        return DB::table('billing_reminders')
            ->where('subscription_id', $subscription->id)->where('kind', $kind->value)
            ->where('period_start', $subscription->current_period_end->toDateString())
            ->when($attempt !== null, fn ($query) => $query->where('attempt', $attempt))
            ->exists();
    }
}
