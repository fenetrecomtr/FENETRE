{{-- Kurulum durumu şeridi (bkz. App\Filament\Widgets\Dashboard\InstallationHealth). --}}
@php
    use App\Filament\Widgets\Dashboard\Support\WidgetState;
@endphp

<x-filament-widgets::widget>
    <x-filament::section :heading="__('dashboard_widgets.installations.heading')" :description="__('dashboard_widgets.installations.description')" :icon="\Filament\Support\Icons\Heroicon::OutlinedServerStack" compact>
        @if ($state === WidgetState::Error)
            <p role="status" class="flex items-center gap-2 text-sm text-danger-600 dark:text-danger-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" class="size-5 shrink-0" />
                {{ __('dashboard_widgets.state.error_description') }}
            </p>
        @elseif ($state === WidgetState::Empty)
            <p role="status" class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedInbox" class="size-5 shrink-0" />
                {{ __('dashboard_widgets.installations.empty') }}
            </p>
        @else
            @if ($state === WidgetState::Stale)
                <p role="status" class="mb-2 text-xs text-warning-600 dark:text-warning-400">{{ __('dashboard_widgets.state.stale', ['age' => $asOf->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, parts: 1)]) }}</p>
            @endif

            <dl class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                @foreach ($cells as $cell)
                    <div class="flex items-center gap-3 border border-gray-200 px-4 py-3 dark:border-white/10" data-status="{{ $cell['key'] }}">
                        <span class="size-2.5 shrink-0 rounded-full {{ $cell['dot'] }}" aria-hidden="true"></span>
                        {{-- Kaynak sırası terim -> değer (tanım listesi anlamı); görsel sıra değer üstte, etiket altta kalır. --}}
                        <div class="flex flex-col-reverse">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $cell['label'] }}</dt>
                            <dd class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $cell['value'] ?? '—' }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>

            @if ($staleHeartbeats !== null && $staleHeartbeats > 0)
                <p class="mt-3 text-xs text-warning-600 dark:text-warning-400">{{ trans_choice('dashboard_widgets.installations.stale_heartbeats', $staleHeartbeats) }}</p>
            @endif
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
