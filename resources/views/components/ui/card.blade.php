{{--
    Kart: içerik yüzeyi (shadcn Card mantığı). Alt bileşenler: card.header, card.title, card.description, card.content, card.footer, card.media.
    Props:  variant      default (çizgi + hafif gölge) | outline (yalnız çizgi) | muted (dolgulu, çizgisiz) | ghost (yüzeysiz)
            size         sm | md (iç boşluk)
            as           div | article | section | aside | li (kök etiket; href verilirse a olur)
            href         verilirse tüm kart tek bağlantıdır (bağlantı adı kartın tüm metni olur: yalnız metin içerikli kartlar için;
                         içinde düğme/bağlantı olacaksa başlıkta `x-ui.card.title href` kullanın)
            interactive  href olmadan da hover/basılı geri bildirimi ister (örn. kapsamlı bağlantı içeren kart)
    Kullanım: <x-ui.card><x-ui.card.header><x-ui.card.title>…</x-ui.card.title></x-ui.card.header><x-ui.card.content>…</x-ui.card.content></x-ui.card>
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'default',
    'size' => 'md',
    'as' => 'div',
    'href' => null,
    'interactive' => false,
])

@php
    $variant = DataVariants::for('card')->variant($variant);
    $size = DataVariants::for('card')->size($size);
    $tag = filled($href) ? 'a' : DataVariants::option('card.as', $as);
    $isInteractive = filled($href) || $interactive;
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-card'.($isInteractive ? ' press' : ''), 'data-variant' => $variant, 'data-size' => $size, 'data-interactive' => $isInteractive ? 'true' : null, 'href' => filled($href) ? \App\Support\DesignSystem\SafeHref::clean($href) : null]) }}>
    {{ $slot }}
</{{ $tag }}>
