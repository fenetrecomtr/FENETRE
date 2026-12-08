{{--
    Livewire isteği başarısız olduğunda açılan uyarı: sunucu gizli basar, `site-support.js` duruma göre tek iletiyi ve eylemi
    (yeniden dene / sayfayı yenile) gösterir. Her yeniden çizim uyarıyı kapalı haline döndürür.
--}}
<div data-request-error role="alert" hidden>
    <x-ui.alert variant="warning" role="presentation">
        @foreach (['network', 'offline', 'expired', 'throttled', 'server'] as $kind)
            <span data-request-message="{{ $kind }}" hidden>{{ __('site_support_status.support.request_error.'.$kind) }}</span>
        @endforeach
        <div class="ui-actions">
            <x-ui.button size="sm" variant="outline" icon="arrow-path" data-request-retry>{{ __('site_support_status.support.request_error.retry') }}</x-ui.button>
            <x-ui.button size="sm" variant="outline" icon="arrow-path" data-request-reload hidden>{{ __('site_support_status.support.request_error.reload') }}</x-ui.button>
        </div>
    </x-ui.alert>
</div>
