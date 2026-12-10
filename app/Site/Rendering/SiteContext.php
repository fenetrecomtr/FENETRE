<?php

namespace App\Site\Rendering;

use Illuminate\Database\Eloquent\Model;

/**
 * Bir sayfa isteğinin bağlamı: işleyiciler ve bloklar bunu alır. İstek nesnesi taşımaz; böylece aynı
 * bağlam komut satırından (sitemap, arama dizini, Markdown ikizi) de kurulabilir.
 */
final readonly class SiteContext
{
    /**
     * @param  string  $locale  İçerik dili (URL önekinden).
     * @param  string  $path  Dil köküne göre normalleşmiş yol.
     * @param  Model|null  $subject  Yol dizininin çözdüğü içerik (sayfa, yazı, profil...).
     * @param  string|null  $kind  İşleyici seçimi için tür anahtarı (sayfa türü ya da içerik takma adı).
     * @param  array<string, mixed>  $query  Sorgu parametreleri (`page`, `q`...).
     * @param  bool  $preview  İmzalı önizleme isteği mi (taslak içerik gösterilebilir, indekslenmez).
     */
    public function __construct(
        public string $locale,
        public string $path,
        public ?Model $subject = null,
        public ?string $kind = null,
        public array $query = [],
        public bool $preview = false,
    ) {}

    /** Liste sayfa numarası (`?page=N`): yalnız baştaki sıfır olmayan pozitif tam sayı; aksi halde 1. */
    public function page(): int
    {
        $page = $this->query['page'] ?? null;

        return is_string($page) && preg_match('/^[1-9][0-9]{0,8}$/D', $page) === 1 ? (int) $page : 1;
    }

    /** `?page` sayı olarak verilmiş ama hiçbir listede bulunamayacak mı (sıfır, negatif, aşırı büyük, baştaki sıfırlı `02`)? */
    public function pageIsOutOfRange(): bool
    {
        $page = $this->query['page'] ?? null;

        return is_string($page) && preg_match('/^-?[0-9]+$/D', $page) === 1 && preg_match('/^[1-9][0-9]{0,8}$/D', $page) !== 1;
    }
}
