{{--
    Girdi grubu: girdinin başına/sonuna metin, ikon ya da düğme ekler; tek çerçeve, odak halkası gruba biner.
    Kullanım: <x-ui.input-group>
                  <x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix>
                  <x-ui.input type="search" name="q" aria-label="Ara" />
                  <x-slot:suffix><x-ui.button size="sm" variant="ghost">Ara</x-ui.button></x-slot:suffix>
              </x-ui.input-group>
    Props: size sm 28px | md 32px | lg 36px; variant inline (varsayılan) | filled (ekler muted zeminli ve çizgili)
    Slotlar: prefix, suffix (ikisi de isteğe bağlı); varsayılan slot <x-ui.input> içerir. Düğme eklerinde size="sm" kullanın.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'size' => 'md',
    'variant' => 'inline',
])

<div {{ $attributes->merge(['class' => 'ui-input-group', 'data-size' => PrimitiveVariants::for('input-group')->size($size), 'data-variant' => PrimitiveVariants::for('input-group')->variant($variant)]) }}>
    @isset($prefix)
        <div class="ui-input-group-addon" data-align="start">{{ $prefix }}</div>
    @endisset
    {{ $slot }}
    @isset($suffix)
        <div class="ui-input-group-addon" data-align="end">{{ $suffix }}</div>
    @endisset
</div>
