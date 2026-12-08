{{--
    Gerçek zamanlı bağlantı durum noktası. Durumu `resources/js/panel/modules/realtime.js` yayınlar
    (`panel-realtime-state` olayı ve `<html data-realtime>`); burada yalnız gösterilir. `aria-live` yalnız durum
    değişince okunur. Reverb kapalıyken panel yoklamayla çalışır ve nokta "yoklama" durumunu gösterir.
--}}
<div
    class="realtime-status"
    x-data="{ state: document.documentElement.dataset.realtime || 'unavailable' }"
    x-bind:data-state="state"
    x-on:panel-realtime-state.window="state = $event.detail.state"
    role="status"
    aria-live="polite"
>
    <span class="realtime-status-dot" aria-hidden="true"></span>
    <span x-show="state === 'connected'">{{ __('search_panel.realtime.connected') }}</span>
    <span x-show="state === 'connecting'" x-cloak>{{ __('search_panel.realtime.connecting') }}</span>
    <span x-show="state === 'unavailable'" x-cloak>{{ __('search_panel.realtime.unavailable') }}</span>
</div>
