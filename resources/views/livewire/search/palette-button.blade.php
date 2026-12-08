{{-- Kenar çubuğundaki "Ara" düğmesi: komut paletini açar (Ctrl/Cmd+K ile aynı). --}}
<button type="button" class="cmdk-trigger" x-data x-on:click="$dispatch('open-command-palette')" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K">
    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="cmdk-trigger-icon" />
    <span class="cmdk-trigger-label">{{ __('search_panel.trigger') }}</span>
    <kbd class="cmdk-kbd cmdk-trigger-kbd"><span data-shortcut-key="mod">Ctrl</span> K</kbd>
</button>
@include('livewire.search.realtime-status')
