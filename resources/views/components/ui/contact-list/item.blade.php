{{--
    İletişim satırı. Props: icon (Heroicons adı, zorunlu); label (zorunlu; `compact` listede yalnız ekran okuyucu için). Değer slot'tur.
--}}
@aware(['variant' => 'grid'])

@props(['icon', 'label'])

<div {{ $attributes->merge(['class' => 'ui-contact-item']) }}>
    <dt class="ui-contact-term">
        <x-ui.icon :name="$icon" size="sm" />
        @if ($variant === 'compact')
            <span class="ui-sr-only">{{ $label }}</span>
        @else
            <x-ui.text as="span" variant="small" tone="muted">{{ $label }}</x-ui.text>
        @endif
    </dt>
    <dd>{{ $slot }}</dd>
</div>
