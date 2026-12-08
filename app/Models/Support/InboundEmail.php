<?php

namespace App\Models\Support;

use App\Enums\Support\InboundOutcome;
use Illuminate\Database\Eloquent\Model;

/**
 * Gelen e-posta günlüğü (ekle-yalnız): her alınan ileti, sonucu ne olursa olsun bir satır bırakır.
 *
 * @property InboundOutcome $outcome
 */
class InboundEmail extends Model
{
    protected $table = 'support_inbound_emails';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'outcome' => InboundOutcome::class,
            'received_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
