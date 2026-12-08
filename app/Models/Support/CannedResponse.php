<?php

namespace App\Models\Support;

use App\Enums\Support\CannedResponseScope;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\TracksAuthors;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Hazır yanıt (paylaşılan veya kişisel). Yer tutucular beyaz listelidir; şablon motoru yoktur.
 *
 * @property CannedResponseScope $scope
 */
#[Fillable(['title', 'body', 'shortcut', 'scope', 'owner_id', 'queue_id', 'is_active'])]
class CannedResponse extends Model
{
    use HasCleanTranslations, HasPublicId, SoftDeletes, TracksAuthors;

    protected $table = 'support_canned_responses';

    /** @var list<string> */
    public array $translatable = ['title', 'body'];

    protected function casts(): array
    {
        return [
            'scope' => CannedResponseScope::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<SupportQueue, $this> */
    public function queue(): BelongsTo
    {
        return $this->belongsTo(SupportQueue::class, 'queue_id');
    }
}
