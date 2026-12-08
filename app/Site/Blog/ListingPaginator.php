<?php

namespace App\Site\Blog;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Blog listelerinin sayfalayıcısı: `ui.pagination` bileşeni bunu okur. Birinci sayfanın adresi `?page=1` taşımaz
 * (kanonik adres sorgusuzdur); diğer sayfalar `?page=N` olur. Yol sitenin kanonik yoludur (sonu `/`).
 *
 * @extends LengthAwarePaginator<int, PostCard>
 */
final class ListingPaginator extends LengthAwarePaginator
{
    public static function for(PostListing $listing, string $path, int $perPage): self
    {
        $paginator = new self($listing->items, $listing->total, $perPage, $listing->page);
        $paginator->setPath($path);

        return $paginator;
    }

    /** @param  int  $page */
    public function url($page): string
    {
        return max(1, (int) $page) === 1 ? $this->path() : $this->path().'?page='.(int) $page;
    }
}
