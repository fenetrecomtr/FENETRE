{{--
    Command palette öğesi: bağlantı (role="option"); odak palette ok tuşlarıyla aria-activedescendant üzerinden yönetilir.
    Props: href (zorunlu), icon (Heroicons adı), hint (sağda silik metin)
--}}
@props([
    'href',
    'icon' => null,
    'hint' => null,
])

<a role="option" href="{{ \App\Support\DesignSystem\SafeHref::clean($href) }}" tabindex="-1" {{ $attributes->class(['ui-command-item']) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="md" class="ui-command-item-icon" />
    @endif
    <span class="ui-command-item-main"><span class="ui-command-item-title">{{ $slot }}</span></span>
    @if ($hint)
        <span class="ui-command-item-type">{{ $hint }}</span>
    @endif
</a>
