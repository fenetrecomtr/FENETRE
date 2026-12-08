{{--
    Yüzen panel tetikleyicisi: popover ve dropdown menünün ORTAK düğmesi (tek kaynak). Yerel Popover API çağrısı
    (`popovertarget`); `aria-expanded` SSR'da yazılmaz — JS (bindFloating) ve tarayıcı gerçek duruma göre yönetir.
    Doğrudan kullanılmaz; <x-ui.popover> ve <x-ui.dropdown-menu> içinden çağrılır.
    Props:     id        düğme id değeri (zorunlu)
               target    açtığı panelin id değeri (zorunlu)
               popup     panel türü: dialog (popover) | menu (dropdown) — aria-haspopup
               base      kök sınıf: ui-popover-trigger | ui-dropdown-trigger (JS bu sınıfla bulur)
               variant   null (çıplak) | <x-ui.button> varyantları (tek kaynak: App\Support\DesignSystem\ButtonStyle)
               size      <x-ui.button> boyutları (ButtonStyle::SIZES; yalnız variant verilince etkilidir)
               chevron   true ise aşağı ok eklenir
               label     erişilebilir ad (aria-label); yalnız ikonlu tetikleyicide zorunludur
               extra     çağıranın slot niteliklerinin dizisi (class dahil) — düğmeye eklenir
--}}
@props([
    'id',
    'target',
    'popup' => 'dialog',
    'base' => 'ui-popover-trigger',
    'variant' => null,
    'size' => 'md',
    'chevron' => false,
    'label' => null,
    'extra' => [],
])

@php
    $popup = \App\Support\DesignSystem\OverlayStyle::popup($popup);
    $variant = \App\Support\DesignSystem\ButtonStyle::variantOrNull($variant);
    $size = \App\Support\DesignSystem\ButtonStyle::size($size);

    if ($variant !== null) {
        \App\Support\DesignSystem\ButtonStyle::requireAccessibleName('x-ui.floating.trigger', $size, $label ?? ($extra['aria-label'] ?? null) ?? $attributes->get('aria-label'), strip_tags((string) $slot));
    }
@endphp

<button
    type="button"
    id="{{ $id }}"
    popovertarget="{{ $target }}"
    aria-haspopup="{{ $popup }}"
    aria-controls="{{ $target }}"
    @if ($label) aria-label="{{ $label }}" @endif
    {{ $attributes->merge($extra)->class([$base, 'hit-area', \App\Support\DesignSystem\ButtonStyle::CLASSES => $variant !== null]) }}
    @if ($variant !== null) data-variant="{{ $variant }}" data-size="{{ $size }}" @endif
>
    {{ $slot }}
    @if ($chevron)
        <x-ui.icon name="chevron-down" size="sm" class="ui-floating-chevron" />
    @endif
</button>
