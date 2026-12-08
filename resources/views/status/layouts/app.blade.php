{{--
    Durum sitesi sayfa düzeni: site düzeninin (site.layouts.app) üstüne yalnız duruma özgü stili ekler. Üst bar, alt bilgi,
    SEO ve PWA verisi `StatusPageRenderer` üzerinden sitenin ortak hattından gelir; bu dosyada marka, metin ya da adres yoktur.
    Sayfa JS gerektirmez (gün izleyici, tablo ve form sunucuda çizilir) ve oturumsuz/çerezsizdir: `@csrf` ya da oturum verisi kullanılmaz.
    Sayfalar bunu genişletir ve `content` bölümünü doldurur: @extends('status.layouts.app')
--}}
@extends('site.layouts.app')

@push('head')
    @vite('resources/css/entries/site-status.css')
@endpush
