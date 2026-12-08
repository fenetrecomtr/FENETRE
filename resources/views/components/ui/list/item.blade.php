{{--
    Liste maddesi. Props:
        title / description   iki satırlı madde (yoksa slot içeriği doğrudan basılır); madde imli/numaralı kipte de basılır
        icon                  baştaki Heroicons adı (listedeki `markerIcon` değerini ezer)
        avatar / avatarName   baştaki `x-ui.avatar`: görsel adresi (URL) ve/veya baş harflerin türetileceği ad; dekoratiftir
        meta                  sağ uçta soluk yardımcı metin; ayrıca `trailing` slotu kullanılabilir
        href                  verilirse madde bağlantıdır (sağda ok ikonu; madde imli/numaralı kipte altı çizili metin bağlantısı)
        current               geçerli madde: zemin + başlangıç çizgisi, `aria-current="true"` (iki satırlı kipte; madde imli kipte yok sayılır)
    Madde imli/numaralı kipte (marker="disc|decimal|index") yalnız metin akışı vardır: icon, avatar/avatarName, meta ve trailing görünmez.
--}}
@aware(['marker' => 'none', 'markerIcon' => null])

@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'avatar' => null,
    'avatarName' => null,
    'meta' => null,
    'href' => null,
    'current' => false,
])

@php
    $plainMarker = in_array($marker, ['disc', 'decimal', 'index'], true);
    $leadingIcon = $icon ?? $markerIcon;
    $tag = filled($href) ? 'a' : 'div';
@endphp

<li {{ $attributes->merge(['class' => 'ui-list-item']) }}>
    @if ($plainMarker)
        @if (filled($href))<a class="ui-list-link hit-area press" href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}">@endif
        @if (filled($title))
            <span class="ui-list-title">{{ $title }}</span>
            @if (filled($description))
                <span class="ui-list-description">{{ $description }}</span>
            @endif
        @endif
        {{ $slot }}
        @if (filled($href))</a>@endif
    @else
        <{{ $tag }} class="ui-list-row{{ filled($href) ? ' press' : '' }}" @if ($current) aria-current="true" @endif @if (filled($href)) href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}" @endif>
            @if (filled($avatar) || filled($avatarName))
                <x-ui.avatar :name="$avatarName ?? $title" :src="$avatar" decorative />
            @elseif (filled($leadingIcon))
                <x-ui.icon :name="$leadingIcon" class="ui-list-icon" />
            @endif

            <span class="ui-list-body">
                @if (filled($title))
                    <span class="ui-list-title">{{ $title }}</span>
                    @if (filled($description))
                        <span class="ui-list-description">{{ $description }}</span>
                    @endif
                    {{ $slot }}
                @else
                    {{ $slot }}
                @endif
            </span>

            @isset($trailing)
                <span class="ui-list-trailing">{{ $trailing }}</span>
            @elseif (filled($meta))
                <span class="ui-list-trailing">{{ $meta }}</span>
            @endisset

            @if (filled($href))
                <x-ui.icon name="chevron-right" size="sm" class="ui-list-chevron" />
            @endif
        </{{ $tag }}>
    @endif
</li>
