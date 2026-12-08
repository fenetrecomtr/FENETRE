{{-- Command palette öğe grubu: başlıklı, role="group" kapsayıcı. Props: heading (grup başlığı). --}}
@props([
    'heading' => null,
])

<div role="group" @if ($heading) aria-label="{{ $heading }}" @endif {{ $attributes->class(['ui-command-group']) }}>
    @if ($heading)
        <p class="ui-command-group-heading" aria-hidden="true">{{ $heading }}</p>
    @endif
    {{ $slot }}
</div>
