<?php

namespace App\Site\Errors;

/**
 * Bir hata sayfasının görünüm modeli: `ErrorPage` üretir, `resources/views/errors/*` basar. Görünüm hiçbir karar vermez;
 * hangi düzenin, hangi metnin ve hangi eylemlerin kullanılacağı burada hazırdır.
 */
final readonly class ErrorView
{
    /**
     * @param  int  $status  HTTP durum kodu.
     * @param  string  $title  Sayfa başlığı (H1).
     * @param  string  $message  Kısa açıklama.
     * @param  string|null  $reference  İstek kimliği; yalnız destek ekibine iletilmek üzere gösterilir.
     * @param  string  $layout  Sayfanın genişlettiği düzen: tam site düzeni ya da sade düzen.
     * @param  array<string, mixed>  $layoutData  Düzenin beklediği değişkenler (site düzeninde kabuk ve PWA verisi).
     * @param  string|null  $homeUrl  Ana sayfa adresi (site bağlamında dil köküdür).
     * @param  string|null  $retryUrl  Aynı adrese yeniden gitme bağlantısı; yalnız yeniden denemenin anlamlı olduğu durumlarda.
     * @param  array{search: string|null, sections: list<array{label: string, href: string}>}|null  $recovery  Aradığını bulamayana sunulan alan (arama + ana bölümler).
     */
    public function __construct(
        public int $status,
        public string $title,
        public string $message,
        public ?string $reference,
        public string $layout,
        public array $layoutData,
        public ?string $homeUrl = null,
        public ?string $retryUrl = null,
        public ?array $recovery = null,
    ) {}

    /** Tam site düzeni mi (üst bar, alt bilgi ve menüler var) yoksa sade düzen mi? Ana sayfa adresi yalnız site bağlamında vardır. */
    public function isSite(): bool
    {
        return $this->homeUrl !== null;
    }
}
