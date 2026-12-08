{{-- Kullanıcının izleme uyarı abonelikleri: kanal başına en düşük durum ve olay türü seçenekleri. --}}
<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('monitoring_panel.alerts.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
