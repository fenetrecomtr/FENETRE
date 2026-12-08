<?php

namespace App\Models\Support;

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Support\SupportMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Talep iletisi. Ekle-yalnızdır: düzeltme yeni bir iç notla yapılır.
 *
 * Tek izinli güncellemeler: birleştirme/bölme sırasında `ticket_id`/`original_ticket_id` ve
 * KVKK anonimleştirmesinde `redacted_at` ile gövde alanları.
 *
 * @property MessageKind $kind
 * @property MessageDirection $direction
 * @property MessageAuthorType $author_type
 * @property TicketChannel $channel
 * @property Carbon|null $created_at
 */
class SupportMessage extends Model implements HasMedia
{
    /** @use HasFactory<SupportMessageFactory> */
    use HasFactory, HasPublicId, InteractsWithMedia;

    /** Güncellenebilen tek alanlar. */
    private const MUTABLE_ATTRIBUTES = ['ticket_id', 'original_ticket_id', 'redacted_at', 'body_text', 'body_html', 'author_name', 'author_email'];

    protected $table = 'support_messages';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(function (self $message): void {
            $message->created_at ??= now();
        });

        static::updating(function (self $message): void {
            $illegal = array_diff(array_keys($message->getDirty()), self::MUTABLE_ATTRIBUTES);

            if ($illegal !== []) {
                throw new LogicException('Destek iletisi değiştirilemez: '.implode(', ', $illegal));
            }
        });

        static::deleting(function (): never {
            throw new LogicException('Destek iletisi silinemez.');
        });
    }

    protected function casts(): array
    {
        return [
            'kind' => MessageKind::class,
            'direction' => MessageDirection::class,
            'author_type' => MessageAuthorType::class,
            'channel' => TicketChannel::class,
            'created_at' => 'datetime:Y-m-d H:i:s.v',
            'redacted_at' => 'datetime',
        ];
    }

    /** Ekler özel diskte tutulur; hiçbiri herkese açık diske yazılmaz. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')->useDisk((string) config('support.disk'));
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    /** @return BelongsTo<Ticket, $this> */
    public function originalTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'original_ticket_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function isCustomerFacing(): bool
    {
        return $this->kind === MessageKind::Reply;
    }
}
