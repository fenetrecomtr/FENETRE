{{--
    Site üst çubuğu: marka + menü + eylemler; lg altında mobil menüye dönüşür. Menü öğeleri DIŞARIDAN gelir (panelden düzenlenir).

    Props: items       menü öğeleri dizisi/koleksiyonu (şekil için bkz. nav-item)
           mobileItems mobil menünün öğeleri; verilmezse `items` kullanılır (yalnız mobilde görünen ek bağlantılar için)
           home        marka bağlantısının adresi (varsayılan "/")
           brandLabel  marka bağlantısının erişilebilir adı (logo görselse zorunlu)
           label       ana menü bölgesinin adı (varsayılan "Ana Menü")
           sticky      kaydırırken sabit kalır (varsayılan true)
    Slotlar: brand    marka bağlantısının içi (logo/ad); sabit marka yazılmaz
             actions  masaüstü sağ küme: giriş düğmeleri, dil değiştirici vb.
             mobile   mobil panelin alt alanı: aynı eylemler ve <x-ui.language-switcher variant="list">
    Satıra sığmayan menü öğeleri "Daha Fazla" menüsüne taşınır; JS yoksa menü ikinci satıra sarar. Hiçbir genişlikte taşma olmaz.
    Geniş menü paneli üst çubuğun hemen altına tam genişlikte yapışır; üst çubukta `transform`/`backdrop-filter` kullanılmaz (konumlama bozulur).
--}}
@props([
    'items' => [],
    'mobileItems' => null,
    'home' => '/',
    'brandLabel' => null,
    'label' => null,
    'sticky' => true,
])

@php
    $items = collect($items)->values();
    $mobileItems = $mobileItems === null ? $items : collect($mobileItems)->values();

    // Marka bağlantısı adsız kalmasın: slot içeriği ya da `brandLabel` gerekir (üretimde sessiz, diğer ortamlarda raporlanır).
    if (blank($brandLabel) && trim((string) ($brand ?? '')) === '' && ! app()->isProduction()) {
        report(new \LogicException('x-ui.header: marka bağlantısının erişilebilir adı yok; `brand` slotu ya da `brandLabel` verin.'));
    }
@endphp

<header {{ $attributes->merge(['class' => 'ui-header', 'data-sticky' => $sticky ? 'true' : 'false'] + ($sticky ? ['x-data' => 'siteHeader'] : [])) }}>
    <div class="ui-header-bar">
        <a class="ui-header-brand press hit-area" href="{{ \App\Support\DesignSystem\SafeHref::clean($home) }}" @if (filled($brandLabel)) aria-label="{{ $brandLabel }}" @endif>
            {{ $brand ?? '' }}
        </a>

        <nav class="ui-header-nav" aria-label="{{ $label ?? __('ds.main_navigation') }}" x-data="disclosure" data-hover data-bar>
            <ul class="ui-header-list">
                @foreach ($items as $item)
                    <li><x-ui.nav-item :item="$item" /></li>
                @endforeach
                {{-- Satıra sığmayan öğeler JS ile bu menüye taşınır (`fitHeaderList`); JS yoksa liste satıra sarar. --}}
                <li class="ui-header-more" hidden>
                    <details class="ui-nav-disclosure" data-disclosure data-kind="menu">
                        <summary class="ui-nav-link press chrome hit-area" data-nav-focus>
                            {{ __('ds.more') }}
                            <span class="ui-sr-only" data-more-current hidden>{{ __('ds_navigation.current_section') }}</span>
                            <x-ui.icon name="chevron-down" size="sm" class="ui-nav-chevron" />
                        </summary>
                        <ul class="ui-nav-menu"></ul>
                    </details>
                </li>
            </ul>
        </nav>

        @if (isset($actions) && $actions->isNotEmpty())
            <div class="ui-header-actions">{{ $actions }}</div>
        @endif

        <x-ui.mobile-menu :items="$mobileItems">
            {{ $mobile ?? '' }}
        </x-ui.mobile-menu>
    </div>
</header>
