{{-- Açık ve kabul edilmiş olaylar, geçen süreyle. --}}
@php($incidents = $this->incidents())
<x-filament-widgets::widget>
    <x-filament::section :heading="__('monitoring_panel.widgets.open_incidents_heading')">
        <div wire:poll.30s>
            @if ($incidents->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_panel.empty.open_incidents') }}</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10" role="list">
                    @foreach ($incidents as $incident)
                        <li class="flex items-center justify-between gap-3 py-2 text-sm">
                            <a href="{{ \App\Filament\Resources\Monitoring\Incidents\IncidentResource::getUrl('view', ['record' => $incident]) }}" wire:navigate class="text-gray-950 hover:underline dark:text-white">
                                {{ $incident->monitor?->installation?->label ?? $incident->public_id }}
                            </a>
                            <span class="flex items-center gap-2">
                                <x-filament::badge :color="$incident->peak_state->getColor()" :icon="$incident->peak_state->getIcon()">{{ $incident->peak_state->getLabel() }}</x-filament::badge>
                                <time datetime="{{ $incident->started_at->toIso8601String() }}" class="text-gray-500 dark:text-gray-400">{{ $incident->started_at->diffForHumans(short: true) }}</time>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $this->indexUrl() }}" wire:navigate class="mt-3 inline-block text-sm text-primary-600 hover:underline dark:text-primary-400">{{ __('monitoring_panel.widgets.all_incidents') }}</a>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
