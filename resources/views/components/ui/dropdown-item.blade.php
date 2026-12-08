{{--
    Menü öğesi (dropdown-menu içinde). href verilirse bağlantı, verilmezse <button> olur. Düğme varsayılanı type="button";
    form göndermek için çağıran `type="submit"` (ve gerekirse `form="id"`) verir — çağıranın değeri varsayılanı ezer.
    Devre dışı bağlantı href taşımaz (klavye ile de gidilemez) ve sekme sırasından çıkar.
    Props:     href, icon (Heroicons adı), variant (default | destructive), disabled, shortcut (sağda silik kısayol metni)
--}}
@props([
    'href' => null,
    'icon' => null,
    'variant' => 'default',
    'disabled' => false,
    'shortcut' => null,
])

@php
    $variant = \App\Support\DesignSystem\OverlayStyle::menuItem()->variant($variant);
    $isLink = $href !== null && $href !== '';
    $tag = $isLink ? 'a' : 'button';

    $defaults = ['role' => 'menuitem', 'data-variant' => $variant];

    if ($isLink) {
        $defaults['href'] = $disabled ? null : \App\Support\DesignSystem\SafeHref::clean($href);
    } else {
        $defaults['type'] = 'button';
        $defaults['disabled'] = $disabled ? true : null;
    }

    if ($disabled) {
        $defaults['aria-disabled'] = 'true';
        $defaults['tabindex'] = '-1';
    }
@endphp

<{{ $tag }} {{ $attributes->merge($defaults)->class(['ui-menu-item']) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="md" />
    @endif
    <span class="ui-menu-item-label">{{ $slot }}</span>
    @if ($shortcut)
        {{-- Bilerek x-ui.kbd değil: menüde kısayol çerçevesiz, silik metin ipucudur (çerçeveli tuş görünümü `ui-kbd` için ayrılmıştır). --}}
        <kbd class="ui-menu-item-shortcut">{{ $shortcut }}</kbd>
    @endif
</{{ $tag }}>
