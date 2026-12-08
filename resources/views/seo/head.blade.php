{{-- Sayfa SEO etiketleri: title, meta, canonical, hreflang, Open Graph, Twitter ve JSON-LD. --}}
{{-- Değişkenler: $seo (ResolvedSeo), $jsonLd (isteğe bağlı, hazır JSON metni). --}}
{!! app(\App\Support\Seo\Html\HtmlTags::class)->render($seo, $jsonLd ?? null) !!}
