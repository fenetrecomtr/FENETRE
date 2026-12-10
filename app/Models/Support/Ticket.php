<?php

namespace App\Models\Support;

use App\Enums\Support\MessageKind;
use App\Enums\Support\SlaBreachState;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\License;
use App\Models\User;
use Database\Factories\Support\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Destek talebi (tek konuşma).
 *
 * Alanlar bilerek doldurulabilir değildir: talep yalnızca `TicketService` üzerinden oluşturulur ve değiştirilir
 * (durum makinesi, SLA, atama ve günlük tek yerde kalır; Livewire/API yükü ile durum atlatılamaz).
 *
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property TicketType $type
 * @property TicketChannel $channel
 * @property string $ticket_no
 * @property string $public_id
 * @property Carbon|null $first_response_due_at
 * @property Carbon|null $resolution_due_at
 * @property Carbon|null $first_responded_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $sla_paused_at
 * @property Carbon|null $first_response_warned_at
 * @property Carbon|null $resolution_warned_at
 * @property Carbon|null $first_response_breached_at
 * @property Carbon|null $resolution_breached_at
 * @property Carbon|null $last_customer_message_at
 * @property Carbon|null $last_agent_message_at
 * @property Carbon|null $last_activity_at
 * @property int $queue_id
 * @property int|null $assignee_id
 * @property int|null $customer_id
 * @property int|null $category_id
 * @property int|null $merged_into_id
 * @property int|null $sla_policy_id
 * @property int $message_count
 * @property int $reopened_count
 * @property int $version
 * @property bool $is_spam
 * @property bool $sender_verified
 * @property Carbon|null $anonymized_at
 * @property string $subject
 * @property string $requester_name
 * @property string $requester_email
 * @property string|null $requester_locale
 */
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'support_tickets';

    protected static string $activityLogName = 'support';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['status', 'priority', 'queue_id', 'assignee_id', 'category_id', 'customer_id', 'subject', 'is_spam', 'merged_into_id'];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'type' => TicketType::class,
            'channel' => TicketChannel::class,
            'first_response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'sla_paused_at' => 'datetime',
            'first_response_warned_at' => 'datetime',
            'resolution_warned_at' => 'datetime',
            'first_response_breached_at' => 'datetime',
            'resolution_breached_at' => 'datetime',
            'last_customer_message_at' => 'datetime',
            'last_agent_message_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'is_spam' => 'boolean',
            'sender_verified' => 'boolean',
            'anonymized_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SupportQueue, $this> */
    public function queue(): BelongsTo
    {
        return $this->belongsTo(SupportQueue::class, 'queue_id');
    }

    /** @return BelongsTo<SupportCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SupportCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        // Silinmiş ajanın adı geçmiş taleplerde okunur kalır ("Atanmamış" görünmez).
        return $this->belongsTo(User::class, 'assignee_id')->withTrashed();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<CustomerContact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class, 'contact_id');
    }

    /** @return BelongsTo<Installation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /** @return BelongsTo<SupportSlaPolicy, $this> */
    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SupportSlaPolicy::class, 'sla_policy_id');
    }

    /** @return BelongsTo<License, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** @return HasMany<SupportMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'ticket_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * Müşteriye görünen iletiler (iç not ve sistem olayları hariç).
     *
     * @return HasMany<SupportMessage, $this>
     */
    public function publicMessages(): HasMany
    {
        return $this->messages()->where('kind', MessageKind::Reply->value);
    }

    /** @return HasMany<TicketFollower, $this> */
    public function followers(): HasMany
    {
        return $this->hasMany(TicketFollower::class, 'ticket_id');
    }

    /** @return BelongsToMany<SupportTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(SupportTag::class, 'support_ticket_tag', 'ticket_id', 'tag_id');
    }

    /** @return BelongsTo<self, $this> */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    /** @return BelongsTo<self, $this> */
    public function splitFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'split_from_id');
    }

    /** @return BelongsTo<self, $this> */
    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
    }

    /** @return HasMany<CsatResponse, $this> */
    public function csatResponses(): HasMany
    {
        return $this->hasMany(CsatResponse::class, 'ticket_id');
    }

    /** @return HasMany<AccessToken, $this> */
    public function accessTokens(): HasMany
    {
        return $this->hasMany(AccessToken::class, 'ticket_id');
    }

    /**
     * Üzerinde çalışılan (new/open/pending/on_hold) talepler.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::openValues());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUnassigned(Builder $query): void
    {
        $query->whereNull('assignee_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeAssignedTo(Builder $query, User $user): void
    {
        $query->where('assignee_id', $user->getKey());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeNotSpam(Builder $query): void
    {
        $query->where('is_spam', false);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForRequesterEmail(Builder $query, string $email): void
    {
        $query->where('requester_email', mb_strtolower(trim($email)));
    }

    /**
     * SLA uyarı eşiğini aşmış ama ihlal etmemiş açık talepler.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSlaAtRisk(Builder $query): void
    {
        $query->open()
            ->where(function (Builder $inner): void {
                $inner->where(fn (Builder $q) => $q->whereNotNull('first_response_warned_at')->whereNull('first_responded_at')->whereNull('first_response_breached_at'))
                    ->orWhere(fn (Builder $q) => $q->whereNotNull('resolution_warned_at')->whereNull('resolved_at')->whereNull('resolution_breached_at'));
            });
    }

    /**
     * SLA ihlali olan talepler.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSlaBreached(Builder $query): void
    {
        $query->where(function (Builder $inner): void {
            $inner->whereNotNull('first_response_breached_at')->orWhereNotNull('resolution_breached_at');
        });
    }

    public function isOpenState(): bool
    {
        return $this->status->isOpenState();
    }

    /** İlk yanıta kalan saniye (negatif: gecikmiş); vade yoksa veya yanıtlanmışsa null. */
    public function firstResponseRemainingSeconds(): ?int
    {
        if ($this->first_response_due_at === null || $this->first_responded_at !== null) {
            return null;
        }

        return (int) now()->diffInSeconds($this->first_response_due_at, false);
    }

    /** Genel SLA durumu: ihlal > duraklatılmış > uyarı > yolunda. */
    public function breachState(): SlaBreachState
    {
        if ($this->first_response_breached_at !== null || $this->resolution_breached_at !== null) {
            return SlaBreachState::Breached;
        }

        if ($this->sla_paused_at !== null) {
            return SlaBreachState::Paused;
        }

        if ($this->first_response_warned_at !== null || $this->resolution_warned_at !== null) {
            return SlaBreachState::Warning;
        }

        return SlaBreachState::OnTrack;
    }
}
