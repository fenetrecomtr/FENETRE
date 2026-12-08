{{--
    Durum şeridi: çevrimdışı olunca, bağlantı geri gelince ve yeni sürüm hazır olunca üst çubuğun altında kısa bir şerit gösterir.
    Yalnızca iyileştirmedir (JS yoksa hiçbir şey görünmez); ekran okuyucuya `role="status"` ile bildirilir.
    Yeni sürüm: kayıtlı service worker beklemeye geçince "Yenile" düğmesi çıkar; düğme
    bekleyen worker'a SKIP_WAITING gönderir ve denetleyici değişince sayfayı yeniler (otomatik yenileme yoktur: form verisi kaybolmasın).
    Metinler lang/*/ds_navigation.php (status.*) dosyasındandır.
    `data-anchor="header"`: şerit üst çubuğun hemen ardından basılır ve çubuğun altına yapışır (üstte duyuru bandı olsa da doğru yerde kalır).
--}}
<div {{ $attributes->merge(['class' => 'ui-status']) }} x-data="statusBanner" role="status" aria-live="polite">
    <div class="ui-status-inner" data-status-inner hidden>
        <span class="ui-status-icon" data-for="offline" hidden><x-ui.icon name="signal-slash" size="sm" /></span>
        <span class="ui-status-icon" data-for="online" hidden><x-ui.icon name="check" size="sm" /></span>
        <span class="ui-status-icon" data-for="update" hidden><x-ui.icon name="arrow-path" size="sm" /></span>
        <span data-message="offline" hidden>{{ __('ds_navigation.status.offline') }}</span>
        <span data-message="online" hidden>{{ __('ds_navigation.status.online') }}</span>
        <span data-message="update" hidden>{{ __('ds_navigation.status.update') }}</span>
        <x-ui.button size="sm" class="ui-status-action" data-status-refresh hidden>{{ __('ds_navigation.status.refresh') }}</x-ui.button>
    </div>
</div>
