<?php

namespace App\Models\Support;

use App\Enums\Support\AssignmentStrategy;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\User;
use Database\Factories\Support\SupportQueueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Destek kuyruğu: taleplerin düştüğü, üyeleri ve atama stratejisi olan ekip.
 *
 * @property AssignmentStrategy $assignment_strategy
 */
#[Fillable(['name', 'slug', 'description', 'is_active', 'assignment_strategy', 'sla_policy_id', 'manager_id', 'escalation_queue_id', 'sort', 'reply_from_name', 'reply_from_address'])]
class SupportQueue extends Model
{
    /** @use HasFactory<SupportQueueFactory> */
    use HasCleanTranslations, HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'support_queues';

    protected static string $activityLogName = 'support';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['slug', 'is_active', 'assignment_strategy', 'sla_policy_id', 'manager_id', 'escalation_queue_id'];

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $attributes = ['assignment_strategy' => 'manual', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'assignment_strategy' => AssignmentStrategy::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $queue): void {
            if ($queue->is_default) {
                throw new \DomainException(__('support.errors.queue_default_locked'));
            }

            if ($queue->tickets()->withTrashed()->exists()) {
                throw new \DomainException(__('support.errors.queue_not_deletable'));
            }
        });

        // Varsayılan kuyruk yeni talepleri karşılar; pasif olursa talep açma "kuyruk yok" hatasıyla durur.
        static::saving(function (self $queue): void {
            if ($queue->is_default && $queue->is_active === false) {
                throw new \DomainException(__('support.errors.queue_default_locked'));
            }
        });
    }

    /** @return BelongsTo<SupportSlaPolicy, $this> */
    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SupportSlaPolicy::class, 'sla_policy_id');
    }

    /** @return BelongsTo<User, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** @return BelongsTo<self, $this> */
    public function escalationQueue(): BelongsTo
    {
        return $this->belongsTo(self::class, 'escalation_queue_id');
    }

    /** @return BelongsToMany<User, $this, SupportQueueMember> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'support_queue_members', 'queue_id', 'user_id')
            ->using(SupportQueueMember::class)
            ->withPivot(['is_available', 'max_open_tickets', 'last_assigned_at'])
            ->withTimestamps();
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'queue_id');
    }
}
