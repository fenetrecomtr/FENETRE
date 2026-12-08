{{-- Durum şeridi: her hücre renkli nokta + ikon + sayı + metin etiketidir (renk tek başına anlam taşımaz); hücre ilgili liste sekmesine bağlanır. --}}
<x-filament-widgets::widget>
    <ul wire:poll.15s class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="{{ __('monitoring_panel.widgets.strip_label') }}">
        @foreach ($this->cells() as $cell)
            <li>
            <a
                href="{{ $cell['url'] }}"
                wire:navigate
                data-status="{{ $cell['key'] }}"
                class="flex items-center gap-3 border border-gray-200 bg-white px-4 py-3 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
            >
                <span class="size-2.5 shrink-0 rounded-full {{ $cell['dot'] }}" aria-hidden="true"></span>
                <x-filament::icon :icon="$cell['icon']" class="size-5 shrink-0 text-gray-400" />
                <div>
                    <div class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $cell['count'] }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $cell['label'] }}</div>
                </div>
            </a>
            </li>
        @endforeach
    </ul>
</x-filament-widgets::widget>
