{{--
    Ödeme akışı sayfa düzeni: genel site düzeninin (site.layouts.app: üst bar + alt bilgi, panelden gelen `$chrome` verisi)
    üstüne yalnız sayfa başlığı ve içerik kabuğunu koyar. Header/footer ayrıca yazılmaz.

    Bölümler:
        @section('heading')   Sayfa başlığı bloğu (<x-ui.page-header>); kabuğun dışında, tam genişlikte basılır
        @section('body')      Sayfa içeriği; `checkout` kabuğunun (okunabilir genişlik ve boşluk) içine basılır
        @push('head')         Sayfaya özel <head> satırları (örn. sonucu beklerken otomatik yenileme)

    Değişkenler `CheckoutPageRenderer` ve `SiteRenderer` tarafından verilir ($seo, $pwa, $chrome, $context); sayfalar dizinlenmez.
--}}
@extends('site.layouts.app')

@push('head')
    @vite(['resources/css/entries/site-checkout.css', 'resources/js/entries/site-checkout.js'])
@endpush

@section('content')
    @yield('heading')

    <div class="ui-page-body">
        @yield('body')
    </div>
@endsection
