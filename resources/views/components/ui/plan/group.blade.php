{{--
    Plan kabı. Props: layout  card (yan yana kart ızgarası; `ul`) | row (çerçeveli alt alta satırlar)
--}}
@use('App\Support\DesignSystem\DataVariants')

@props(['layout' => 'card'])

@php
    $layout = DataVariants::option('plan.group.layout', $layout);
    $tag = $layout === 'card' ? 'ul' : 'div';
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-plan-group', 'data-layout' => $layout]) }}>{{ $slot }}</{{ $tag }}>
