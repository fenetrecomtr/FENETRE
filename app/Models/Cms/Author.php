<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\HasSeo;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\User;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\AuthorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Blog yazarı: kamuya açık kimlik (panel kullanıcısından ayrı; bağ isteğe bağlıdır). */
#[Fillable(['user_id', 'slug', 'name', 'job_title', 'bio', 'same_as', 'is_active', 'sort_order'])]
#[UseFactory(AuthorFactory::class)]
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, HasPublicId, HasSeo, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'cms_authors';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['user_id', 'slug', 'name', 'is_active', 'sort_order'];

    /** @var list<string> */
    public array $translatable = ['job_title', 'bio'];

    protected function casts(): array
    {
        return [
            'same_as' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }
}
