{{--
    Alıntı: <figure><blockquote> + <figcaption>. Props:
        author   kaynak kişi/kurum adı
        role     unvan/ek bilgi
        cite     kaynak adresi (blockquote cite)
        avatar   yazarın küçük görseli (URL; dekoratif; `x-ui.avatar` ile çizilir); `true` ise görselsiz, yalnız baş harfli avatar
        variant  default (sol çizgili) | card (çerçeveli yüzey) | plain (çıplak)
    Slot = alıntı metni.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'author' => null,
    'role' => null,
    'cite' => null,
    'avatar' => null,
    'variant' => 'default',
])

@php
    $variant = DataVariants::for('quote')->variant($variant);
@endphp

<figure {{ $attributes->merge(['class' => 'ui-quote', 'data-variant' => $variant]) }}>
    <blockquote class="ui-quote-text" @if (filled($cite)) cite="{{ \App\Support\DesignSystem\SafeHref::clean($cite) }}" @endif>{{ $slot }}</blockquote>
    @if (filled($author) || filled($role))
        <figcaption class="ui-quote-source">
            @if ($avatar === true || filled($avatar))
                {{-- Dekoratif: yazar adı yanında yazılıdır; tek avatar bileşeni. --}}
                <x-ui.avatar :name="$author" :src="is_string($avatar) ? $avatar : null" decorative />
            @endif
            <span class="ui-quote-meta">
                @if (filled($author))
                    <span class="ui-quote-author">{{ $author }}</span>
                @endif
                @if (filled($role))
                    <span class="ui-quote-role">{{ $role }}</span>
                @endif
            </span>
        </figcaption>
    @endif
</figure>
