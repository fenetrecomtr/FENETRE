<?php

namespace App\Models\Cms;

use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Site\Blocks\BlockRegistry;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\PostTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Yazının tek dildeki içeriği. Arama metni ve okuma süresi bloklardan türetilir. */
#[Fillable(['locale', 'title', 'slug', 'excerpt', 'blocks', 'status', 'published_at', 'scheduled_at', 'content_updated_at'])]
#[UseFactory(PostTranslationFactory::class)]
class PostTranslation extends ContentTranslation
{
    /** @use HasFactory<PostTranslationFactory> */
    use BumpsSeoEpoch, HasFactory, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_post_translations';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['locale', 'title', 'slug', 'status', 'published_at', 'scheduled_at'];

    protected $attributes = ['blocks' => '[]', 'status' => 'draft', 'reading_minutes' => 1];

    protected static function booted(): void
    {
        static::saving(function (PostTranslation $translation): void {
            if ($translation->isDirty('blocks') || ! $translation->exists) {
                $translation->refreshDerivedText();
            }
        });
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public static function contentRelation(): string
    {
        return 'post';
    }

    public function content(): Model&PublishableContent
    {
        return $this->post;
    }

    public function displayTitle(): string
    {
        return $this->title;
    }

    public function contentSlug(): string
    {
        return $this->slug;
    }

    public static function snapshotAttributes(): array
    {
        return ['title', 'slug', 'excerpt', 'blocks'];
    }

    /** Bloklardan düz metni ve okuma süresini (dakika) yeniden üretir; kaydedilen değer tüm bloklardandır (pencere zamanla değişir). */
    public function refreshDerivedText(): void
    {
        $text = app(BlockRegistry::class)->searchText($this->blocks ?? [], windowed: false);
        $perMinute = (int) (config("site.reading_words_per_minute.{$this->locale}") ?? config('site.reading_words_per_minute.default'));
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $this->search_text = $text;
        $this->reading_minutes = max(1, (int) ceil($words / max(1, $perMinute)));
    }
}
