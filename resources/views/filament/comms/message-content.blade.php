{{--
    Gönderim kaydının içeriği. Saklama süresi dolmuşsa içerik silinmiştir. E-posta HTML'i betik çalıştırmayan sandbox
    iframe içinde gösterilir (içerik gönderim sırasında zaten temizlenmiştir; bu ikinci bir savunma katmanıdır).
--}}
@php
    $message = $getState();
@endphp

@if ($message->body_purged_at !== null || ($message->body_text === null && $message->body_html === null))
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('comms_panel.messages.purged') }}</p>
@else
    <div class="flex flex-col gap-4">
        @if ($message->subject !== null)
            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $message->subject }}</p>
        @endif

        @if ($message->body_html !== null)
            <iframe
                sandbox=""
                referrerpolicy="no-referrer"
                title="{{ __('comms_panel.messages.sections.content') }}"
                srcdoc="{{ $message->body_html }}"
                class="h-[26rem] w-full rounded-lg border border-gray-200 bg-white dark:border-white/10"
            ></iframe>
        @endif

        <pre class="max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-800 dark:bg-white/5 dark:text-gray-200">{{ $message->body_text }}</pre>

        @if ($message->sms_segments !== null)
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ __('comms_panel.templates.preview.sms_info', ['segments' => $message->sms_segments, 'encoding' => strtoupper((string) $message->sms_encoding)]) }}
            </p>
        @endif
    </div>
@endif
