{{--
    Çağrı kutusu: editoryal not/ipucu bloğu (sol vurgu çizgili). Props:
        variant  default | info | success | warning | destructive
        title    kalın başlık (tür adı ekran okuyucuya her durumda önek olarak okunur)
        icon     varsayılan ikonu ezer (Heroicons adı); false ise ikon yok
    Uyarıdan (alert) farkı: içerik akışının parçasıdır, anlık duyuru değildir; adsız `complementary` işaret noktası üretmemek için <div role="note"> olarak yazılır.
--}}
@use('App\Support\DesignSystem\DataVariants')
@use('App\Support\DesignSystem\StatusVariants')

@props([
    'variant' => 'default',
    'title' => null,
    'icon' => null,
])

@php
    $variant = DataVariants::for('callout')->variant($variant);
    $prefix = StatusVariants::prefix($variant) ?? __('ds_data.callout_note');
    $iconName = $icon === false ? null : ($icon ?? StatusVariants::icon($variant, 'pencil-square'));
@endphp

<div {{ $attributes->merge(['class' => 'ui-callout', 'data-variant' => $variant, 'role' => 'note']) }}>
    @if ($iconName)
        <x-ui.icon :name="$iconName" class="ui-callout-icon" />
    @endif
    <div class="ui-callout-body">
        <span class="ui-sr-only">{{ __('ds_data.labeled', ['label' => $prefix]) }}</span>
        @if (filled($title))
            <p class="ui-callout-title">{{ $title }}</p>
        @endif
        <div class="ui-callout-content">{{ $slot }}</div>
    </div>
</div>
