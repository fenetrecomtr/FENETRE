{{-- PWA ayar sayfası: Durum Kontrolü bölümü (salt okunur). --}}
<div class="pwa-health">
    <dl class="pwa-health__details">
        @foreach ($details as $key => $value)
            <div class="pwa-health__row">
                <dt>{{ __('pwa.health.details.'.$key) }}</dt>
                <dd><code>{{ $value }}</code></dd>
            </div>
        @endforeach
    </dl>

    <ul class="pwa-health__checks" role="list">
        @foreach ($checks as $key => $passed)
            <li class="pwa-health__check">
                <x-filament::icon
                    :icon="$passed ? \Filament\Support\Icons\Heroicon::OutlinedCheckCircle : \Filament\Support\Icons\Heroicon::OutlinedXCircle"
                    class="pwa-health__icon {{ $passed ? 'pwa-health__icon--passed' : 'pwa-health__icon--failed' }}"
                />
                <span>{{ __('pwa.health.checks.'.$key) }}</span>
                <span class="pwa-sr-only">{{ $passed ? __('pwa.health.passed') : __('pwa.health.failed') }}</span>
            </li>
        @endforeach
    </ul>

    {{-- Kurulum düğmesi: JS Chromium'da etkinleştirir, iOS/macOS Safari'de yönerge açar. --}}
    <x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray" data-pwa-install hidden>
        {{ __('pwa.client.install') }}
    </x-filament::button>
</div>
