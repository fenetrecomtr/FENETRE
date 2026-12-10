{{--
    Gönder düğmesi sunucudan kapalı gelir. Not birkaç saniye görünmez ve yer kaplamaz (DS `data-script-wait` kalıbı: `resources/css/ds/components/patterns.css`); Livewire o süre
    içinde hazır olursa `site-support.js` notu kaldırır, yüklenemezse beklemeden gösterir.
    Veri: $contactEmail (isteğe bağlı: e-posta yolu).
--}}
<div data-script-wait role="status">
    <x-ui.alert variant="info" role="presentation">
        {{ __('site_support_status.support.script_wait') }}
        @if (($contactEmail ?? '') !== '')
            <x-ui.link :href="'mailto:'.$contactEmail">{{ $contactEmail }}</x-ui.link>
        @endif
    </x-ui.alert>
</div>
