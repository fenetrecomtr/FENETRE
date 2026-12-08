{{--
    Müşteri alanı düzeni: site kabuğunun (üst bar, PWA, SEO) üstüne uygulama kabuğu kurar.
      - lg ve üstü: sol kenar çubuğu + içerik (`ui.app-shell`, `ui.sidebar`).
      - lg altı: yalnız içerik; gezinti alt sekme çubuğundadır (`ui.tab-bar`), çıkış içeriğin sonundadır.

    Değişkenler (`PortalPageRenderer` verir):
        $account    Gezinti verisi {items, tabs, sections, name, email}
        $customer   Oturumdaki müşteri · $logoutUrl  çıkış formunun adresi
    Çocuk görünümler yalnız `@section('account')` doldurur.
--}}
@extends('site.layouts.app')

@push('head')
    @vite(['resources/css/entries/site-account.css', 'resources/js/entries/site-account.js'])
@endpush

@section('content')
    <x-ui.app-shell>
        <x-slot:sidebar>
            <x-ui.sidebar :sections="$account['sections']" :label="__('site_customer_area.nav.menu')">
                <x-slot:header>
                    <p class="account-who">
                        <span class="account-who-name ui-strong">{{ $account['name'] }}</span>
                        <x-ui.text as="span" variant="caption" class="account-who-email">{{ $account['email'] }}</x-ui.text>
                    </p>
                </x-slot:header>
                <x-slot:footer>
                    <div class="account-exit">
                        <x-ui.button full variant="ghost" size="sm" icon="arrow-left" :href="$chrome['brand']['home']">{{ __('site_customer_area.nav.back_to_site') }}</x-ui.button>
                        @include('billing.portal.partials.logout', ['variant' => 'outline'])
                    </div>
                </x-slot:footer>
            </x-ui.sidebar>
        </x-slot:sidebar>

        <div class="account-main">
            @yield('account')

            <div class="account-exit" data-compact>
                @include('billing.portal.partials.logout', ['variant' => 'outline'])
            </div>
        </div>
    </x-ui.app-shell>
@endsection

{{-- Alt bilgi: pazarlama sütunları yerine yalnız yasal bağlantılar ve telif (uygulama hissini bozmaz). --}}
@section('footer')
    <x-ui.footer :legal="$chrome['footer']['legal']" :copyright="$chrome['footer']['copyright']">
        <x-slot:brand>
            <x-ui.brand :name="$chrome['brand']['name']" :logo="$chrome['brand']['logo']" />
        </x-slot:brand>
    </x-ui.footer>

    @include('site.chrome.overlays')
@endsection

@section('tabbar')
    <x-ui.tab-bar :items="$account['tabs']" :max-visible="5" :label="__('site_customer_area.nav.tabs')" />
@endsection
