<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageEventType;
use Database\Factories\Comms\MessageEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Mesajın yaşamındaki tek olay (kuyruğa alındı, gönderildi, teslim edildi, sekti ...). Salt-ekleme.
 *
 * @property MessageEventType $type
 * @property Carbon $occurred_at
 */
#[Fillable(['message_id', 'type', 'provider_event_id', 'detail', 'occurred_at'])]
class MessageEvent extends Model
{
    /** @use HasFactory<MessageEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'comms_message_events';

    protected function casts(): array
    {
        return [
            'type' => MessageEventType::class,
            'occurred_at' => 'datetime:Y-m-d H:i:s.v',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Mesaj olayları değiştirilemez.'));
        static::deleting(fn () => throw new LogicException('Mesaj olayları tek tek silinemez.'));
    }

    /** @return BelongsTo<OutboundMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(OutboundMessage::class, 'message_id');
    }
}
