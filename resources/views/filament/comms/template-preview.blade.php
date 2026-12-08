{{--
    Şablon önizlemesi. E-posta HTML'i, betik çalıştırmayan ve hiçbir yetkisi olmayan bir sandbox iframe içinde gösterilir
    (`sandbox` değeri boş: JavaScript, form, üst pencere erişimi yok); içerik zaten sunucuda temizlenmiştir.
--}}
@php
    use App\Enums\Comms\MessageChannel;
@endphp

<div class="flex flex-col gap-4">
    @if (! $active)
        <p class="text-sm text-warning-600 dark:text-warning-400">{{ __('comms_panel.templates.preview.inactive') }}</p>
    @endif

    @if ($rendered === null)
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('comms_panel.templates.preview.empty') }}</p>
    @else
        @if ($rendered->subject !== null)
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('comms_panel.templates.fields.subject') }}</p>
                <p class="mt-1 text-sm font-medium text-gray-950 dark:text-white">{{ $rendered->subject }}</p>
            </div>
        @endif

        @if ($channel === MessageChannel::Mail && $rendered->html !== null)
            <iframe
                sandbox=""
                referrerpolicy="no-referrer"
                title="{{ __('comms_panel.templates.preview.heading') }}"
                srcdoc="{{ $rendered->html }}"
                class="h-[28rem] w-full rounded-lg border border-gray-200 bg-white dark:border-white/10"
            ></iframe>
        @endif

        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('comms_panel.templates.preview.plain_text') }}</p>
            <pre class="mt-1 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-800 dark:bg-white/5 dark:text-gray-200">{{ $rendered->text }}</pre>
        </div>

        @if ($channel === MessageChannel::Sms)
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ __('comms_panel.templates.preview.sms_info', ['segments' => $rendered->smsSegments, 'encoding' => strtoupper((string) $rendered->smsEncoding)]) }}
            </p>
        @endif
    @endif
</div>
