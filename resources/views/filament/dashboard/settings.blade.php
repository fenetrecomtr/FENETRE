{{-- Kontrol Paneli Düzeni: bileşen sırası, görünürlüğü ve genişliği. --}}
<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('dashboard_widgets.settings.intro') }}</p>

    <form wire:submit="save" class="flex flex-col gap-6">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit" icon="heroicon-o-check">{{ __('dashboard_widgets.settings.save') }}</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
