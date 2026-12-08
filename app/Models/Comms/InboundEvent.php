<?php

namespace App\Models\Comms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Sağlayıcıdan gelen webhook'un idempotens ve kanıt kaydı; ham gövde tutulmaz, yalnız özeti. Salt-ekleme. */
#[Fillable(['source', 'provider_event_id', 'payload_hash', 'received_at', 'processed_at', 'result'])]
class InboundEvent extends Model
{
    public $timestamps = false;

    protected $table = 'comms_inbound_events';

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Gelen olay kayıtları tek tek silinemez.'));
    }
}
