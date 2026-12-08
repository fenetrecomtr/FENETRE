{{--
    Genel site sayfa düzeni: tasarım sistemi düzeninin (ds.layouts.app) üstünde üst bar ve alt bilgiyi kurar.
    Sayfa görünümleri bunu genişletir ve yalnız `content` bölümünü doldurur: @extends('site.layouts.app')

    Değişkenler (`SiteRenderer` verir; hepsi panel verisidir, sabit değer yoktur):
        $seo          Çözülmüş SEO nesnesi (başlık, kanonik, hreflang, Open Graph, robots)
        $jsonLd       Yapısal veri (JSON-LD) metni
        $pwa          PWA <head> verisi (manifest, ikonlar, tema rengi)
        $chrome       Sayfa kabuğu verisi (marka, menüler, dil listesi, alt bilgi); bkz. SiteChrome
        $markdownUrl  Sayfanın Markdown ikizinin adresi (varsa)
        $context      Sayfa bağlamı (dil, yol, içerik)
--}}
@extends('ds.layouts.app')

@push('head')
    @if ($chrome['announcement']['dismissible'] ?? false)
        @include('site.chrome.announcement-boot', ['announcementId' => $chrome['announcement']['id']])
    @endif
    @if ($chrome['speculation'] ?? null)
        @include('site.chrome.speculation', ['rules' => $chrome['speculation']])
    @endif
    @isset($markdownUrl)
        <link rel="alternate" type="text/markdown" href="{{ $markdownUrl }}">
    @endisset
@endpush

@section('header')
    @include('site.chrome.header')
@endsection

@section('footer')
    @include('site.chrome.footer')
@endsection
