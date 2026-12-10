<?php

namespace App\Models\Comms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Sağlayıcıdan gelen webhook'un idempotens ve kanıt kaydı; ham gövde tutulmaz, yalnız özeti. Yalnız `result` ve `processed_at` işleme sonunda güncellenebilir; diğer alanlar değişmez. */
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

    /** İşleme sonunda yazılabilen tek alanlar. */
    private const MUTABLE = ['result', 'processed_at'];

    protected static function booted(): void
    {
        static::updating(function (self $event): void {
            $forbidden = array_diff(array_keys($event->getDirty()), self::MUTABLE);

            if ($forbidden !== []) {
                throw new LogicException('Gelen olayın değişmez alanları güncellenemez: '.implode(', ', $forbidden));
            }
        });

        static::deleting(fn () => throw new LogicException('Gelen olay kayıtları tek tek silinemez.'));
    }
}
