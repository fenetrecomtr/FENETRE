<?php

namespace App\Site\Blog;

use Carbon\CarbonInterface;

/**
 * Hazır blog listesi: görünümün çizeceği sayfa, (yalnız ilk sayfada gösterilen) öne çıkan yazı, sayfalayıcı ve
 * yapısal veri için yazı adresleri.
 */
final readonly class Listing
{
    /**
     * @param  list<PostCard>  $cards  Bu sayfada gösterilen yazılar (öne çıkan hariç).
     * @param  PostCard|null  $featured  Yalnız ilk sayfada dolu.
     * @param  list<array{url: string, name: string}>  $items  Sayfadaki tüm yazıların (öne çıkan dahil) mutlak adresi ve adı.
     * @param  int  $total  Süzgece uyan toplam yazı (öne çıkan hariç).
     * @param  int  $count  Listenin okura gösterilen yazı sayısı: toplam + (her sayfada) öne çıkan yazı.
     */
    public function __construct(
        public array $cards,
        public ?PostCard $featured,
        public ListingPaginator $paginator,
        public array $items,
        public int $total,
        public int $count,
    ) {}

    /** Sayfadaki yazıların en son değişiklik anı (`Last-Modified` ve yapısal veri için); yazı yoksa null. */
    public function lastModified(): ?CarbonInterface
    {
        $moments = array_filter(
            array_map(fn (PostCard $card): ?CarbonInterface => $card->modifiedAt, $this->featured === null ? $this->cards : [$this->featured, ...$this->cards]),
        );

        return $moments === [] ? null : max($moments);
    }

    /** Gösterilecek hiçbir yazı yok mu? */
    public function isEmpty(): bool
    {
        return $this->cards === [] && $this->featured === null;
    }
}
