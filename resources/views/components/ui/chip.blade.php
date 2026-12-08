{{--
    Çip: etiket, filtre seçeneği, kaldırılabilir seçim.
    Kullanım: <x-ui.chip>Etiket</x-ui.chip>                         salt gösterim (<span>)
              <x-ui.chip href="/filtre" :current="$aktif">Filtre</x-ui.chip>   bağlantı (<a>); current → aria-current
              <x-ui.chip :pressed="$secili" value="x">Seçenek</x-ui.chip>   açma/kapama düğmesi (<button aria-pressed>); Alpine `aria-pressed`i çevirir ve `chip-toggle` olayı yayar
              <x-ui.chip removable value="x">Etiket</x-ui.chip>       kaldırılabilir; Alpine ile öğeyi kaldırır ve `chip-remove` olayı yayar
    Props: variant outline (varsayılan) | soft; size sm 24px | md 28px; icon  başa Heroicons adı;
           href; pressed (null = düğme değil, true/false = aria-pressed); current; removable; removeHref  JS'siz kaldırma bağlantısı;
           value  `chip-remove` / `chip-toggle` olayına taşınan değer.
           removeHref verilmezse kaldırma düğmesi `hidden` gelir ve yalnız Alpine açılınca görünür (JS'siz ölü düğme olmaz).
           `pressed` çipi yalnız Alpine ile etkileşimlidir (JS'siz hâli yalnız sunucudan gelen durumu gösterir); JS'siz çalışması gereken
           süzgeç seçimi `href` + `current` ile kurulur.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'variant' => 'outline',
    'size' => 'md',
    'icon' => null,
    'href' => null,
    'pressed' => null,
    'current' => false,
    'removable' => false,
    'removeHref' => null,
    'value' => null,
])

@php
    $contract = PrimitiveVariants::for('chip');
    $variant = $contract->variant($variant);
    $size = $contract->size($size);
    $tag = $removable ? 'span' : ($href !== null ? 'a' : ($pressed !== null ? 'button' : 'span'));
    $interactive = $tag !== 'span';
    $text = \App\Support\DesignSystem\PlainText::of($slot);
@endphp

<{{ $tag }} {{ $attributes->merge([
    'class' => 'ui-chip'.($interactive ? ' chrome press hit-area' : ''),
    'data-variant' => $variant,
    'data-size' => $size,
    'href' => $tag === 'a' ? \App\Support\DesignSystem\SafeHref::clean($href) : null,
    'type' => $tag === 'button' ? 'button' : null,
    'aria-pressed' => $tag === 'button' ? ($pressed ? 'true' : 'false') : null,
    'aria-current' => $tag === 'a' && $current ? 'true' : null,
    'x-data' => $removable && ! $removeHref ? 'chip' : ($tag === 'button' ? 'chipToggle' : null),
    'x-on:click' => $tag === 'button' ? 'toggle' : null,
    'data-value' => $removable || $tag === 'button' ? $value : null,
]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="sm" />
    @endif
    {{ $slot }}
    @if ($removable)
        @if ($removeHref)
            <a class="ui-chip-remove hit-area" href="{{ \App\Support\DesignSystem\SafeHref::clean($removeHref) }}" aria-label="{{ __('ds_primitives.chip_remove', ['label' => $text]) }}">
                <x-ui.icon name="x-mark" size="sm" />
            </a>
        @else
            <button type="button" class="ui-chip-remove hit-area" aria-label="{{ __('ds_primitives.chip_remove', ['label' => $text]) }}" hidden x-ref="remove" x-on:click="remove">
                <x-ui.icon name="x-mark" size="sm" />
            </button>
        @endif
    @endif
</{{ $tag }}>
