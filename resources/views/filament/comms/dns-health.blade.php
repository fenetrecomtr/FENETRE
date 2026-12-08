{{-- E-posta DNS sağlık kartı: SPF, DKIM ve DMARC kayıtlarının durumu. Denetim yalnız "Yeniden Denetle" ile çalışır. --}}
@if ($results === null)
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('comms_panel.settings.dns.not_checked') }}</p>
@else
    <ul class="flex flex-col gap-3">
        @foreach ($results as $result)
            <li class="flex items-start gap-3 text-sm">
                <x-filament::badge :color="match ($result['status']) { 'ok' => 'success', 'warning' => 'warning', default => 'danger' }" class="w-24 justify-center">
                    {{ __('comms_panel.settings.dns.status.'.$result['status']) }}
                </x-filament::badge>
                <div>
                    <p class="font-medium text-gray-950 dark:text-white">{{ strtoupper($result['check']) }}</p>
                    <p class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $result['host'] }}</p>
                    <p class="text-gray-700 dark:text-gray-300">{{ $result['message'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>
@endif
