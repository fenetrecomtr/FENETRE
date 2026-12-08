{{--
    İkon + metin satırı: ikon ilk metin satırının ortasına oturur; boyut tek düğmeden (`size`) gelir, metin ve ikon birlikte değişir.
    Kullanım: <x-ui.icon-line icon="check" size="sm" tone="success" as="li">Metin</x-ui.icon-line>
    Props: icon  Heroicons adı (zorunlu)
           size  sm (küçük metin + küçük ikon) | md (varsayılan; gövde metni + orta ikon)
           tone  ikon rengi: success | muted | (varsayılan: metin rengi)
           as    kök öğe: div (varsayılan) | li (liste içinde)
    Stil: `resources/css/ds/components/patterns.css` (`ui-icon-row`, `ui-icon-line`).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props(['icon', 'size' => 'md', 'tone' => null, 'as' => 'div'])

@php
    $size = PrimitiveVariants::for('icon-line')->size($size);
    $tone = PrimitiveVariants::optionOrNull('icon-line.tone', $tone);
    $tag = PrimitiveVariants::option('icon-line.as', $as);
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-icon-row', 'data-size' => $size, 'data-tone' => $tone]) }}>
    {{-- Küçük satırda ikon hizası küçük metin satır yüksekliğini okur (`data-text`); orta satırda nitelik hiç yazılmaz. --}}
    @if ($size === 'sm')
        <x-ui.icon :name="$icon" size="sm" class="ui-icon-line" data-text="sm" />
    @else
        <x-ui.icon :name="$icon" size="md" class="ui-icon-line" />
    @endif
    <div class="ui-icon-row-body">{{ $slot }}</div>
</{{ $tag }}>
