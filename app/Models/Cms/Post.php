<?php

namespace App\Models\Cms;

use App\Enums\Cms\BlockSet;
use App\Models\Cms\Concerns\HasContentTranslations;
use App\Models\Cms\Concerns\HasSeo;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Blog yazısı: dil bağımsız kabuk (kategori, yazar, etiketler); içerik dil başına `PostTranslation` satırındadır. */
#[Fillable(['category_id', 'author_id', 'is_featured'])]
#[UseFactory(PostFactory::class)]
class Post extends Model implements PublishableContent
{
    /** @use HasFactory<PostFactory> */
    use BumpsSeoEpoch, HasContentTranslations, HasFactory, HasPublicId, HasSeo, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'cms_posts';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['category_id', 'author_id', 'is_featured'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
    }

    /** @return BelongsTo<PostCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'category_id');
    }

    /** @return BelongsTo<Author, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class, 'author_id');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'cms_post_tag', 'post_id', 'tag_id');
    }

    /** @return HasMany<PostTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class, 'post_id');
    }

    public function isUnavailable(): bool
    {
        return $this->trashed();
    }

    public function blockSet(): BlockSet
    {
        return BlockSet::Post;
    }
}
