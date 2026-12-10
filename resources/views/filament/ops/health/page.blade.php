{{-- Sistem sağlığı: genel durum, denetim kartları ve son 24 saatlik çizelge. Renk tek başına anlam taşımaz (ikon + metin da vardır). --}}
<x-filament-panels::page>
    <div wire:poll.30s class="space-y-6">
        @php($overall = $this->overall())
        @php($timeline = $this->timeline())

        <section class="flex items-center gap-3 border border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900" aria-live="polite">
            <span class="size-3 shrink-0 rounded-full {{ $overall->dotClass() }}" aria-hidden="true"></span>
            <x-filament::icon :icon="$overall->getIcon()" class="size-6 shrink-0 text-gray-500" />
            <div>
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ __('ops_panel.health.overall') }}</div>
                <div class="text-lg font-semibold text-gray-950 dark:text-white" data-health-overall="{{ $overall->value }}">{{ $overall->getLabel() }}</div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->cards() as $card)
                @php($result = $card['result'])
                @php($status = $result?->status ?? \App\Services\Ops\Health\HealthStatus::Unknown)
                <article class="border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900" data-check="{{ $card['key']->value }}" data-status="{{ $result ? $status->value : 'pending' }}">
                    <header class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $card['key']->label() }}</h3>
                        <span class="inline-flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-300">
                            <span class="size-2.5 rounded-full {{ $status->dotClass() }}" aria-hidden="true"></span>
                            <x-filament::icon :icon="$status->getIcon()" class="size-4" />
                            {{ $result ? $status->getLabel() : __('ops_panel.health.not_checked') }}
                        </span>
                    </header>

                    @if ($result)
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $result->message() }}</p>

                        @if ($rows = $this->metricRows($result->metrics ?? []))
                            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                                @foreach ($rows as $row)
                                    <dt class="text-gray-500 dark:text-gray-400">{{ $row['label'] }}</dt>
                                    <dd class="font-mono text-gray-950 dark:text-white">{{ $row['value'] }}</dd>
                                @endforeach
                            </dl>
                        @endif

                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">{{ __('ops_panel.health.checked_at', ['time' => $result->checked_at->diffForHumans()]) }}</p>
                    @endif

                    <div class="mt-3 flex gap-px" role="list" aria-label="{{ __('ops_panel.health.timeline_label', ['check' => $card['key']->label()]) }}">
                        @foreach ($timeline[$card['key']->value] as $slot)
                            @php($sliceLabel = $slot?->getLabel() ?? __('ops_panel.health.not_checked'))
                            <span role="listitem" class="h-3 flex-1 {{ $slot?->dotClass() ?? 'bg-gray-200 dark:bg-white/10' }}" title="{{ $sliceLabel }}" aria-label="{{ $sliceLabel }}"></span>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
