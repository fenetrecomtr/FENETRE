{{-- Operatör kurulum rehberi: salt okunur; içerik OperatorGuide sınıfından gelir ve hiçbir ortam değeri göstermez. --}}
<x-filament-panels::page>
    <div class="space-y-6" data-operator-guide>
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('ops_guide.description') }}</p>
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('ops_guide.page.command_hint', ['command' => 'php artisan ops:guide']) }}</p>

        @foreach ($this->sections() as $section)
            <x-filament::section :heading="($loop->iteration).'. '.$section['title']" :description="$section['intro']" collapsible data-guide-section="{{ $section['id'] }}">
                <div class="space-y-5">
                    @foreach ($section['blocks'] as $block)
                        <div class="space-y-2">
                            @if ($block['heading'] !== '')
                                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $block['heading'] }}</h3>
                            @endif

                            @if ($block['note'] !== '')
                                <p class="text-sm text-gray-600 dark:text-gray-300">{{ $block['note'] }}</p>
                            @endif

                            @if ($block['kind'] === 'steps')
                                <ol class="list-decimal space-y-1 ps-5 text-sm text-gray-700 dark:text-gray-300">
                                    @foreach ($block['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            @else
                                <ul class="space-y-1 text-sm">
                                    @foreach ($block['rows'] as [$code, $text])
                                        <li class="flex flex-wrap items-baseline gap-x-3">
                                            <code class="break-all bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-900 dark:bg-white/10 dark:text-gray-100">{{ $code }}</code>
                                            @if ($text !== '')
                                                <span class="text-gray-600 dark:text-gray-300">{{ $text }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
