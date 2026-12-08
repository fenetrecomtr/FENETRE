{{--
    Zaman çizelgesi maddesi. Props:
        title        olay başlığı (zorunlu)
        description  açıklama
        time         görünen zaman metni; `datetime` verilirse <time> öğesi olur
        datetime     makine okunur zaman (ISO 8601)
        status       complete | current | upcoming | default (işaret rengi; ekran okuyucuya metin olarak da bildirilir)
        icon         Heroicons adı (listenin variant="icon" kipinde işaretin içinde görünür; diğer kiplerde CSS gizler)
--}}

@use('App\Support\DesignSystem\DataVariants')

@props([
    'title',
    'description' => null,
    'time' => null,
    'datetime' => null,
    'status' => 'default',
    'icon' => null,
])

@php
    $status = DataVariants::option('timeline.item.status', $status);
    $statusLabel = ['complete' => __('ds_data.step_complete'), 'current' => __('ds_data.step_current'), 'upcoming' => __('ds_data.step_upcoming')][$status] ?? null;
    $markerIcon = $icon ?? ($status === 'complete' ? 'check' : null);
@endphp

<li {{ $attributes->merge(['class' => 'ui-timeline-item', 'data-status' => $status, 'aria-current' => $status === 'current' ? 'step' : null]) }}>
    <span class="ui-timeline-marker" aria-hidden="true">
        @if ($markerIcon)
            <x-ui.icon :name="$markerIcon" size="sm" />
        @endif
    </span>
    <div class="ui-timeline-body">
        <p class="ui-timeline-title">{{ $title }}@if ($statusLabel)<span class="ui-sr-only">, {{ $statusLabel }}</span>@endif</p>
        @if (filled($time))
            @if (filled($datetime))
                <time class="ui-timeline-time" datetime="{{ $datetime }}">{{ $time }}</time>
            @else
                <span class="ui-timeline-time">{{ $time }}</span>
            @endif
        @endif
        @if (filled($description))
            <p class="ui-timeline-description">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
</li>
