<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir SLA politikasının tek öncelik için hedefi (dakika). */
#[Fillable(['policy_id', 'priority', 'first_response_minutes', 'resolution_minutes'])]
class SupportSlaTarget extends Model
{
    protected $table = 'support_sla_targets';

    /** @return BelongsTo<SupportSlaPolicy, $this> */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(SupportSlaPolicy::class, 'policy_id');
    }
}
