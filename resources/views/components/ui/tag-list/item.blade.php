{{--
    Etiket: href verilirse bağlantı olur. Props: href, count (yanında soluk sayı).
    Biçim üst listenin variant/size değerinden gelir: soft/outline `x-ui.chip` ile (tek çip ölçüsü), plain çıplak metin olarak çizilir.
--}}
@aware(['variant' => 'soft', 'size' => 'md'])

{{-- `variant`/`size` açıkça verilirse (tag-list kendi çözümlenmiş değerlerini geçirir) @aware ile devralınan üst değeri ezer. --}}
@props(['href' => null, 'count' => null, 'variant' => 'soft', 'size' => 'md'])

@php
    $tag = filled($href) ? 'a' : 'span';
    // Sayı yerel biçimle basılır (`tabs.trigger` ile aynı); sayısal olmayan değer olduğu gibi kalır.
    $countText = is_numeric($count) ? \Illuminate\Support\Number::format((int) $count, locale: app()->getLocale()) : $count;
@endphp

<li>
    @if ($variant === 'plain')
        <{{ $tag }} {{ $attributes->merge(['class' => 'ui-tag'.(filled($href) ? ' hit-area press' : ''), 'href' => filled($href) ? \App\Support\DesignSystem\SafeHref::clean($href) : null]) }}>
            <span>{{ $slot }}</span>
            @if (filled($count))
                <span class="ui-chip-count">{{ $countText }}</span>
            @endif
        </{{ $tag }}>
    @else
        <x-ui.chip :variant="$variant" :size="$size" :href="filled($href) ? $href : null" {{ $attributes }}>
            {{ $slot }}
            @if (filled($count))
                <span class="ui-chip-count">{{ $countText }}</span>
            @endif
        </x-ui.chip>
    @endif
</li>
