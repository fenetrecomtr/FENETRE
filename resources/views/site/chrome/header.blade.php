{{--
    Sayfa üstü: duyuru bandı, dil önerisi, üst bar (marka, panelden düzenlenen menü, eylemler) ve durum şeridi.
    Veri `SiteChrome` tarafından verilir ($chrome); burada sabit metin, marka ya da adres yoktur.
    Mobilde menü, dil listesi ve eylemler tasarım sisteminin mobil menü panelinde toplanır.
--}}
@php
    $header = $chrome['header'];
    $brand = $chrome['brand'];
    $area = $header['customerArea'];
@endphp

@if ($chrome['announcement'])
    @php($announcement = $chrome['announcement'])
    <x-ui.announcement-bar
        :text="$announcement['text']"
        :href="$announcement['href']"
        :target="$announcement['target']"
        :rel="$announcement['rel']"
        :dismissible="$announcement['dismissible']"
        :announcement-id="$announcement['id']"
        :label="__('site_chrome.announcement.label')"
        :dismiss-label="__('site_chrome.announcement.dismiss')"
    />
@endif

<x-ui.language-suggestion :items="$chrome['suggestions']" :cookie="$chrome['languageCookie']" :default="$chrome['locale']" />

<x-ui.header :items="$header['items']" :mobile-items="$header['mobileItems']" :home="$brand['home']" :brand-label="$brand['name']">
    <x-slot:brand>
        <x-ui.brand :name="$brand['name']" :logo="$brand['logo']" decorative />
    </x-slot:brand>

    <x-slot:actions>
        @if ($header['search'])
            <x-ui.button size="icon" variant="ghost" icon="magnifying-glass" :href="$header['search']" :label="__('site_chrome.search')" data-ui-command-open aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K" />
        @endif

        <x-ui.language-switcher :items="$chrome['languages']" :remember="$chrome['languageCookie']" />

        @if ($area)
            <x-ui.button variant="ghost" icon="user-circle" :href="$area['href']" :external="$area['external']">{{ __('site.chrome.customer_area') }}</x-ui.button>
        @endif

        @foreach ($header['ctas'] as $entry)
            <x-ui.button size="sm" variant="outline" :href="$entry['href']" :external="$entry['external']">{{ $entry['label'] }}</x-ui.button>
        @endforeach

        @if ($header['cta'])
            <x-ui.button size="sm" :href="$header['cta']['href']">{{ $header['cta']['label'] }}</x-ui.button>
        @endif
    </x-slot:actions>

    {{-- Mobil panelin altı: arama, müşteri girişi ve iletişim çağrıları menü bağlantılarının hemen altında; dil en sonda. --}}
    <x-slot:mobile>
        @if ($header['search'])
            <x-ui.button full variant="ghost" icon="magnifying-glass" :href="$header['search']" data-ui-command-open aria-haspopup="dialog">{{ __('site_chrome.search') }}</x-ui.button>
        @endif

        @if ($area)
            <x-ui.button full variant="ghost" icon="user-circle" :href="$area['href']" :external="$area['external']">{{ __('site.chrome.customer_area') }}</x-ui.button>
        @endif

        @if ($header['cta'])
            <x-ui.button full :href="$header['cta']['href']">{{ $header['cta']['label'] }}</x-ui.button>
        @endif

        @foreach ($header['ctas'] as $entry)
            <x-ui.button full variant="outline" :href="$entry['href']" :external="$entry['external']">{{ $entry['label'] }}</x-ui.button>
        @endforeach

        <x-ui.language-switcher variant="list" :items="$chrome['languages']" :remember="$chrome['languageCookie']" />
    </x-slot:mobile>
</x-ui.header>

<x-ui.status-banner data-anchor="header" />
