{{-- Canlı durum panosu. `monitoringLive` Alpine bileşeni Reverb sinyalinde ve bağlantı kopukken yoklamayla yeniler. --}}
<div x-data="monitoringLive" class="space-y-6" data-live-board data-poll-fallback-ms="{{ $pollSeconds * 1000 }}">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_status.panel.live.description') }}</p>

        <span class="inline-flex items-center gap-2 text-sm" role="status" aria-live="polite" data-live-connection x-bind:data-state="state">
            <span class="size-2.5 rounded-full" x-bind:class="state === 'connected' ? 'bg-success-500' : 'bg-gray-400'"></span>
            <span x-show="state === 'connected'">{{ __('monitoring_status.panel.live.connected') }}</span>
            <span x-show="state !== 'connected'" x-cloak>{{ __('monitoring_status.panel.live.polling', ['seconds' => $pollSeconds]) }}</span>
        </span>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8" role="list" aria-label="{{ __('monitoring_status.panel.live.strip_label') }}">
        @foreach (\App\Enums\Monitoring\HealthState::cases() as $state)
            <div role="listitem" class="flex items-center gap-3 border border-gray-200 px-4 py-3 dark:border-white/10" data-live-count="{{ $state->value }}">
                <span class="size-2.5 shrink-0 rounded-full {{ $state->dotClass() }}"></span>
                <div>
                    <div class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $counts[$state->value] }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $state->getLabel() }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-filament::section :heading="__('monitoring_status.panel.live.attention')" :description="__('monitoring_status.panel.live.open_incidents', ['count' => $openIncidents])">
            @forelse ($attention as $monitor)
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-2 last:border-0 dark:border-white/5" data-live-attention>
                    <div class="min-w-0">
                        <div class="truncate font-medium text-gray-950 dark:text-white">{{ $monitor->installation?->label }}</div>
                        <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $monitor->installation?->customer?->name }}</div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $monitor->state_since?->diffForHumans(short: true) }}</span>
                        <x-filament::badge :color="$monitor->state->getColor()" :icon="$monitor->state->getIcon()">{{ $monitor->state->getLabel() }}</x-filament::badge>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_status.panel.live.all_clear') }}</p>
            @endforelse
        </x-filament::section>

        <x-filament::section :heading="__('monitoring_status.panel.live.feed')">
            @forelse ($feed as $change)
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-2 last:border-0 dark:border-white/5" data-live-feed-item>
                    <div class="min-w-0">
                        <div class="truncate font-medium text-gray-950 dark:text-white">{{ $change->monitor?->installation?->label }}</div>
                        <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $change->reason->getLabel() }}</div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $change->changed_at->diffForHumans(short: true) }}</span>
                        @if ($change->from_state)
                            <x-filament::badge size="sm" :color="$change->from_state->getColor()">{{ $change->from_state->getLabel() }}</x-filament::badge>
                            <x-filament::icon icon="heroicon-o-arrow-right" class="size-4 text-gray-400" />
                        @endif
                        <x-filament::badge size="sm" :color="$change->to_state->getColor()">{{ $change->to_state->getLabel() }}</x-filament::badge>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_status.panel.live.feed_empty') }}</p>
            @endforelse
        </x-filament::section>
    </div>
</div>
