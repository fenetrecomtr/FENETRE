{{-- Müşteri bilgi listesi: her kurulum için izleme durumu rozeti (renk + ikon + metin) ve izleyiciye bağlantı. Veri: $installations (bkz. CustomerHealth::installationBadges). --}}
@if ($installations === [])
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_panel.empty.customer_installations') }}</p>
@else
    <ul class="flex flex-wrap gap-2" role="list">
        @foreach ($installations as $installation)
            @php($monitor = $installation['monitor'])
            <li>
                @if ($installation['watchUrl'])
                    <a href="{{ $installation['watchUrl'] }}" class="inline-flex items-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600" title="{{ __('monitoring_panel.customer.watch') }}">
                        <x-filament::badge :color="$monitor->state->getColor()" :icon="$monitor->state->getIcon()">{{ $monitor->state->getLabel() }}</x-filament::badge>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $installation['label'] }}</span>
                    </a>
                @else
                    <span class="inline-flex items-center gap-2">
                        <x-filament::badge color="gray">{{ $monitor?->state->getLabel() ?? __('monitoring_panel.customer.not_monitored') }}</x-filament::badge>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $installation['label'] }}</span>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
