{{--
    Akordeon maddesi: <details> + <summary>. Props:
        title  başlık metni (zorunlu)
        open   başlangıçta açık mı
        icon   başlık başında Heroicons adı
        as     başlığı belge anahattına katan etiket (h2-h6); verilmezse düz metin
--}}
@use('App\Support\DesignSystem\DataVariants')

@aware(['group' => null])

@props([
    'title',
    'open' => false,
    'icon' => null,
    'as' => null,
])

@php
    $heading = DataVariants::optionOrNull('accordion.item.as', $as);
@endphp

<details {{ $attributes->merge(['class' => 'ui-accordion-item', 'name' => $group]) }} @if ($open) open @endif>
    <summary class="ui-accordion-trigger chrome">
        @if (filled($icon))
            <x-ui.icon :name="$icon" class="ui-accordion-icon" />
        @endif
        @if ($heading)
            <{{ $heading }} class="ui-accordion-title">{{ $title }}</{{ $heading }}>
        @else
            <span class="ui-accordion-title">{{ $title }}</span>
        @endif
        <x-ui.icon name="chevron-down" size="sm" class="ui-accordion-chevron" />
    </summary>
    <div class="ui-accordion-panel">{{ $slot }}</div>
</details>
