<?php

namespace Tests\Feature\Site\Blog;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Filament\Resources\Cms\Media\MediaUploader;
use App\Models\Cms\Author;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\Tag;
use App\Site\Settings\SiteSettings;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Site\SiteFixtures;

/** Blog testlerinin veri kurucuları: tüm dillerde yayımlı yazı, kategori, etiket ve yazar. */
final class BlogFixtures
{
    /** Blog dizin sayfası (her dilde `blog`). */
    public static function index(): Page
    {
        return SiteFixtures::everywhere(PageKind::BlogIndex, 'blog');
    }

    public static function category(string $name): PostCategory
    {
        return PostCategory::factory()->named(array_fill_keys(array_keys(config('locales.supported')), $name))->create();
    }

    public static function tag(string $name): Tag
    {
        $locales = array_keys(config('locales.supported'));

        return Tag::factory()->create(['name' => array_fill_keys($locales, $name), 'slug' => array_fill_keys($locales, str($name)->slug()->toString())]);
    }

    public static function author(string $name, ?string $slug = null): Author
    {
        return Author::factory()->create(['name' => $name, 'slug' => $slug ?? str($name)->slug()->toString(), 'job_title' => ['en' => 'Editor'], 'bio' => ['en' => 'Writes about software.'], 'same_as' => ['https://example.org/profile']]);
    }

    /**
     * Yayımlı yazı (varsayılan: tüm desteklenen dillerde).
     *
     * @param  list<Tag>  $tags
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<string>|null  $locales  Yayımlanacak diller; null = hepsi.
     */
    public static function post(string $slug, ?CarbonInterface $at = null, ?PostCategory $category = null, ?Author $author = null, array $tags = [], bool $featured = false, array $blocks = [], ?array $locales = null): Post
    {
        $post = Post::factory()->create([
            'category_id' => $category?->getKey(),
            'author_id' => $author?->getKey(),
            'is_featured' => $featured,
        ]);
        $post->tags()->sync(array_map(fn (Tag $tag): int => $tag->getKey(), $tags));

        foreach ($locales ?? array_keys(config('locales.supported')) as $locale) {
            PostTranslation::factory()->locale($locale)->published()->create([
                'post_id' => $post->getKey(),
                'slug' => $slug,
                'title' => "Post {$slug} {$locale}",
                'excerpt' => "Excerpt {$slug}",
                'blocks' => $blocks,
                'published_at' => $at ?? now()->subHour(),
                'content_updated_at' => $at ?? now()->subHour(),
            ]);
        }

        return $post->refresh();
    }

    /**
     * Gövde olarak tek zengin metin bloğu.
     *
     * @return list<array<string, mixed>>
     */
    public static function body(string $html): array
    {
        return [['type' => 'rich_text', 'data' => ['body' => $html]]];
    }

    /** Verilen dilde taslak durumundaki yazı. */
    public static function draft(string $slug, string $locale = 'tr'): Post
    {
        $post = Post::factory()->create();
        PostTranslation::factory()->locale($locale)->create(['post_id' => $post->getKey(), 'slug' => $slug, 'title' => "Draft {$slug}", 'excerpt' => "Excerpt {$slug}"]);

        return $post->refresh();
    }

    /** Yayın anı gelecekte olan (zamanlanmış) yazı: yayın anına kadar sitede görünmez. */
    public static function scheduled(string $slug, string $locale = 'tr'): Post
    {
        $post = Post::factory()->create();
        PostTranslation::factory()->locale($locale)->create([
            'post_id' => $post->getKey(),
            'slug' => $slug,
            'title' => "Scheduled {$slug}",
            'excerpt' => "Excerpt {$slug}",
            'status' => PublishStatus::Scheduled,
            'scheduled_at' => now()->addDay(),
            'published_at' => now()->addDay(),
        ]);

        return $post->refresh();
    }

    /** Sayfa başına yazı sayısını ayarlar. */
    public static function perPage(int $count): void
    {
        $settings = app(SiteSettings::class);
        $settings->posts_per_page = $count;
        $settings->save();
    }

    /**
     * Sayfadaki yapısal veri düğümleri (`@type` => düğüm; aynı türden ilki).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function graph(string $html): array
    {
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
        $nodes = [];

        foreach ((array) (json_decode($match[1] ?? '{}', true)['@graph'] ?? []) as $node) {
            foreach ((array) $node['@type'] as $type) {
                $nodes[$type] ??= $node;
            }
        }

        return $nodes;
    }

    /** HTML metni için XPath sorgulayıcı. */
    public static function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /** Tek bir PNG'yi medya kütüphanesine koyar (kapak görseli için). */
    public static function image(string $name = 'kapak.png', int $width = 64, int $height = 36): Media
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        $alt = array_fill_keys(array_keys(config('locales.supported')), 'Cover alt');

        return app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent($name, $bytes), $alt);
    }
}
