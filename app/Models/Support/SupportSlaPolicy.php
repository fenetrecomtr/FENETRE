<?php

namespace App\Models\Support;

use App\Enums\Support\TicketPriority;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Plan;
use Database\Factories\Support\SupportSlaPolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * SLA politikası: öncelik başına ilk yanıt ve çözüm hedefleri.
 *
 * @property bool $use_business_hours
 * @property int $warning_percent
 */
#[Fillable(['name', 'plan_id', 'use_business_hours', 'warning_percent', 'is_active'])]
class SupportSlaPolicy extends Model
{
    /** @use HasFactory<SupportSlaPolicyFactory> */
    use HasFactory, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'support_sla_policies';

    protected static string $activityLogName = 'support';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['name', 'is_default', 'plan_id', 'use_business_hours', 'warning_percent', 'is_active'];

    protected $attributes = ['use_business_hours' => true, 'warning_percent' => 80, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'use_business_hours' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<SupportSlaTarget, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(SupportSlaTarget::class, 'policy_id');
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** Verilen öncelik için hedef; yoksa null. */
    public function targetFor(TicketPriority $priority): ?SupportSlaTarget
    {
        return $this->targets->firstWhere('priority', $priority->value)
            ?? $this->targets()->where('priority', $priority->value)->first();
    }
}
