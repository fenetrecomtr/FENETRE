{{-- Form korumaları: bal tuzağı ve (gerekiyorsa) bot doğrulaması; CSRF jetonunu `x-ui.form` basar. Veri: $captcha (`AccountCaptcha`; isteğe bağlı). --}}
<x-ui.honeypot :name="\App\Site\Forms\FormToken::HONEYPOT" :label="__('accounts.common.trap')" />
@isset($captcha)
    @if ($captcha['closed'])
        <x-ui.alert variant="warning">{{ __('accounts.common.closed') }}</x-ui.alert>
    @elseif ($captcha['siteKey'])
        <x-ui.captcha :site-key="$captcha['siteKey']" :script-url="$captcha['scriptUrl']" :noscript="__('accounts.common.captcha_noscript')" />
    @endif
@endisset
