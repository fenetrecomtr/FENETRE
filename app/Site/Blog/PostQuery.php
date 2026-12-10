<?php

namespace App\Site\Blog;

use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Site\Catalog\RoutePaths;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Genel sitede görünen yazı sorguları. "Yayımda" = durum yayımlanmış, yayın anı gelmiş ve yazı silinmemiş;
 * dilde yayımlanmamış yazı o dilde hiçbir listede yer almaz (yedek dile düşülmez).
 *
 * Kartlar için gereken ilişkiler (kategori, yazar, yol, kapak) toplu yüklenir: liste sayfası sabit sayıda sorgu atar.
 */
final class PostQuery
{
    /** İlgili yazı adaylarının en çok sayısı: sıralama bellekte yapılır, aday havuzu sınırlı tutulur. */
    private const RELATED_POOL = 30;

    /** `latest_posts` bloğunda sayı verilmezse ve en çok gösterilen yazı. */
    private const LATEST_DEFAULT = 3;

    private const LATEST_MAX = 12;

    public function __construct(
        private readonly RoutePaths $routes,
        private readonly CoverImages $covers,
    ) {}

    /**
     * Dilde yayımdaki yazı çevirileri (en yeni önce).
     *
     * @return Builder<PostTranslation>
     */
    public function published(string $locale, ?PostFilter $filter = null): Builder
    {
        return PostTranslation::query()
            ->published()
            ->where('locale', $locale)
            ->whereHas('post', function (Builder $post) use ($filter): void {
                $post
                    ->when($filter?->categoryId, fn (Builder $query, int $id) => $query->where('category_id', $id))
                    ->when($filter?->authorId, fn (Builder $query, int $id) => $query->where('author_id', $id))
                    ->when($filter?->exceptPostId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
                    ->when($filter?->tagId, fn (Builder $query, int $id) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('cms_tags.id', $id)));
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * `latest_posts` bloğunun yazıları (HTML bölümü ve Markdown ikizi ortak): sayı 1-12, isteğe bağlı kategori/etiket süzgeci.
     *
     * @param  array<string, mixed>  $data  Blok verisi.
     * @return list<PostCard>
     */
    public function latest(array $data, string $locale): array
    {
        $count = min(self::LATEST_MAX, max(1, (int) ($data['count'] ?? self::LATEST_DEFAULT)));
        $filter = new PostFilter(
            categoryId: is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null,
            tagId: is_numeric($data['tag_id'] ?? null) ? (int) $data['tag_id'] : null,
        );

        return $this->cards($this->published($locale, $filter)->limit($count)->get(), $locale);
    }

    /** Süzgece uyan yayımdaki yazı sayısı. */
    public function count(string $locale, ?PostFilter $filter = null): int
    {
        return $this->published($locale, $filter)->count();
    }

    /**
     * Bir sayfa yazı. Sayfa numarası son sayfayı aşarsa (liste boş değilken) boş sonuç verir; çağıran 404 üretir.
     */
    public function listing(string $locale, int $page, int $perPage, ?PostFilter $filter = null): PostListing
    {
        $total = $this->count($locale, $filter);
        $pages = max(1, (int) ceil($total / max(1, $perPage)));

        $translations = $page > $pages
            ? new Collection
            : $this->published($locale, $filter)->forPage($page, $perPage)->get();

        return new PostListing($this->cards($translations, $locale), $page, $pages, $total);
    }

    /** Öne çıkarılmış en yeni yazı; yoksa null. */
    public function featured(string $locale): ?PostCard
    {
        $translation = $this->published($locale)->whereHas('post', fn (Builder $post) => $post->where('is_featured', true))->first();

        return $translation === null ? null : ($this->cards(new Collection([$translation]), $locale)[0] ?? null);
    }

    /**
     * Yazının zaman içindeki komşuları: `previous` bir önceki (daha eski), `next` bir sonraki (daha yeni) yayımlı yazı.
     * Yayın anı olmayan (önizlemedeki taslak) yazının komşusu yoktur.
     *
     * @return array{previous: ?PostCard, next: ?PostCard}
     */
    public function adjacent(PostTranslation $current, string $locale): array
    {
        $at = $current->published_at;

        if ($at === null) {
            return ['previous' => null, 'next' => null];
        }

        $older = $this->published($locale)
            ->where(fn (Builder $query) => $query->where('published_at', '<', $at)->orWhere(fn (Builder $tie) => $tie->where('published_at', $at)->where('id', '<', $current->getKey())))
            ->first();
        $newer = $this->published($locale)->reorder()
            ->where(fn (Builder $query) => $query->where('published_at', '>', $at)->orWhere(fn (Builder $tie) => $tie->where('published_at', $at)->where('id', '>', $current->getKey())))
            ->orderBy('published_at')->orderBy('id')
            ->first();

        $cards = $this->cards(new Collection(array_values(array_filter([$older, $newer]))), $locale);
        $byPost = [];

        foreach ($cards as $card) {
            $byPost[$card->postId] = $card;
        }

        return [
            'previous' => $older === null ? null : ($byPost[$older->post_id] ?? null),
            'next' => $newer === null ? null : ($byPost[$newer->post_id] ?? null),
        ];
    }

    /**
     * İlgili yazılar: aynı kategoriyi (2 puan) ve ortak etiketleri (her biri 1 puan) paylaşanlar; puan eşitse yeni olan önce.
     * Aday havuzu tek sorguyla (etiketleriyle birlikte) çekilir; kendisi hariçtir.
     *
     * @return list<PostCard>
     */
    public function related(PostTranslation $current, string $locale, int $limit): array
    {
        $post = $current->post;
        $tagIds = $post->tags->modelKeys();

        if ($post->category_id === null && $tagIds === []) {
            return [];
        }

        $candidates = $this->published($locale)
            ->whereHas('post', fn (Builder $query) => $query
                ->whereKeyNot($post->getKey())
                ->where(fn (Builder $either) => $either
                    ->when($post->category_id, fn (Builder $by, int $id) => $by->orWhere('category_id', $id))
                    ->when($tagIds !== [], fn (Builder $by) => $by->orWhereHas('tags', fn (Builder $tags) => $tags->whereIn('cms_tags.id', $tagIds)))))
            ->with('post.tags')
            ->limit(self::RELATED_POOL)
            ->get();

        $scores = $candidates->mapWithKeys(fn (PostTranslation $item): array => [
            $item->getKey() => ($post->category_id !== null && $item->post->category_id === $post->category_id ? 2 : 0) + count(array_intersect($tagIds, $item->post->tags->modelKeys())),
        ]);

        $best = $candidates->sortByDesc(fn (PostTranslation $item): int => $scores[$item->getKey()])->take($limit)->values();

        return $this->cards(new Collection($best->all()), $locale);
    }

    /**
     * Kategori kimliği => dilde yayımdaki yazı sayısı.
     *
     * @return array<int, int>
     */
    public function categoryCounts(string $locale): array
    {
        return Post::query()
            ->whereNotNull('category_id')
            ->whereHas('translations', fn (Builder $translation) => $translation->published()->where('locale', $locale))
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * Kategori dizini: dilde yayımda yazısı olan, bu dilde slug'ı bulunan etkin kategoriler.
     *
     * @return list<array{id: int, name: string, path: string, count: int}>
     */
    public function categories(string $locale): array
    {
        $counts = $this->categoryCounts($locale);

        if ($counts === []) {
            return [];
        }

        $categories = PostCategory::query()->where('is_active', true)->whereIn('id', array_keys($counts))->orderBy('sort_order')->orderBy('id')->get();
        $paths = $this->routes->for('cms_post_category', $categories->modelKeys(), $locale);
        $items = [];

        foreach ($categories as $category) {
            $name = (string) $category->getTranslation('name', $locale, false);

            if ($name !== '' && isset($paths[$category->getKey()])) {
                $items[] = ['id' => $category->getKey(), 'name' => $name, 'path' => $paths[$category->getKey()], 'count' => $counts[$category->getKey()]];
            }
        }

        return $items;
    }

    /**
     * Çeviri satırlarını kartlara çevirir. Yolu olmayan (dizin sayfası o dilde yayımda değil) yazı atlanır.
     *
     * @param  Collection<int, PostTranslation>  $translations
     * @return list<PostCard>
     */
    public function cards(Collection $translations, string $locale): array
    {
        if ($translations->isEmpty()) {
            return [];
        }

        $translations->loadMissing(['post.category', 'post.author']);
        $posts = $translations->map(fn (PostTranslation $translation): Post => $translation->post);

        $paths = $this->routes->for('cms_post', $posts->modelKeys(), $locale);
        $categoryPaths = $this->routes->for('cms_post_category', $posts->pluck('category_id')->filter(), $locale);
        $authorPaths = $this->routes->for('cms_author', $posts->pluck('author_id')->filter(), $locale);
        $covers = $this->covers->for($translations, $locale);
        $cards = [];

        foreach ($translations as $translation) {
            $post = $translation->post;

            if (! isset($paths[$post->getKey()])) {
                continue;
            }

            $categoryName = $post->category === null ? '' : (string) $post->category->getTranslation('name', $locale, false);
            $author = $post->author?->is_active ? $post->author : null;

            $cards[] = new PostCard(
                postId: $post->getKey(),
                title: $translation->title,
                excerpt: (string) $translation->excerpt,
                path: $paths[$post->getKey()],
                publishedAt: $translation->published_at,
                readingMinutes: (int) $translation->reading_minutes,
                authorName: $author?->name,
                authorPath: $author === null ? null : ($authorPaths[$post->author_id] ?? null),
                categoryName: $categoryName !== '' ? $categoryName : null,
                categoryPath: $categoryName !== '' ? ($categoryPaths[$post->category_id] ?? null) : null,
                cover: $covers[$translation->getKey()] ?? null,
                featured: $post->is_featured,
                modifiedAt: $translation->content_updated_at ?? $translation->updated_at,
            );
        }

        return $cards;
    }
}
