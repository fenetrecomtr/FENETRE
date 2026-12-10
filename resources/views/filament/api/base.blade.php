{{-- API taban adresi ve OpenAPI belgesi indirme bağlantısı (bkz. App\Filament\Pages\Api\ApiOverview). --}}
<div class="space-y-2">
    <p class="font-mono text-sm text-gray-950 dark:text-white">{{ $baseUrl }}</p>
    <x-filament::link :href="$documentUrl" target="_blank" rel="noopener" icon="heroicon-m-arrow-down-tray">{{ __('api.overview.download') }}</x-filament::link>
</div>
