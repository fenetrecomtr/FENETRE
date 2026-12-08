{{--
    Yardım satırı: iletişim e-postası panelden gelir (`$chrome['footer']['contact']`); yoksa hiçbir şey basılmaz.
--}}
@php($helpEmail = $chrome['footer']['contact']['email'] ?? null)

@if ($helpEmail)
    <x-ui.text as="div" variant="small" tone="muted">
        <x-ui.icon-line icon="lifebuoy" size="sm" tone="muted">
            {{ __('site_checkout.help.text') }}
            <x-ui.link href="mailto:{{ $helpEmail }}">{{ $helpEmail }}</x-ui.link>
        </x-ui.icon-line>
    </x-ui.text>
@endif
