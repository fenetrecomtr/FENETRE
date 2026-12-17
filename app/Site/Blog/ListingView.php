<?php

namespace App\Site\Blog;

/**
 * Liste sayfalarının (blog dizini, kategori, etiket, yazar) görünüm verisini kurar: kategori çipleri, `blog-feed`
 * section'ının beklediği yazı dizileri ve RSS bağlantısı. Görünüm (`site.blog.listing`) yalnız bu veriyi basar.
 */
final class ListingView
{
    public function __construct(
        private readonly PostQuery $posts,
        private readonly BlogRoot $root,
    ) {}

    /**
     * @param  array{title: string, description: ?string, eyebrow: ?string, note: ?string, avatar: ?string}  $heading  Sayfa başlığı bloğu; `note` şeritteki kısa not, `avatar` yazar adıdır.
     * @param  string|null  $rootPath  Doluysa kategori çipleri basılır ("Tümü" bu yola gider).
     * @param  int|null  $currentCategory  Çiplerde seçili kategori (blog dizininde null: "Tümü" seçili).
     * @return array<string, mixed>
     */
    public function data(string $locale, Listing $listing, array $heading, ?string $rootPath = null, ?int $currentCategory = null): array
    {
        return [
            'heading' => $heading,
            'filters' => $rootPath === null ? [] : $this->filters($locale, $rootPath, $currentCategory),
            'featured' => $listing->featured === null ? null : FeedItem::from($listing->featured),
            'posts' => FeedItem::many($listing->cards),
            'paginator' => $listing->paginator,
            'postCount' => $listing->count,
            'isEmpty' => $listing->isEmpty(),
            'feed' => $this->root->feed($locale),
        ];
    }

    /**
     * Kategori çipleri: önce "Tümü", sonra dilde yayımda yazısı olan etkin kategoriler (yazı sayısıyla).
     *
     * @return list<array{label: ?string, href: string, count: ?int, current: bool}>
     */
    private function filters(string $locale, string $rootPath, ?int $currentCategory): array
    {
        $categories = $this->posts->categories($locale);

        if ($categories === []) {
            return [];
        }

        $chips = [['label' => null, 'href' => $rootPath, 'count' => null, 'current' => $currentCategory === null]];

        foreach ($categories as $category) {
            $chips[] = ['label' => $category['name'], 'href' => $category['path'], 'count' => $category['count'], 'current' => $category['id'] === $currentCategory];
        }

        return $chips;
    }
}
