{{--
    Kontrol paneli liste bileşeni (bkz. App\Filament\Widgets\Dashboard\MetricTableWidget).
    Durumlar: hata ve boş durum `role="status"` ile okuyucuya duyurulur; bayat veri tabloyla birlikte uyarıyla gösterilir.
--}}
<x-filament-widgets::widget>
    <x-filament::section :heading="$heading" :icon="$icon" compact>
        @if ($viewAllUrl)
            <x-slot name="afterHeader">
                <x-filament::link :href="$viewAllUrl" size="sm" wire:navigate>{{ __('dashboard_widgets.view_all') }}</x-filament::link>
            </x-slot>
        @endif

        @if ($state === \App\Filament\Widgets\Dashboard\Support\WidgetState::Error)
            <div role="status" class="flex items-start gap-3 py-4 text-sm text-danger-600 dark:text-danger-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" class="size-5 shrink-0" />
                <div>
                    <p class="font-medium">{{ __('dashboard_widgets.state.error_heading') }}</p>
                    <p class="text-gray-500 dark:text-gray-400">{{ __('dashboard_widgets.state.error_description') }}</p>
                </div>
            </div>
        @elseif ($state === \App\Filament\Widgets\Dashboard\Support\WidgetState::Empty)
            <div role="status" class="flex items-start gap-3 py-4 text-sm text-gray-500 dark:text-gray-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedInbox" class="size-5 shrink-0" />
                <p class="font-medium">{{ $emptyHeading }}</p>
            </div>
        @else
            @if ($state === \App\Filament\Widgets\Dashboard\Support\WidgetState::Stale)
                <p role="status" class="mb-2 flex items-center gap-2 text-xs text-warning-600 dark:text-warning-400">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedClock" class="size-4 shrink-0" />
                    {{ __('dashboard_widgets.state.stale', ['age' => $asOf->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, parts: 1)]) }}
                </p>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
                    <caption class="sr-only">{{ $heading }}</caption>
                    <thead>
                        <tr>
                            @foreach ($columns as $label)
                                <th scope="col" class="px-2 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            <tr wire:key="row-{{ $loop->index }}">
                                @foreach ($columns as $key => $label)
                                    <td class="px-2 py-2 text-gray-950 dark:text-white">
                                        @if ($loop->first && $row['url'])
                                            <a href="{{ $row['url'] }}" wire:navigate class="font-medium text-primary-600 hover:underline dark:text-primary-400">{{ $row['cells'][$key] ?? '' }}</a>
                                        @else
                                            {{ $row['cells'][$key] ?? '' }}
                                        @endif
                                        @if ($loop->last && isset($row['badge']))
                                            <x-filament::badge :color="$row['badge']['color']" size="sm">{{ $row['badge']['label'] }}</x-filament::badge>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
