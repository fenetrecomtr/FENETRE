{{--
    Kart başlığı. Props: as (h2-h6 | p; varsayılan h3) — belge anahatlarına uygun seviye seçilir.
    href: verilirse başlık bir bağlantı olur ve tüm kart tıklanır (uzatılmış bağlantı); erişilebilir ad yalnız başlıktır,
    altbilgideki düğme/bağlantılar ayrı kalır. Kartın içinde etkileşimli öğe varsa `x-ui.card href` yerine bunu kullanın.
--}}
@use('App\Support\DesignSystem\DataVariants')
@use('App\Support\DesignSystem\SafeHref')

@props(['as' => 'h3', 'href' => null])

@php
    $tag = DataVariants::option('card.title.as', $as);
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-card-title']) }}>
    @if (filled($href))
        <a class="ui-card-link" href="{{ SafeHref::clean($href) }}">{{ $slot }}</a>
    @else
        {{ $slot }}
    @endif
</{{ $tag }}>
