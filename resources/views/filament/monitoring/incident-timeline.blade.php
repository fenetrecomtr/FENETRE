{{-- Olay zaman çizelgesi: durum değişimleri ve yönetici güncellemeleri, eskiden yeniye. --}}
@php
    use App\Filament\Resources\Monitoring\Support\IncidentTimeline;

    $entries = IncidentTimeline::for($getRecord());
@endphp

@if ($entries->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('monitoring_panel.empty.timeline') }}</p>
@else
    <ol class="relative space-y-4 border-s border-gray-200 ps-6 dark:border-white/10">
        @foreach ($entries as $entry)
            <li class="relative">
                <span class="absolute -start-[1.9rem] top-1 flex size-4 items-center justify-center rounded-full bg-white ring-2 ring-gray-300 dark:bg-gray-900 dark:ring-white/20" aria-hidden="true">
                    <x-filament::icon
                        :icon="$entry['type'] === 'state' ? \Filament\Support\Icons\Heroicon::OutlinedArrowsRightLeft : \Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftEllipsis"
                        class="size-2.5 text-gray-500"
                    />
                </span>
                <div class="flex flex-wrap items-baseline gap-x-3">
                    <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $entry['title'] }}</span>
                    <time datetime="{{ $entry['at']->toIso8601String() }}" class="text-xs text-gray-500 dark:text-gray-400">{{ $entry['at']->isoFormat('LLL') }}</time>
                    @if ($entry['author'])
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $entry['author'] }}</span>
                    @endif
                </div>
                @if ($entry['body'])
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ $entry['body'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
