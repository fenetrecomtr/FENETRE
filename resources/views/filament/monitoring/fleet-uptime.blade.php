{{-- Tüm kurulumların 30 günlük ortalama uptime'ı ve en düşük uptime'lı kurulumlar. --}}
@php($summary = $this->summary())
<x-filament-widgets::widget>
    <x-filament::section :heading="__('monitoring_panel.widgets.fleet_heading')" :description="__('monitoring_panel.widgets.fleet_description')">
        <div wire:poll.60s>
            @if ($summary['average'] === null)
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_panel.empty.fleet') }}</p>
            @else
                <div class="text-3xl font-semibold text-gray-950 dark:text-white">{{ \Illuminate\Support\Number::percentage((float) $summary['average'], maxPrecision: 1, locale: app()->getLocale()) }}</div>
                <h3 class="mb-2 mt-4 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('monitoring_panel.widgets.fleet_worst') }}</h3>
                <ul class="divide-y divide-gray-100 dark:divide-white/10" role="list">
                    @foreach ($summary['worst'] as $row)
                        <li class="flex items-center justify-between py-2 text-sm">
                            <a href="{{ $row['url'] }}" wire:navigate class="text-gray-950 hover:underline dark:text-white">{{ $row['label'] }}</a>
                            <span class="font-mono text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Number::percentage((float) $row['uptime'], maxPrecision: 1, locale: app()->getLocale()) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
