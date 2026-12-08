{{--
    Ortak katmanlar: Ctrl/Cmd+K arama paleti (her sayfada bir kez; arama ucu kayıtlıysa), onay (çerez) bandı ve uygulama
    kurulum istemi. Bantlar yalnız JS varken görünür; onay bandı yalnız panelde `consent_mode` = banner ise basılır.
--}}
@if ($chrome['header']['search'])
    @include('site.search.palette')
@endif

@if ($chrome['consent'])
    @php($consent = $chrome['consent'])
    <x-ui.consent-banner
        :cookie="$consent['cookie']"
        :policy-href="$consent['policy']"
        :title="__('site_chrome.consent.title')"
        :description="__('site_chrome.consent.description')"
        :accept="__('site_chrome.consent.accept')"
        :decline="__('site_chrome.consent.decline')"
        :policy="__('site_chrome.consent.policy')"
    />
@endif

<x-ui.install-prompt :name="$chrome['install']['name']" :icon="$chrome['install']['icon']" />
