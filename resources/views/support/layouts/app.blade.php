{{--
    Destek portalı sayfa düzeni: site düzeninin (site.layouts.app) üstüne yalnız portala özgü stil ve betiği ekler.
    Üst bar, alt bilgi, SEO ve PWA verisi `PortalPageRenderer` üzerinden sitenin ortak hattından gelir; bu dosyada marka,
    metin ya da adres yoktur. Sayfalar bunu genişletir ve `content` bölümünü doldurur: @extends('support.layouts.app')

    Değişkenler (`PortalPageRenderer`): $pageTitle, $pageDescription, $crumbs ile site düzeninin tüm değişkenleri.
--}}
@extends('site.layouts.app')

@push('head')
    @vite(['resources/css/entries/site-support.css', 'resources/js/entries/site-support.js'])
@endpush
