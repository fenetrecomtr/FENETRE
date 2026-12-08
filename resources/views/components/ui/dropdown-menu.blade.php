{{--
    Dropdown menu: eylem listesi açan menü (role="menu"). Yerel Popover API; JS yoksa öğeler Tab ile gezilir,
    JS ile ok tuşları, Home/End, harfle arama ve ilk öğeye odak eklenir (APG menu button deseni).
    Kullanım:  <x-ui.dropdown-menu id="hesap" placement="bottom-end" variant="ghost" size="sm" chevron>
                   <x-slot:trigger>Hesap</x-slot:trigger>
                   <x-ui.dropdown-label>Hesap</x-ui.dropdown-label>
                   <x-ui.dropdown-item href="/profil" icon="user">Profil</x-ui.dropdown-item>
                   <x-ui.dropdown-separator />
                   <x-ui.dropdown-item variant="destructive" type="submit" form="cikis">Çıkış</x-ui.dropdown-item>
               </x-ui.dropdown-menu>
    Props:     id (zorunlu), placement, label, variant, size, chevron: <x-ui.popover> ile aynıdır (aynı tetikleyici bileşeni).
               Yalnız ikonlu tetikleyicide `label` verilmelidir (aria-label).
--}}
@props([
    'id',
    'placement' => 'bottom-start',
    'label' => null,
    'variant' => null,
    'size' => 'md',
    'chevron' => false,
])

@php
    $triggerId = $id.'-trigger';
    $triggerAttributes = $trigger->attributes->getAttributes();
    $placement = \App\Support\DesignSystem\OverlayStyle::floatingPlacement('x-ui.dropdown-menu', $placement);
@endphp

<div {{ $attributes->class(['ui-dropdown']) }} x-data="uiMenu">
    <x-ui.floating.trigger
        :id="$triggerId"
        :target="$id"
        popup="menu"
        base="ui-dropdown-trigger"
        :variant="$variant"
        :size="$size"
        :chevron="$chevron"
        :label="$label"
        :extra="$triggerAttributes"
    >{{ $trigger }}</x-ui.floating.trigger>

    <div
        id="{{ $id }}"
        popover="auto"
        role="menu"
        class="ui-floating ui-menu"
        data-placement="{{ $placement }}"
        aria-labelledby="{{ $triggerId }}"
    >{{ $slot }}</div>
</div>
