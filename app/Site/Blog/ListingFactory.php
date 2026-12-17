<?php

namespace App\Site\Blog;

use App\Site\Rendering\SiteContext;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SiteIdentity;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Blog dizini ile kategori/etiket/yazar sayfalarının ortak liste kurucusu. Sayfa numarası `?page=N` sorgusundan gelir;
 * son sayfayı aşan numara 404'tür (çift içerik ve sonsuz sayfa üretilmez). Öne çıkan yazı yalnız isteyen listede
 * (blog dizini) ve ilk sayfada gösterilir; akıştan çıkarılır, böylece iki kez yer almaz.
 */
final class ListingFactory
{
    public function __construct(
        private readonly PostQuery $posts,
        private readonly SiteSettings $settings,
        private readonly SiteIdentity $identity,
    ) {}

    /**
     * @param  string  $basePath  Listenin kanonik site yolu (`/blog/`, `/en/blog/category/news/`); sayfalayıcı adresleri bundan türer.
     *
     * @throws NotFoundHttpException Sayfa numarası son sayfayı aşarsa.
     */
    public function build(SiteContext $context, string $basePath, PostFilter $filter = new PostFilter, bool $withFeatured = false): Listing
    {
        $locale = $context->locale;
        $perPage = max(1, $this->settings->posts_per_page);
        $featured = $withFeatured ? $this->posts->featured($locale) : null;
        $listing = $this->posts->listing($locale, $context->page(), $perPage, $filter->except($featured?->postId));

        if ($context->page() > $listing->pages) {
            throw new NotFoundHttpException;
        }

        $shownFeatured = $context->page() === 1 ? $featured : null;
        $shown = $shownFeatured === null ? $listing->items : [$shownFeatured, ...$listing->items];

        return new Listing(
            cards: $listing->items,
            featured: $shownFeatured,
            paginator: ListingPaginator::for($listing, $basePath, $perPage),
            items: array_map(fn (PostCard $card): array => ['url' => $this->identity->url($card->path), 'name' => $card->title], $shown),
            total: $listing->total,
            count: $listing->total + ($featured === null ? 0 : 1),
        );
    }
}
