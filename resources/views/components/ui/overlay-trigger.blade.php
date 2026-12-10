{{--
    Katman tetikleyicisi: dialog/sheet/alert-dialog/popover açan gerçek <button>.
    Kullanım:  <x-ui.overlay-trigger for="kayit-penceresi" variant="outline" size="sm">Aç</x-ui.overlay-trigger>
    Props:     for      Hedef katmanın id değeri (zorunlu)
               type     dialog (varsayılan; commandfor + show-modal, eski tarayıcıda Alpine tamamlar) | popover (basit panel; gelişmiş
                        popover için <x-ui.popover> kullanın)
               variant  null (çıplak) | <x-ui.button> varyantları (düğme görünümü; tek kaynak: App\Support\DesignSystem\ButtonStyle)
               size     <x-ui.button> boyutları (ButtonStyle::SIZES; yalnız variant verilince etkilidir); yalnız ikonlu boyutta `aria-label` zorunlu
--}}
@props([
    'for',
    'type' => 'dialog',
    'variant' => null,
    'size' => 'md',
])

@php
    $isPopover = \App\Support\DesignSystem\OverlayStyle::triggerType($type) === 'popover';
    // Düğme görünümü doğrulaması <x-ui.button> ve floating/trigger ile aynı sınıftan gelir (tek sözleşme: ButtonStyle).
    $variant = \App\Support\DesignSystem\ButtonStyle::variantOrNull($variant);
    $size = \App\Support\DesignSystem\ButtonStyle::size($size);

    if ($variant !== null) {
        \App\Support\DesignSystem\ButtonStyle::requireAccessibleName('x-ui.overlay-trigger', $size, $attributes->get('aria-label'), strip_tags((string) $slot));
    }
@endphp

<button
    type="button"
    @if ($isPopover)
        popovertarget="{{ $for }}"
        aria-haspopup="true"
    @else
        commandfor="{{ $for }}"
        command="show-modal"
        aria-haspopup="dialog"
    @endif
    aria-controls="{{ $for }}"
    {{ $attributes->class(['ui-trigger', 'hit-area', \App\Support\DesignSystem\ButtonStyle::CLASSES => $variant !== null]) }}
    @if ($variant !== null) data-variant="{{ $variant }}" data-size="{{ $size }}" @endif
>{{ $slot }}</button>
