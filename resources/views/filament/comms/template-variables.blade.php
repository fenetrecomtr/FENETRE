{{-- Kullanılabilir değişkenler rehberi: tıklayınca ifadeyi (çift süslü parantezli biçimiyle) panoya kopyalar. --}}
<ul class="flex flex-wrap gap-2" x-data="{ copied: null }">
    @foreach ($variables as $variable => $token)
        <li>
            <button
                type="button"
                class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-1 font-mono text-xs text-gray-800 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-100 dark:hover:bg-white/20"
                x-on:click="navigator.clipboard.writeText(@js($token)); copied = @js($variable); setTimeout(() => copied = null, 1500)"
                title="{{ __('comms_panel.templates.variables.copy') }}"
            >
                {{ $variable }}
                <span x-show="copied === @js($variable)" x-cloak class="text-success-600 dark:text-success-400">
                    <x-filament::icon icon="heroicon-m-check" class="h-3.5 w-3.5" />
                </span>
            </button>
        </li>
    @endforeach
</ul>
