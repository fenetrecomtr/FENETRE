{{--
    Kart görseli: kenardan kenara (kartın yuvarlak köşelerine kırpılır). Props: src, alt (zorunlu; dekoratifse ""), width, height (düzen kayması olmasın).
    Slot verilirse görsel yerine slot basılır.
--}}
@props(['src' => null, 'alt' => '', 'width' => null, 'height' => null])

<div {{ $attributes->merge(['class' => 'ui-card-media']) }}>
    @if (filled($src))
        <img src="{{ $src }}" alt="{{ $alt }}" @if ($width) width="{{ $width }}" @endif @if ($height) height="{{ $height }}" @endif loading="lazy" decoding="async">
    @else
        {{ $slot }}
    @endif
</div>
