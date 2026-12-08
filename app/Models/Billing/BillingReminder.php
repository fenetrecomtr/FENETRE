<?php

namespace App\Models\Billing;

use App\Enums\Billing\ReminderKind;
use App\Models\Billing\Concerns\PreventsDeletion;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\BillingReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Abonelik hatırlatma kaydı; (abonelik, tür, dönem, deneme) tekilliği aynı hatırlatmanın iki kez gitmesini önler.
 *
 * @property ReminderKind $kind
 * @property CarbonImmutable $period_start
 * @property CarbonImmutable $scheduled_for
 * @property CarbonImmutable|null $sent_at
 */
class BillingReminder extends Model
{
    /** @use HasFactory<BillingReminderFactory> */
    use HasFactory;

    use PreventsDeletion;

    protected function casts(): array
    {
        return [
            'kind' => ReminderKind::class,
            'period_start' => 'immutable_date',
            'scheduled_for' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
