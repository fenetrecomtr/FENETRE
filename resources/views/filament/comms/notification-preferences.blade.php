{{-- Bildirim Tercihlerim: kullanıcının olay x kanal geçiş düğmeleri. --}}
<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('comms_panel.preferences.intro') }}</p>

    <form wire:submit="save" class="flex flex-col gap-6">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('comms_panel.preferences.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
