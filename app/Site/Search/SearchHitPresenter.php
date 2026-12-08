<?php

namespace App\Site\Search;

use App\Site\Routing\SafeInternalPath;
use App\Site\Search\Data\PresentedHit;
use App\Site\Search\Data\SearchHit;

/**
 * Motor sonucunu (`SearchHit`) gösterime hazırlar: tür etiketi dilden, başlık ve özet `Snippeter` ile kaçışlı ve vurgulu,
 * adres yalnız güvenli site içi yol olarak geçer ve görünür metin olarak yer izine çevrilir (`SearchTrail`). Sonuç sayfası ile anlık öneri arasında tek sunum kaynağıdır.
 */
final class SearchHitPresenter
{
    public function __construct(
        private readonly Snippeter $snippeter,
        private readonly SearchTrail $trail,
    ) {}

    /**
     * @param  list<string>  $tokens  Katlanmış sorgu sözcükleri (vurgu için).
     * @param  int  $excerptLength  Özetin en çok uzunluğu (karakter).
     */
    public function present(SearchHit $hit, array $tokens, string $locale, int $excerptLength): PresentedHit
    {
        // Dizin kaydı bozulmuş olsa bile sayfa dışına (başka kaynağa) bağlantı üretilmez.
        $url = SafeInternalPath::isSafe($hit->urlPath) ? $hit->urlPath : '/';

        return new PresentedHit(
            type: $hit->docType,
            typeLabel: __('site_search.types.'.$hit->docType, [], $locale),
            title: $hit->title,
            titleHtml: $this->snippeter->highlight($hit->title, $tokens),
            excerptHtml: $this->snippeter->snippet($hit->excerpt !== '' ? $hit->excerpt : $hit->body, $tokens, $excerptLength),
            url: $url,
            trail: $this->trail->for($url, $locale),
        );
    }
}
