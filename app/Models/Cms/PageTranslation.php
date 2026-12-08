<?php

namespace App\Models\Cms;

use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\PageTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sayfanın tek dildeki içeriği: başlık, slug, özet ve bloklar + yayın durumu. */
#[Fillable(['locale', 'title', 'slug', 'summary', 'blocks', 'status', 'published_at', 'scheduled_at', 'content_updated_at'])]
#[UseFactory(PageTranslationFactory::class)]
class PageTranslation extends ContentTranslation
{
    /** @use HasFactory<PageTranslationFactory> */
    use BumpsSeoEpoch, HasFactory, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_page_translations';

    protected static string $activityLogName = 'cms';

    /** @var list<string> Bloklar büyük JSON olduğundan günlüğe girmez; sürüm geçmişi onları taşır. */
    protected static array $activityLogAttributes = ['locale', 'title', 'slug', 'status', 'published_at', 'scheduled_at'];

    protected $attributes = ['blocks' => '[]', 'status' => 'draft'];

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    public static function contentRelation(): string
    {
        return 'page';
    }

    public function content(): Model&PublishableContent
    {
        return $this->page;
    }

    /**
     * Sayfa başlığının altındaki açıklama: sayfanın özeti; boşsa aynı dildeki arama (SEO) açıklaması. İkisi de boşsa null.
     */
    public function headerSummary(): ?string
    {
        if (filled($this->summary)) {
            return (string) $this->summary;
        }

        $description = $this->page->seo()->where('locale', $this->locale)->value('description');

        return filled($description) ? (string) $description : null;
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
        return ['title', 'slug', 'summary', 'blocks'];
    }
}
