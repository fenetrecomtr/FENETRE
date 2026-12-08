{{-- Günlük görüntüleyici: yalnız izinli kanallar, son satırlar, maskelenmiş; indirme yok. --}}
<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="{{ __('ops_panel.logs.channel') }}">
            @foreach ($this->channels() as $name)
                <button type="button" wire:click="$set('channel', '{{ $name }}')" role="tab" aria-selected="{{ $name === $channel ? 'true' : 'false' }}"
                    class="border px-3 py-1.5 text-sm {{ $name === $channel ? 'border-primary-600 bg-primary-50 text-primary-700 dark:bg-primary-950' : 'border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-300' }}">
                    {{ $name }}
                </button>
            @endforeach
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('ops_panel.logs.notice', ['lines' => config('ops.logs.viewer_lines')]) }}</p>

        <pre class="max-h-[70vh] overflow-auto whitespace-pre-wrap break-all border border-gray-200 bg-white p-3 font-mono text-xs text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200" data-log-lines>@forelse ($this->lines() as $line){{ $line."\n" }}@empty{{ __('ops_panel.logs.empty') }}@endforelse</pre>
    </div>
</x-filament-panels::page>
