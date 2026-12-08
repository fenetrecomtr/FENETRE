<?php

namespace App\Models\Support;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Çözüm sonrası müşteri memnuniyeti anketi (çözüm döngüsü başına tek). */
class CsatResponse extends Model
{
    use HasPublicId;

    protected $table = 'support_csat_responses';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }
}
