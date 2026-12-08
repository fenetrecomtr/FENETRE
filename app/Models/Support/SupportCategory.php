<?php

namespace App\Models\Support;

use App\Enums\Support\TicketPriority;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Talep kategorisi (en çok iki seviye; derinliği `TicketService` değil kayıt anında bu model denetler).
 *
 * @property TicketPriority|null $default_priority
 */
#[Fillable(['name', 'slug', 'parent_id', 'default_queue_id', 'default_priority', 'is_active', 'sort'])]
class SupportCategory extends Model
{
    use HasCleanTranslations, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'support_categories';

    protected static string $activityLogName = 'support';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['slug', 'parent_id', 'default_queue_id', 'default_priority', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'default_priority' => TicketPriority::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            $parent = $category->parent_id !== null ? self::query()->find($category->parent_id) : null;

            if ($parent !== null && ($parent->parent_id !== null || $parent->is($category))) {
                throw new \DomainException(__('support.errors.category_depth'));
            }

            if ($category->exists && $category->children()->exists() && $parent !== null) {
                throw new \DomainException(__('support.errors.category_depth'));
            }
        });
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsTo<SupportQueue, $this> */
    public function defaultQueue(): BelongsTo
    {
        return $this->belongsTo(SupportQueue::class, 'default_queue_id');
    }
}
