<?php

namespace App\Models\Cms;

use App\Enums\Cms\RevisionEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * İçeriğin bir andaki anlık görüntüsü (başlık, slug, bloklar, durum, SEO). Salt eklemeli: düzenlenmez.
 *
 * @property string $revisionable_type
 * @property int $revisionable_id
 * @property string|null $locale
 * @property int $number
 * @property RevisionEvent $event
 * @property array<string, mixed> $snapshot
 */
#[Fillable(['revisionable_type', 'revisionable_id', 'locale', 'number', 'event', 'snapshot', 'note', 'created_by'])]
class Revision extends Model
{
    protected $table = 'cms_revisions';

    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => RevisionEvent::class,
            'snapshot' => 'array',
            'number' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
