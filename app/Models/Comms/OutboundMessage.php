<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Models\Concerns\HasPublicId;
use App\Services\Comms\Address;
use Database\Factories\Comms\OutboundMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Giden e-posta/SMS kaydı. Salt-ekleme: içerik ve alıcı alanları oluşturulduktan sonra değişmez; yalnız durum
 * projeksiyonu (`MessageStatusRecorder` yazar) ve saklama süresi dolan gövdenin temizlenmesi güncellenebilir.
 * Alıcı adresi şifreli saklanır; arayüzde maskeli gösterilir. Silme yalnız `MessagePruner` ile (saklama kuralı).
 *
 * @property MessageChannel $channel
 * @property MessageStatus $status
 * @property NotificationCategory $category
 * @property NotificationSeverity $severity
 * @property string $event
 * @property string $recipient_encrypted
 * @property string $public_id
 * @property int $attempts
 * @property Carbon|null $status_changed_at
 */
#[Fillable([
    'channel', 'event', 'template_id', 'template_version', 'locale', 'category', 'severity', 'recipient_type', 'recipient_id',
    'recipient_encrypted', 'recipient_hash', 'subject', 'body_html', 'body_text', 'sms_segments', 'sms_encoding', 'driver',
    'provider_message_id', 'status', 'status_changed_at', 'attempts', 'last_error', 'idempotency_key', 'subject_type',
    'subject_id', 'batch_ulid', 'triggered_by', 'is_test', 'body_purged_at',
])]
class OutboundMessage extends Model
{
    /** @use HasFactory<OutboundMessageFactory> */
    use HasFactory, HasPublicId;

    public const UPDATED_AT = null;

    /** Oluşturulduktan sonra değişebilen tek alanlar (durum projeksiyonu ve gövde temizliği). */
    private const MUTABLE = [
        'status', 'status_changed_at', 'attempts', 'last_error', 'driver', 'provider_message_id', 'sms_segments',
        'sms_encoding', 'body_html', 'body_text', 'subject', 'body_purged_at',
    ];

    protected $table = 'comms_outbound_messages';

    protected $hidden = ['recipient_encrypted', 'recipient_hash'];

    protected function casts(): array
    {
        return [
            'channel' => MessageChannel::class,
            'status' => MessageStatus::class,
            'category' => NotificationCategory::class,
            'severity' => NotificationSeverity::class,
            'recipient_encrypted' => 'encrypted',
            'is_test' => 'boolean',
            'status_changed_at' => 'datetime',
            'body_purged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $message): void {
            $message->status_changed_at ??= now();
        });

        static::updating(function (self $message): void {
            $forbidden = array_diff(array_keys($message->getDirty()), self::MUTABLE);

            if ($forbidden !== []) {
                throw new LogicException('Giden mesajın değişmez alanları güncellenemez: '.implode(', ', $forbidden));
            }

            // Gövde ve konu yalnız saklama süresi dolunca (temizleme) boşaltılabilir; yeniden yazılamaz.
            foreach (['subject', 'body_html', 'body_text'] as $field) {
                if ($message->isDirty($field) && $message->getAttribute($field) !== null) {
                    throw new LogicException("Giden mesajın '{$field}' alanı yalnız temizlenebilir.");
                }
            }
        });

        static::deleting(fn () => throw new LogicException('Giden mesaj kayıtları yalnızca saklama süresi temizliğiyle silinir.'));
    }

    /** Alıcı adresi maskeli (örn. `a***@example.com`); tam adres ayrıca yetkiyle okunur. */
    public function maskedRecipient(): string
    {
        return Address::mask($this->recipient_encrypted, $this->channel);
    }

    /** Mesaj artık işlenmeyecek bir durumda mı? */
    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function eventEnum(): ?NotificationEvent
    {
        return NotificationEvent::tryFrom($this->event);
    }

    /** @return HasMany<MessageEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(MessageEvent::class, 'message_id')->orderBy('occurred_at')->orderBy('id');
    }

    /**
     * Mesajı doğuran kayıt (müşteri, lisans, bilet ...). `subject` e-posta konusu için ayrıldığından ilişki bu adı taşır.
     *
     * @return MorphTo<Model, $this>
     */
    public function subjectRecord(): MorphTo
    {
        return $this->morphTo('subjectRecord', 'subject_type', 'subject_id');
    }
}
