{{--
    Sekme başlığı: radyo düğmesi + etiket (etiketin içindeki gövde `span` JS ile `role="tab"` alır; etiket ARIA rolü taşıyamaz). Props: tab (zorunlu; panelin `tab` değeriyle eşleşir), icon (Heroicons adı), count (etiket yanında soluk sayaç; yerel biçimlenir),
    disabled (sekme seçilemez; ok tuşları atlar, ekran okuyucuya `aria-disabled` bildirilir).
    Kimlikler: {name}-tab-{tab}.
--}}
@aware(['name', 'value' => null])

@use('Illuminate\Support\Number')

@props([
    'tab',
    'icon' => null,
    'count' => null,
    'disabled' => false,
])

@php
    $selected = $value !== null && $value === $tab;
    $id = $name.'-tab-'.$tab;
@endphp

<input type="radio" class="ui-tabs-radio ui-sr-only" name="{{ $name }}" id="{{ $id }}" value="{{ $tab }}" @if ($selected && ! $disabled) checked @endif @if ($disabled) disabled @endif data-panel="{{ $name }}-panel-{{ $tab }}">
<label {{ $attributes->merge(['class' => 'ui-tabs-trigger chrome hit-area']) }} for="{{ $id }}" id="{{ $id }}-label">
    <span class="ui-tabs-trigger-body" @if ($disabled) aria-disabled="true" @endif>
        @if (filled($icon))
            <x-ui.icon :name="$icon" size="sm" />
        @endif
        <span>{{ $slot }}</span>
        @if ($count !== null)
            <span class="ui-chip-count">{{ Number::format((int) $count, locale: app()->getLocale()) }}</span>
        @endif
    </span>
</label>
