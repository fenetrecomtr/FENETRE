{{--
    Durum çizelgesi: 90 günlük çubuk dizisi + 24 saatlik şerit. Her hücre; arka plan rengi, desen ve metinsel
    aria-label taşır. Veri olmayan dilim nötr gridir.
--}}
@php
    use App\Filament\Resources\Monitoring\Support\StatePresentation;

    $timelines = $this->timelines();
    $cell = function (array $slot, string $format): array {
        $state = $slot['state'];
        $label = $slot['start']->isoFormat($format).': '.($state?->getLabel() ?? __('monitoring_panel.widgets.no_data'));

        if (($slot['uptime'] ?? null) !== null) {
            $label .= ', '.__('monitoring_panel.widgets.uptime_value', ['value' => $slot['uptime']]);
        }

        if ($slot['changes'] > 0) {
            $label .= ', '.__('monitoring_panel.widgets.changes_count', ['count' => $slot['changes']]);
        }

        return [
            'label' => $label,
            'class' => StatePresentation::cellClass($state),
            'style' => StatePresentation::pattern($state) ? 'background-image: '.StatePresentation::pattern($state) : '',
        ];
    };
@endphp

<x-filament-widgets::widget>
    <x-filament::section :heading="__('monitoring_panel.widgets.timeline_heading')" :description="__('monitoring_panel.widgets.timeline_description')">
        <div class="space-y-6">
            <div>
                <h3 class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('monitoring_panel.widgets.last_90_days') }}</h3>
                <ul class="flex h-10 gap-px" role="list" aria-label="{{ __('monitoring_panel.widgets.last_90_days') }}">
                    @foreach ($timelines['days'] as $slot)
                        @php($data = $cell($slot, 'LL'))
                        <li class="h-full min-w-0 flex-1 {{ $data['class'] }}" style="{{ $data['style'] }}" title="{{ $data['label'] }}" aria-label="{{ $data['label'] }}" tabindex="0"></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('monitoring_panel.widgets.last_24_hours') }}</h3>
                <ul class="flex h-6 gap-px" role="list" aria-label="{{ __('monitoring_panel.widgets.last_24_hours') }}">
                    @foreach ($timelines['hours'] as $slot)
                        @php($data = $cell($slot, 'D MMM HH:mm'))
                        <li class="h-full min-w-0 flex-1 {{ $data['class'] }}" style="{{ $data['style'] }}" title="{{ $data['label'] }}" aria-label="{{ $data['label'] }}" tabindex="0"></li>
                    @endforeach
                </ul>
            </div>

            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-600 dark:text-gray-400">
                @foreach ([\App\Enums\Monitoring\HealthState::Up, \App\Enums\Monitoring\HealthState::Degraded, \App\Enums\Monitoring\HealthState::Down, \App\Enums\Monitoring\HealthState::Stale, \App\Enums\Monitoring\HealthState::Flapping] as $state)
                    <div class="flex items-center gap-2">
                        <dt class="size-3 {{ $state->dotClass() }}" style="{{ StatePresentation::pattern($state) ? 'background-image: '.StatePresentation::pattern($state) : '' }}" aria-hidden="true"></dt>
                        <dd>{{ $state->getLabel() }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
