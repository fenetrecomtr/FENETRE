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
                    class="size-5 {{ $passed ? 'text-success-600' : 'text-danger-600' }}"
                />
                <span>{{ __('pwa.health.checks.'.$key) }}</span>
                <span class="pwa-sr-only">{{ $passed ? __('pwa.health.passed') : __('pwa.health.failed') }}</span>
            </li>
        @endforeach
    </ul>

    {{-- Kurulum düğmesi: JS Chromium'da etkinleştirir, iOS/macOS Safari'de yönerge açar. --}}
    <button type="button" class="fi-btn fi-size-md" data-pwa-install hidden>
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray" class="size-5" />
        {{ __('pwa.client.install') }}
    </button>
</div>
