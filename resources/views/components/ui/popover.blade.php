{{--
    Popover: tetikleyiciye bağlı, zengin içerikli yüzen panel. Yerel Popover API (popover="auto"):
    dış tıklama/Esc ile kapanır, geri odak ve üst katman tarayıcıdan gelir; JS'siz çalışır.
    JS iyileştirmesi: açılınca odak ilk denetime (yoksa panele) gider; odak tetikleyici ve panelden çıkınca panel kapanır.
    Kullanım:  <x-ui.popover id="bilgi" placement="bottom-start" variant="outline" size="sm" chevron>
                   <x-slot:trigger>Ayrıntılar</x-slot:trigger>
                   Panel içeriği
               </x-ui.popover>
    Props:     id         zorunlu
               placement  bottom-start (varsayılan) | bottom-end | bottom | top-start | top-end | top | right | left
               label      TETİKLEYİCİNİN erişilebilir adı (aria-label); yalnız ikonlu tetikleyicide verilir. Panel her zaman
                          tetikleyiciden adlandırılır (aria-labelledby). Dropdown menü ile aynı anlam.
               variant    tetikleyici görünümü: null (çıplak) | default | secondary | outline | ghost | destructive | link
               size       sm | md | lg | icon | icon-sm | icon-lg (variant verilince)
               chevron    true ise tetikleyiciye aşağı ok eklenir
    Slotlar:   trigger (zorunlu; slot nitelikleri düğmeye geçer), varsayılan = panel içeriği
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
    $placement = \App\Support\DesignSystem\OverlayStyle::floatingPlacement('x-ui.popover', $placement);
@endphp

<div {{ $attributes->class(['ui-popover']) }} x-data="uiPopover">
    <x-ui.floating.trigger
        :id="$triggerId"
        :target="$id"
        popup="dialog"
        base="ui-popover-trigger"
        :variant="$variant"
        :size="$size"
        :chevron="$chevron"
        :label="$label"
        :extra="$triggerAttributes"
    >{{ $trigger }}</x-ui.floating.trigger>

    <div
        id="{{ $id }}"
        popover="auto"
        role="dialog"
        class="ui-floating ui-popover-panel"
        data-placement="{{ $placement }}"
        aria-labelledby="{{ $triggerId }}"
    >{{ $slot }}</div>
</div>
