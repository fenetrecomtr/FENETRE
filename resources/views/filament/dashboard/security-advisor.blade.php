{{--
    Güvenlik danışmanı (bkz. App\Filament\Widgets\Dashboard\SecurityAdvisorWidget).
    Her uyarı önem düzeyini yalnız renkle değil metin etiketiyle de bildirir (erişilebilirlik).
--}}
@php
    use App\Filament\Widgets\Dashboard\Support\WidgetState;
    use App\Support\Dashboard\Security\AlertSeverity;
@endphp

<x-filament-widgets::widget>
    <x-filament::section :heading="__('dashboard_widgets.security.heading')" :description="__('dashboard_widgets.security.description')" :icon="\Filament\Support\Icons\Heroicon::OutlinedShieldCheck" compact>
        @if ($state === WidgetState::Error)
            <p role="status" class="flex items-center gap-2 text-sm text-danger-600 dark:text-danger-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" class="size-5 shrink-0" />
                {{ __('dashboard_widgets.state.error_description') }}
            </p>
        @elseif ($state === WidgetState::Empty)
            <p role="status" class="flex items-center gap-2 text-sm text-success-600 dark:text-success-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" class="size-5 shrink-0" />
                {{ __('dashboard_widgets.security.all_clear') }}
            </p>
        @else
            @if ($state === WidgetState::Stale)
                <p role="status" class="mb-2 text-xs text-warning-600 dark:text-warning-400">{{ __('dashboard_widgets.state.stale', ['age' => $asOf->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, parts: 1)]) }}</p>
            @endif

            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($alerts as $alert)
                    @php
                        $severity = $alert->severityLevel();
                        $color = match ($severity) {
                            AlertSeverity::Critical => 'danger',
                            AlertSeverity::Warning => 'warning',
                            AlertSeverity::Info => 'info',
                        };
                    @endphp
                    <li wire:key="alert-{{ $alert->key }}" class="flex flex-wrap items-center gap-3 py-2">
                        <x-filament::badge :color="$color" size="sm">{{ __('dashboard_widgets.security.severity.'.$severity->value) }}</x-filament::badge>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium text-gray-950 dark:text-white">{{ $alert->title() }}</p>
                            <p class="text-gray-500 dark:text-gray-400">{{ $alert->message() }}</p>
                        </div>
                        @if ($alert->url)
                            <x-filament::link :href="$alert->url" size="sm" wire:navigate>{{ __('dashboard_widgets.security.review') }}</x-filament::link>
                        @endif
                        @if ($canSnooze)
                            <x-filament::button color="gray" size="xs" wire:click="snooze('{{ $alert->key }}')">{{ __('dashboard_widgets.security.snooze', ['hours' => $snoozeHours]) }}</x-filament::button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
