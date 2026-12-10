<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Talep izleyicisi: ajan (bildirim alır) veya e-posta ile CC (müşteri yanıtlarının kopyası). */
#[Fillable(['ticket_id', 'user_id', 'email', 'name'])]
class TicketFollower extends Model
{
    protected $table = 'support_ticket_followers';

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        // Silinmiş (çöp kutusundaki) ajan izleyici olarak görünmeye devam eder.
        return $this->belongsTo(User::class)->withTrashed();
    }
}
